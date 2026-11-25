<?php

namespace Hostinger\Reach\Jobs;

use Hostinger\Reach\Api\Handlers\ReachApiHandler;
use Hostinger\Reach\Api\Handlers\ReachStoreApiHandler;
use Hostinger\Reach\Api\RateLimitManager;
use Hostinger\Reach\Dto\StoreSyncRun;
use Hostinger\Reach\Integrations\WooCommerce\StoreSyncManager;
use Hostinger\Reach\Repositories\StoreCatalogRepository;
use WP_Error;

defined( 'ABSPATH' ) || exit;

class StoreBackfillJob extends AbstractJob {
    public const JOB_NAME = 'store_backfill';

    private const TIME_BUDGET_SECONDS      = 20;
    private const REQUEST_INTERVAL_SECONDS = 1.0;
    private const STALE_AFTER_SECONDS      = 2 * MINUTE_IN_SECONDS;
    private const MAX_STORE_ATTEMPTS       = 5;
    private const MIN_RETRY_DELAY_SECONDS  = MINUTE_IN_SECONDS;
    private const MAX_RETRY_DELAY_SECONDS  = 15 * MINUTE_IN_SECONDS;

    private RateLimitManager $rate_limit_manager;
    private StoreSyncManager $store_sync_manager;
    private ReachStoreApiHandler $reach_store_api_handler;
    private StoreCatalogRepository $store_catalog_repository;
    private array $phase_jobs;
    private float $last_sent_at = 0.0;

    public function __construct( ActionScheduler $action_scheduler, ReachApiHandler $reach_api_handler, RateLimitManager $rate_limit_manager, StoreSyncManager $store_sync_manager, ReachStoreApiHandler $reach_store_api_handler, StoreCatalogRepository $store_catalog_repository, ProductSyncJob $product_sync_job, CouponSyncJob $coupon_sync_job ) {
        parent::__construct( $action_scheduler, $reach_api_handler );
        $this->rate_limit_manager       = $rate_limit_manager;
        $this->store_sync_manager       = $store_sync_manager;
        $this->reach_store_api_handler  = $reach_store_api_handler;
        $this->store_catalog_repository = $store_catalog_repository;
        $this->phase_jobs               = array(
            StoreSyncManager::PHASE_PRODUCTS => $product_sync_job,
            StoreSyncManager::PHASE_COUPONS  => $coupon_sync_job,
        );
    }

    public function get_name(): string {
        return self::JOB_NAME;
    }

    public function schedule( array $args = array() ): void {
        $this->start();
    }

    public function start(): bool {
        if ( $this->is_in_progress() ) {
            return true;
        }

        if ( ! $this->can_run() ) {
            return false;
        }

        $this->schedule_run( $this->resume_stale_or_create_run(), time() );

        return true;
    }

    public function maybe_start(): void {
        if ( $this->store_sync_manager->is_synced() ) {
            return;
        }

        $this->start();
    }

    public function is_in_progress(): bool {
        $run = $this->store_sync_manager->get_run();

        if ( ! $run->is_running() ) {
            return false;
        }

        return time() - $run->get_updated_at() < self::STALE_AFTER_SECONDS || $this->action_scheduler->has_pending_action( $this->get_process_item_hook(), array( $this->get_run_args( $run ) ) );
    }

    public function get_status(): array {
        if ( $this->is_in_progress() ) {
            return $this->format_status( StoreSyncManager::STATUS_SYNCING );
        }

        if ( ! $this->store_sync_manager->is_synced() ) {
            return $this->format_status( StoreSyncManager::STATUS_NOT_SYNCED );
        }

        return $this->format_status( StoreSyncManager::STATUS_SYNCED, gmdate( 'c', $this->store_sync_manager->get_run()->get_completed_at() ) );
    }

    protected function process_items( array $args ): void {
        $run = $this->store_sync_manager->get_run();

        if ( ! $run->matches( (string) ( $args['run_id'] ?? '' ) ) ) {
            return;
        }

        if ( ! $this->can_run() ) {
            $this->stop( $run );

            return;
        }

        if ( $run->get_store_uuid() === '' ) {
            $this->attach_store( $run );

            return;
        }

        $this->send_items( $run );
    }

    private function can_run(): bool {
        return $this->reach_api_handler->is_connected() && $this->phase_jobs[ StoreSyncManager::PHASE_PRODUCTS ]->is_enabled() && function_exists( 'as_schedule_single_action' );
    }

    private function resume_stale_or_create_run(): StoreSyncRun {
        $run = $this->store_sync_manager->get_run();

        if ( $run->is_running() ) {
            return $run;
        }

        return $this->store_sync_manager->create_run();
    }

    private function attach_store( StoreSyncRun $run ): void {
        $store_uuid = $this->reach_store_api_handler->resolve_store_uuid();

        if ( $store_uuid === '' ) {
            $this->retry_store_resolution( $run );

            return;
        }

        $run->attach_store( $store_uuid );
        $this->store_sync_manager->save_run( $run );
        $this->schedule_run( $run, time() );
    }

    private function send_items( StoreSyncRun $run ): void {
        $deadline = microtime( true ) + self::TIME_BUDGET_SECONDS;

        while ( microtime( true ) < $deadline ) {
            if ( ! $this->process_next_batch( $run ) ) {
                return;
            }
        }

        $this->schedule_run( $run, time() );
    }

