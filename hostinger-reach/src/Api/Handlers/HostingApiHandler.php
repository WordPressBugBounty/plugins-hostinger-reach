<?php

namespace Hostinger\Reach\Api\Handlers;

use Hostinger\Amplitude\DomainResolver;
use Hostinger\Amplitude\SoftwareIdResolver;
use Hostinger\Reach\Functions;
use Hostinger\WpHelper\Requests\Client;
use Hostinger\WpHelper\Utils as Helper;
use WP_Error;
use WP_Http;
use WP_REST_Response;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class HostingApiHandler extends ApiHandler {
    public const CACHE_PREFIX                  = 'hostinger_reach_domain_details_';
    public const DOMAIN_CACHE_TTL              = 5 * MINUTE_IN_SECONDS;
    public const DOMAIN_NOT_POINTING_CACHE_TTL = MINUTE_IN_SECONDS;
    public const FAILURE_CACHE_TTL             = MINUTE_IN_SECONDS;
    public const REFRESH_FAILED_CACHE_TTL      = 10 * MINUTE_IN_SECONDS;

    private const INSTALLATIONS_ENDPOINT = '/api/v1/installations';
    private const ERROR_PREFIX           = 'Hostinger Reach';

    private Helper $helper;
    private Client $proxy_client;
    private SoftwareIdResolver $software_id_resolver;
    private DomainResolver $domain_resolver;

    public function __construct(
        Functions $functions,
        Helper $helper,
        Client $proxy_client,
        SoftwareIdResolver $software_id_resolver,
        DomainResolver $domain_resolver
    ) {
        parent::__construct( $functions );
        $this->helper               = $helper;
        $this->proxy_client         = $proxy_client;
        $this->software_id_resolver = $software_id_resolver;
        $this->domain_resolver      = $domain_resolver;
    }

    public function get_domain_details_handler(): WP_REST_Response {
        if ( ! $this->get_functions()->is_hostinger_user() ) {
            return $this->create_response( array() );
        }

        $domain_details = $this->get_domain_details();

        if ( is_wp_error( $domain_details ) ) {
            return $this->create_error_response( $domain_details );
        }

        return $this->create_response( $domain_details );
    }

    private function get_domain_details(): array|WP_Error {
        $software_id = (string) $this->software_id_resolver->getSoftwareId();

        if ( $software_id === '' ) {
            $this->helper->errorLog( self::ERROR_PREFIX . ': Software ID could not be resolved' );

            return array();
        }

        if ( ! $this->is_cache_disabled() ) {
            $cached = get_transient( $this->get_cache_key( $software_id ) );

            if ( is_array( $cached ) ) {
                return $cached;
            }
        }

        return $this->fetch_domain_details( $software_id );
    }

    private function fetch_domain_details( string $software_id ): array|WP_Error {
        $response = $this->request_domain_details( $software_id );

        if ( $this->is_not_found( $response ) && ! get_transient( $this->get_refresh_failed_key( $software_id ) ) ) {
            $refreshed_software_id = $this->refresh_software_id( $software_id );

            if ( $refreshed_software_id !== '' ) {
                $software_id = $refreshed_software_id;
                $response    = $this->request_domain_details( $software_id );
            }
        }

        if ( is_wp_error( $response ) ) {
            $this->helper->errorLog( self::ERROR_PREFIX . ': Error sending request: ' . $response->get_error_message() );

            return $response;
        }

        $data = $this->get_response_data( $response );

        if ( ! $this->is_cache_disabled() ) {
            set_transient( $this->get_cache_key( $software_id ), $data, $this->get_cache_ttl( $data ) );
        }

        return $data;
    }

    private function request_domain_details( string $software_id ): array|WP_Error {
        return $this->proxy_client->get( self::INSTALLATIONS_ENDPOINT . '/' . rawurlencode( $software_id ) . '/domain' );
    }

    private function refresh_software_id( string $stale_software_id ): string {
        $software_id = $this->find_current_software_id( $stale_software_id );

        if ( $software_id === '' ) {
            set_transient( $this->get_refresh_failed_key( $stale_software_id ), true, self::REFRESH_FAILED_CACHE_TTL );

            return '';
        }

        update_option( SoftwareIdResolver::SOFTWARE_ID_OPTION, $software_id, true );

        return $software_id;
    }

    private function find_current_software_id( string $stale_software_id ): string {
        $domain = (string) apply_filters( 'hostinger_reach_domain', $this->domain_resolver->getCurrentDomain() );

        if ( $domain === '' ) {
            return '';
        }

        $response = $this->proxy_client->get( self::INSTALLATIONS_ENDPOINT, array( 'domain' => $domain ) );

        if ( is_wp_error( $response ) || (int) wp_remote_retrieve_response_code( $response ) !== WP_Http::OK ) {
            return '';
        }

        $software_id = $this->find_installation_id( $this->decode_data( $response ) );

        if ( $software_id === $stale_software_id ) {
            return '';
        }

        return $software_id;
    }

    private function find_installation_id( array $installations ): string {
        $directory = trim( (string) wp_parse_url( (string) get_option( 'siteurl', '' ), PHP_URL_PATH ), '/' );

        foreach ( $installations as $installation ) {
            if ( trim( (string) ( $installation['directory'] ?? '' ), '/' ) === $directory ) {
                return (string) ( $installation['id'] ?? '' );
            }
        }

        return '';
    }

    private function is_not_found( array|WP_Error $response ): bool {
        if ( is_wp_error( $response ) ) {
            return false;
        }

        return (int) wp_remote_retrieve_response_code( $response ) === WP_Http::NOT_FOUND;
    }

    private function get_response_data( array $response ): array {
        $response_code = (int) wp_remote_retrieve_response_code( $response );

        if ( $response_code !== WP_Http::OK ) {
            $this->helper->errorLog( self::ERROR_PREFIX . ": Installation domain request failed with status $response_code" );

            return array();
        }

        return $this->decode_data( $response );
    }

    private function decode_data( array $response ): array {
        $json = json_decode( wp_remote_retrieve_body( $response ), true );

        return is_array( $json['data'] ?? null ) ? $json['data'] : array();
    }

    private function is_cache_disabled(): bool {
        return (bool) apply_filters( 'hostinger_reach_disable_rest_cache', false );
    }

    private function get_cache_key( string $software_id ): string {
        return self::CACHE_PREFIX . $software_id;
    }

    private function get_refresh_failed_key( string $software_id ): string {
        return self::CACHE_PREFIX . 'refresh_failed_' . $software_id;
    }

    private function get_cache_ttl( array $data ): int {
        if ( empty( $data ) ) {
            return self::FAILURE_CACHE_TTL;
        }

        if ( empty( $data['isPointing'] ) ) {
            return self::DOMAIN_NOT_POINTING_CACHE_TTL;
        }

        return self::DOMAIN_CACHE_TTL;
    }

    private function create_response( array $data ): WP_REST_Response {
        $response = new WP_REST_Response( $data, WP_Http::OK );
        $response->set_headers( array( 'Cache-Control' => 'no-cache' ) );

        return $response;
    }

    private function create_error_response( WP_Error $error ): WP_REST_Response {
        $response = $this->handle_wp_error( $error );
        $response->set_headers( array( 'Cache-Control' => 'no-cache' ) );

        return $response;
    }
}
