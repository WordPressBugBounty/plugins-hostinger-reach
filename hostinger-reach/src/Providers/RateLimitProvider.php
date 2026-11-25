<?php

namespace Hostinger\Reach\Providers;

use Hostinger\Reach\Api\Handlers\ReachApiHandler;
use Hostinger\Reach\Api\RateLimitManager;
use Hostinger\Reach\Container;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class RateLimitProvider implements ProviderInterface {
    public function register( Container $container ): void {
        $rate_limit_manager = new RateLimitManager( $container->get( ReachApiHandler::class ) );
        $container->set(
            RateLimitManager::class,
            function () use ( $rate_limit_manager ) {
                return $rate_limit_manager;
            }
        );

        $rate_limit_manager->init();
    }
}
