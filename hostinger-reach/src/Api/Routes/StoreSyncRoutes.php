<?php

namespace Hostinger\Reach\Api\Routes;

use Hostinger\Reach\Api\Handlers\StoreSyncApiHandler;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class StoreSyncRoutes extends Routes {

    private StoreSyncApiHandler $handler;

    public function __construct( StoreSyncApiHandler $handler ) {
        $this->handler = $handler;
    }

    public function register_routes(): void {
        register_rest_route(
            HOSTINGER_REACH_PLUGIN_REST_API_BASE,
            'store-sync',
            array(
                'methods'             => 'GET',
                'callback'            => array( $this->handler, 'get_store_sync_handler' ),
                'permission_callback' => array( $this, 'permission_check' ),
            )
        );

        register_rest_route(
            HOSTINGER_REACH_PLUGIN_REST_API_BASE,
            'store-sync',
            array(
                'methods'             => 'POST',
                'callback'            => array( $this->handler, 'post_store_sync_handler' ),
                'permission_callback' => array( $this, 'permission_check' ),
            )
        );
    }
}
