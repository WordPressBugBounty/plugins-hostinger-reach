<?php

namespace Hostinger\Reach\Api\Handlers;

use Hostinger\Reach\Functions;
use Hostinger\Reach\Jobs\StoreBackfillJob;
use WP_Error;
use WP_Http;
use WP_REST_Response;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class StoreSyncApiHandler extends ApiHandler {
    private StoreBackfillJob $store_backfill_job;

    public function __construct( Functions $functions, StoreBackfillJob $store_backfill_job ) {
        parent::__construct( $functions );
        $this->store_backfill_job = $store_backfill_job;
    }

    public function get_store_sync_handler(): WP_REST_Response {
        return new WP_REST_Response( $this->store_backfill_job->get_status() );
    }

    public function post_store_sync_handler(): WP_REST_Response {
        if ( ! $this->store_backfill_job->start() ) {
            return $this->handle_wp_error(
                new WP_Error(
                    'store_sync_unavailable',
                    __( 'Products can’t be synced right now. Make sure WooCommerce is connected and try again.', 'hostinger-reach' ),
                    array( 'status' => WP_Http::BAD_REQUEST )
                )
            );
        }

        return $this->get_store_sync_handler();
    }
}
