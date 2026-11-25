<?php

namespace Hostinger\Reach\Jobs;

use Hostinger\Reach\Api\Handlers\ReachApiHandler;
use Hostinger\Reach\Api\RateLimitManager;

defined( 'ABSPATH' ) || exit;

abstract class AbstractRateLimitedBatchedJob extends AbstractBatchedJob {

    protected RateLimitManager $rate_limit_manager;

    public function __construct( ActionScheduler $action_scheduler, ReachApiHandler $reach_api_handler, RateLimitManager $rate_limit_manager ) {
        parent::__construct( $action_scheduler, $reach_api_handler );
        $this->rate_limit_manager = $rate_limit_manager;
    }

    protected function get_next_batch_timestamp(): int {
        return $this->rate_limit_manager->get_next_available_at( RateLimitManager::BATCH_CEILING );
    }
}
