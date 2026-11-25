<?php

namespace Hostinger\Reach\Api;

use Hostinger\Reach\Api\Handlers\ReachApiHandler;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class RateLimitManager {
    public const OPTION_NAME      = 'hostinger_reach_request_counter';
    public const BATCH_CEILING    = 90;
    public const BACKFILL_CEILING = 60;

    private ReachApiHandler $reach_api_handler;

    public function __construct( ReachApiHandler $reach_api_handler ) {
        $this->reach_api_handler = $reach_api_handler;
    }

    public function init(): void {
        add_filter( 'pre_http_request', array( $this, 'count_request' ), PHP_INT_MAX, 3 );
    }

    public function count_request( mixed $preempt, array $args, string $url ): mixed {
        if ( $preempt === false && str_starts_with( $url, $this->reach_api_handler->get_api_basename() ) ) {
            $this->increment();
        }

        return $preempt;
    }

    public function get_next_available_at( int $ceiling ): int {
        if ( $this->get_current_count() < $ceiling ) {
            return time();
        }

        return ( $this->get_current_minute() + 1 ) * MINUTE_IN_SECONDS;
    }

    private function get_current_count(): int {
        /* Other PHP processes (Action Scheduler runners, live requests) update the counter, so always read it fresh. */
        wp_cache_delete( self::OPTION_NAME, 'options' );
        $counter = get_option( self::OPTION_NAME, array() );

        if ( ! is_array( $counter ) || ( $counter['minute'] ?? 0 ) !== $this->get_current_minute() ) {
            return 0;
        }

        return (int) ( $counter['count'] ?? 0 );
    }

    private function increment(): void {
        $counter = array(
            'minute' => $this->get_current_minute(),
            'count'  => $this->get_current_count() + 1,
        );

        update_option( self::OPTION_NAME, $counter, false );
    }

    private function get_current_minute(): int {
        return intdiv( time(), MINUTE_IN_SECONDS );
    }
}
