<?php

namespace Hostinger\Reach\Api\Handlers;

use Hostinger\Reach\Functions;
use Hostinger\Reach\Repositories\PopupRepository;
use WP_Error;
use WP_Http;
use WP_REST_Request;
use WP_REST_Response;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class PopupsApiHandler extends ApiHandler {
    private ReachApiHandler $reach_api_handler;
    private PopupRepository $popup_repository;

    public function __construct( Functions $functions, ReachApiHandler $reach_api_handler, PopupRepository $popup_repository ) {
        parent::__construct( $functions );
        $this->reach_api_handler = $reach_api_handler;
        $this->popup_repository  = $popup_repository;
    }

    public function get_popups_handler(): WP_REST_Response {
        $profile_uuid = $this->popup_repository->get_profile_uuid();
        $popups       = array_map(
            fn( array $popup ): array => array_merge( $popup, array( 'profile_uuid' => $profile_uuid ) ),
            $this->popup_repository->all()
        );

        return new WP_REST_Response( $popups );
    }

    public function post_popup_handler( WP_REST_Request $request ): WP_REST_Response {
        if ( ! $this->reach_api_handler->get_connection_status_handler() ) {
            return $this->handle_wp_error( new WP_Error( $this->reach_api_handler->get_not_connected_error_message(), 'You cannot perform this action', array( 'status' => WP_Http::FORBIDDEN ) ) );
        }

        $profile_uuid = $this->reach_api_handler->get_profile_uuid();

        if ( $profile_uuid === '' ) {
            return $this->handle_wp_error( new WP_Error( 'profile_not_found', 'Reach profile not found', array( 'status' => WP_Http::NOT_FOUND ) ) );
        }

        $popup = $this->find_popup( (string) $request->get_param( 'uuid' ) );

        if ( is_wp_error( $popup ) ) {
            return $this->handle_wp_error( $popup );
        }

        $this->popup_repository->add( $profile_uuid, $popup );

        return $this->get_popups_handler();
    }

    public function delete_popup_handler( WP_REST_Request $request ): WP_REST_Response {
        $this->popup_repository->remove( (string) $request->get_param( 'uuid' ) );

        return $this->get_popups_handler();
    }

    private function find_popup( string $uuid ): WP_Error|array {
        $popups = $this->reach_api_handler->get_popups();

        if ( is_wp_error( $popups ) ) {
            return $popups;
        }

        $matches = array_filter( $popups, fn( array $popup ): bool => ( $popup['uuid'] ?? '' ) === $uuid );

        if ( empty( $matches ) ) {
            return new WP_Error( 'popup_not_found', 'Reach popup not found', array( 'status' => WP_Http::NOT_FOUND ) );
        }

        return reset( $matches );
    }
}
