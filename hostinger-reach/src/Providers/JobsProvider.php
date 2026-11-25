<?php

namespace Hostinger\Reach\Providers;

use Hostinger\Reach\Api\Handlers\IntegrationsApiHandler;
use Hostinger\Reach\Api\Handlers\ReachApiHandler;
use Hostinger\Reach\Api\Handlers\ReachStoreApiHandler;
use Hostinger\Reach\Api\RateLimitManager;
use Hostinger\Reach\Api\Webhooks\Handlers\CartAbandoned;
use Hostinger\Reach\Container;
use Hostinger\Reach\Integrations\ImportManager;
use Hostinger\Reach\Integrations\PluginManager;
use Hostinger\Reach\Integrations\WooCommerce\StoreSyncManager;
use Hostinger\Reach\Integrations\WooCommerce\StoreSyncTriggers;
use Hostinger\Reach\Jobs\AbandonedCartsJob;
use Hostinger\Reach\Jobs\ActionScheduler;
use Hostinger\Reach\Jobs\ImportJob;
use Hostinger\Reach\Jobs\CleanupCartsJob;
use Hostinger\Reach\Jobs\CouponSyncJob;
use Hostinger\Reach\Jobs\JobInterface;
use Hostinger\Reach\Jobs\ProductSyncJob;
use Hostinger\Reach\Jobs\StoreBackfillJob;
use Hostinger\Reach\Repositories\CartRepository;
use Hostinger\Reach\Repositories\StoreCatalogRepository;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class JobsProvider implements ProviderInterface {

    public function register( Container $container ): void {
        $action_scheduler = new ActionScheduler();
        $container->set(
            ActionScheduler::class,
            function () use ( $action_scheduler ) {
                return $action_scheduler;
            }
        );

        $jobs = array(
            AbandonedCartsJob::class => array(
                $container->get( ActionScheduler::class ),
                $container->get( ReachApiHandler::class ),
                $container->get( RateLimitManager::class ),
                $container->get( CartRepository::class ),
                $container->get( CartAbandoned::class ),
            ),
            ImportJob::class         => array(
                $container->get( ActionScheduler::class ),
                $container->get( ReachApiHandler::class ),
                $container->get( RateLimitManager::class ),
                $container->get( ImportManager::class ),
            ),
            CleanupCartsJob::class   => array(
                $container->get( ActionScheduler::class ),
                $container->get( ReachApiHandler::class ),
                $container->get( CartRepository::class ),
            ),
            ProductSyncJob::class    => array(
                $container->get( ActionScheduler::class ),
                $container->get( ReachApiHandler::class ),
                $container->get( ReachStoreApiHandler::class ),
                $container->get( IntegrationsApiHandler::class ),
            ),
            CouponSyncJob::class     => array(
                $container->get( ActionScheduler::class ),
                $container->get( ReachApiHandler::class ),
                $container->get( ReachStoreApiHandler::class ),
                $container->get( IntegrationsApiHandler::class ),
            ),
        );

        foreach ( $jobs as $class_name => $dependencies ) {
            $this->register_job( $container, new $class_name( ...$dependencies ) );
        }

        $store_backfill_job = new StoreBackfillJob(
            $container->get( ActionScheduler::class ),
            $container->get( ReachApiHandler::class ),
            $container->get( RateLimitManager::class ),
            $container->get( StoreSyncManager::class ),
            $container->get( ReachStoreApiHandler::class ),
            $container->get( StoreCatalogRepository::class ),
            $container->get( ProductSyncJob::class ),
            $container->get( CouponSyncJob::class )
        );
        $this->register_job( $container, $store_backfill_job );

        $store_sync_triggers = new StoreSyncTriggers( $store_backfill_job, $container->get( PluginManager::class ) );
        add_action( 'init', array( $store_sync_triggers, 'init' ) );
    }

    private function register_job( Container $container, JobInterface $job ): void {
        $container->set(
            $job::class,
            function () use ( $job ) {
                return $job;
            }
        );

        add_action(
            'init',
            function () use ( $job ): void {
                $job->init();
            }
        );
    }
}