    /**
     * Returns false once this action has handed the run off: stopped, completed or rescheduled.
     */
    private function process_next_batch( StoreSyncRun $run ): bool {
        if ( ! $this->can_run() ) {
            $this->stop( $run );

            return false;
        }

        if ( ! $this->ensure_same_store( $run ) ) {
            return false;
        }

        $available_at = $this->rate_limit_manager->get_next_available_at( RateLimitManager::BACKFILL_CEILING );

        if ( $available_at > time() ) {
            $this->schedule_run( $run, $available_at );

            return false;
        }

        $sync_job = $this->phase_jobs[ $run->get_phase() ];
        $item_ids = $this->store_catalog_repository->get_next_ids( $sync_job->get_post_type(), AbstractStoreSyncJob::PUBLISHED_STATUS, $run->get_last_id(), ReachStoreApiHandler::BATCH_MAX_ITEMS );

        if ( empty( $item_ids ) ) {
            return $this->finish_phase( $run );
        }

        return $this->sync_batch( $run, $sync_job, $item_ids );
    }

    private function ensure_same_store( StoreSyncRun $run ): bool {
        $store_uuid = $this->reach_store_api_handler->resolve_store_uuid();

        if ( $store_uuid === $run->get_store_uuid() ) {
            return true;
        }

        if ( $store_uuid === '' ) {
            $this->retry_store_resolution( $run );

            return false;
        }

        $this->restart( $run );

        return false;
    }

    private function sync_batch( StoreSyncRun $run, AbstractStoreSyncJob $sync_job, array $item_ids ): bool {
        $pending_ids = array_filter( $item_ids, fn( int $item_id ): bool => $sync_job->is_syncable( $item_id ) && ! $sync_job->is_synced_since( $item_id, $run->get_started_at() ) );
        $response    = empty( $pending_ids ) ? null : $this->send( $sync_job, array_values( $pending_ids ) );

        if ( $response !== null && ! $this->handle_response( $run, $response ) ) {
            return false;
        }

        $run->advance( (int) end( $item_ids ) );
        $this->store_sync_manager->save_run( $run );

        return true;
    }

    private function handle_response( StoreSyncRun $run, WP_Error|array $response ): bool {
        if ( $this->reach_store_api_handler->is_auth_rejected( $response ) ) {
            $this->stop( $run );

            return false;
        }

        if ( $this->reach_store_api_handler->is_retryable( $response ) ) {
            $this->back_off( $run );

            return false;
        }

        return true;
    }

    private function send( AbstractStoreSyncJob $sync_job, array $item_ids ): WP_Error|array|null {
        $this->wait_for_next_slot();

        return $sync_job->sync_batch( $item_ids );
    }

    private function wait_for_next_slot(): void {
        $elapsed = microtime( true ) - $this->last_sent_at;

        if ( $elapsed < self::REQUEST_INTERVAL_SECONDS ) {
            usleep( (int) ( ( self::REQUEST_INTERVAL_SECONDS - $elapsed ) * 1000000 ) );
        }

        $this->last_sent_at = microtime( true );
    }

    private function finish_phase( StoreSyncRun $run ): bool {
        $next_phase = $this->get_next_phase( $run->get_phase() );

        if ( $next_phase === null ) {
            $run->complete();
            $this->store_sync_manager->save_run( $run );

            return false;
        }

        $run->move_to_phase( $next_phase );
        $this->store_sync_manager->save_run( $run );

        return true;
    }

    private function get_next_phase( string $phase ): ?string {
        $phases = array_keys( $this->phase_jobs );
        $index  = array_search( $phase, $phases, true );

        return $phases[ $index + 1 ] ?? null;
    }

    private function retry_store_resolution( StoreSyncRun $run ): void {
        if ( $run->record_failure() >= self::MAX_STORE_ATTEMPTS ) {
            $this->stop( $run );

            return;
        }

        $this->schedule_retry( $run );
    }

    private function back_off( StoreSyncRun $run ): void {
        $run->record_failure();
        $this->schedule_retry( $run );
    }

    private function schedule_retry( StoreSyncRun $run ): void {
        $delay = (int) min( self::MIN_RETRY_DELAY_SECONDS * ( 2 ** ( $run->get_attempts() - 1 ) ), self::MAX_RETRY_DELAY_SECONDS );

        $this->store_sync_manager->save_run( $run );
        $this->schedule_run( $run, time() + $delay );
    }

    private function stop( StoreSyncRun $run ): void {
        $run->stop();
        $this->store_sync_manager->save_run( $run );
    }

    private function restart( StoreSyncRun $run ): void {
        $this->stop( $run );
        $this->schedule_run( $this->store_sync_manager->create_run(), time() );
    }

    private function schedule_run( StoreSyncRun $run, int $timestamp ): void {
        $this->action_scheduler->schedule_single( $timestamp, $this->get_process_item_hook(), array( $this->get_run_args( $run ) ) );
    }

    private function get_run_args( StoreSyncRun $run ): array {
        return array( 'run_id' => $run->get_run_id() );
    }

    private function format_status( string $status, ?string $completed_at = null ): array {
        return array(
            'status'       => $status,
            'completed_at' => $completed_at,
        );
    }
}
