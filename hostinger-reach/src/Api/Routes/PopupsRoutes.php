<?php

namespace Hostinger\Reach\Api\Routes;

use Hostinger\Reach\Api\Handlers\PopupsApiHandler;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class PopupsRoutes extends Routes {
    private PopupsApiHandler $handler;

    public function __construct( PopupsApiHandler $handler ) {
        $this->handler = $handler;
    }

    public function register_routes(): void {
        register_rest_route(
            HOSTINGER_REACH_PLUGIN_REST_API_BASE,
            'popups',
            array(
                array(
                    'methods'             => 'GET',
                    'callback'            => array( $this->handler, 'get_popups_handler' ),
                    'permission_callback' => array( $this, 'permission_check' ),
                ),
                array(
                    'methods'             => 'POST',
                    'callback'            => array( $this->handler, 'post_popup_handler' ),
                    'permission_callback' => array( $this, 'permission_check' ),
                    'args'                => array(
                        'uuid' => $this->get_uuid_arg(),
                    ),
                ),
            )
        );

        register_rest_route(
            HOSTINGER_REACH_PLUGIN_REST_API_BASE,
            'popups/(?P<uuid>[a-zA-Z0-9\-]+)',
            array(
                'methods'             => 'DELETE',
                'callback'            => array( $this->handler, 'delete_popup_handler' ),
                'permission_callback' => array( $this, 'permission_check' ),
                'args'                => array(
                    'uuid' => $this->get_uuid_arg(),
                ),
            )
        );
    }

    public function is_valid_uuid( mixed $param ): bool {
        return is_string( $param ) && preg_match( '/^[a-zA-Z0-9\-]+\z/', $param ) === 1;
    }

    private function get_uuid_arg(): array {
        return array(
            'required'          => true,
            'type'              => 'string',
            'validate_callback' => array( $this, 'is_valid_uuid' ),
            'sanitize_callback' => 'sanitize_text_field',
        );
    }
}
