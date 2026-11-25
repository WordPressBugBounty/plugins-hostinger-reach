<?php

namespace Hostinger\Reach\Integrations\WooCommerce;

use Hostinger\Reach\Api\Handlers\ReachStoreApiHandler;
use Hostinger\Reach\Dto\StoreSyncRun;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class StoreSyncManager {
    public const OPTION_NAME       = 'hostinger_reach_store_sync';
    public const STATUS_NOT_SYNCED = 'not_synced';
    public const STATUS_SYNCING    = 'syncing';
    public const STATUS_SYNCED     = 'synced';
    public const PHASE_PRODUCTS    = 'products';
    public const PHASE_COUPONS     = 'coupons';

    private ReachStoreApiHandler $reach_store_api_handler;

    public function __construct( ReachStoreApiHandler $reach_store_api_handler ) {
        $this->reach_store_api_handler = $reach_store_api_handler;
    }

    public function get_run(): StoreSyncRun {
        $run = get_option( self::OPTION_NAME, array() );

        return StoreSyncRun::from_array( is_array( $run ) ? $run : array() );
    }

    public function create_run(): StoreSyncRun {
        $run = new StoreSyncRun( wp_generate_uuid4(), self::PHASE_PRODUCTS, time() );

        $this->save_run( $run );

        return $run;
    }

    public function save_run( StoreSyncRun $run ): void {
        $run->touch();

        update_option( self::OPTION_NAME, $run->to_array(), false );
    }

    public function is_synced(): bool {
        $run = $this->get_run();

        return $run->is_completed() && $this->is_current_store( $run );
    }

    public function is_current_store( StoreSyncRun $run ): bool {
        return $run->get_store_uuid() !== '' && $run->get_store_uuid() === $this->reach_store_api_handler->get_cached_store_uuid();
    }
}
