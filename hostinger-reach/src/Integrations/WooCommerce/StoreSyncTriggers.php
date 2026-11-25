<?php

namespace Hostinger\Reach\Integrations\WooCommerce;

use Hostinger\Reach\Integrations\PluginManager;
use Hostinger\Reach\Jobs\StoreBackfillJob;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class StoreSyncTriggers {
    public const START_FLAG_OPTION = 'hostinger_reach_store_sync_pending';

    private StoreBackfillJob $store_backfill_job;
    private PluginManager $plugin_manager;

    public function __construct( StoreBackfillJob $store_backfill_job, PluginManager $plugin_manager ) {
        $this->store_backfill_job = $store_backfill_job;
        $this->plugin_manager     = $plugin_manager;
    }

    public function init(): void {
        add_action( 'hostinger_reach_site_connected', array( $this->store_backfill_job, 'maybe_start' ) );
        add_action( 'hostinger_reach_integration_status_changed', array( $this, 'handle_integration_status_changed' ), 10, 2 );
        add_action( 'activated_plugin', array( $this, 'handle_plugin_activated' ) );

        $this->consume_start_flag();
    }

    public function handle_integration_status_changed( string $integration_name, bool $is_active ): void {
        if ( $integration_name !== WooCommerceIntegration::INTEGRATION_NAME || ! $is_active ) {
            return;
        }

        $this->store_backfill_job->maybe_start();
    }

    public function handle_plugin_activated( string $plugin ): void {
        if ( $plugin !== $this->plugin_manager->get_plugin_path( WooCommerceIntegration::INTEGRATION_NAME ) ) {
            return;
        }

        update_option( self::START_FLAG_OPTION, true );
    }

    private function consume_start_flag(): void {
        if ( ! get_option( self::START_FLAG_OPTION ) || ! function_exists( 'WC' ) ) {
            return;
        }

        delete_option( self::START_FLAG_OPTION );
        $this->store_backfill_job->maybe_start();
    }
}
