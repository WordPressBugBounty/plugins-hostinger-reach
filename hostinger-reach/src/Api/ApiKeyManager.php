<?php

namespace Hostinger\Reach\Api;

use Hostinger\Reach\Admin\Notices\ConnectionNotice;
use Hostinger\Reach\Repositories\PopupRepository;
use Hostinger\Reach\Setup\Encrypt;
use Hostinger\WpHelper\Utils as Helper;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ApiKeyManager {
    public const CSRF_TRANSIENT            = 'hostinger_reach_csrf_token';
    public const CSRF_TRANSIENT_EXPIRATION = 500;
    public const API_KEY_NAME              = 'hostinger_reach_api_key';
    public const API_CONNECTION_TIME_NAME  = 'hostinger_reach_api_connection_time';
    public const H5G_API_TOKEN_PATH        = '/home/.api_token';

    private PopupRepository $popup_repository;

    public function __construct( PopupRepository $popup_repository ) {
        $this->popup_repository = $popup_repository;
    }

    public function store_token( string $token ): bool {
        add_option( self::API_CONNECTION_TIME_NAME, time() );

        return update_option( self::API_KEY_NAME, $this->encrypt_token( $token ) );
    }

    public function get_token(): string {
        return $this->decrypt_token( get_option( self::API_KEY_NAME, '' ) );
    }

    public function encrypt_token( string $token ): string {
        return Encrypt::encrypt( $token );
    }

    public function decrypt_token( string $token ): string {
        return Encrypt::decrypt( $token );
    }

    public function validate_csrf( string $csrf ): bool {
        $transient_csrf = $this->get_csrf();
        $order_id       = $this->get_order_token();
        if ( $transient_csrf && $transient_csrf === $csrf ) {
            return true;
        }

        if ( $order_id && $order_id === $csrf ) {
            return true;
        }

        return false;
    }

    public function generate_csrf(): void {
        set_transient( self::CSRF_TRANSIENT, wp_generate_password( 12, false ), self::CSRF_TRANSIENT_EXPIRATION );
    }

    public function get_csrf(): string {
        return get_transient( self::CSRF_TRANSIENT );
    }

    public function clear_csrf(): void {
        delete_transient( self::CSRF_TRANSIENT );
    }

    public function clear_token(): void {
        delete_option( self::API_KEY_NAME );
        delete_transient( ConnectionNotice::NOTICE_DISMISS_TRANSIENT );
    }

    public function clear_connection(): void {
        if ( $this->is_connected() ) {
            $this->popup_repository->clear();
        }

        $this->clear_token();
    }

    public function is_connected(): bool {
        return ! empty( $this->get_token() );
    }

    public function get_order_token(): string {
        $token = trim( $this->get_helper_api_token() );

        if ( $token !== '' ) {
            return $token;
        }

        return $this->read_token_file( $this->get_fallback_token_path() );
    }

    protected function get_helper_api_token(): string {
        return Helper::getApiToken();
    }

    protected function get_fallback_token_path(): string {
        return self::H5G_API_TOKEN_PATH;
    }

    private function read_token_file( string $path ): string {
        if ( ! @is_readable( $path ) ) {
            return '';
        }

        return trim( (string) file_get_contents( $path ) );
    }
}
