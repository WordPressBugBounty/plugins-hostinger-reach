<?php

namespace Hostinger\Reach\Providers;

use Hostinger\Amplitude\DomainResolver;
use Hostinger\Amplitude\SoftwareIdResolver;
use Hostinger\Reach\Api\Handlers\HostingApiHandler;
use Hostinger\Reach\Api\Routes\HostingRoutes;
use Hostinger\Reach\Container;
use Hostinger\Reach\Functions;
use Hostinger\WpHelper\Config;
use Hostinger\WpHelper\Utils as Helper;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class HostingRoutesProvider implements ProviderInterface {
    public function register( Container $container ): void {
        $container->set(
            HostingApiHandler::class,
            function () use ( $container ) {
                $helper          = $container->get( Helper::class );
                $proxy_client    = $container->get( ClientProvider::PROXY_CLIENT );
                $domain_resolver = new DomainResolver( $helper );

                return new HostingApiHandler(
                    $container->get( Functions::class ),
                    $helper,
                    $proxy_client,
                    new SoftwareIdResolver( $helper, $container->get( Config::class ), $proxy_client, $domain_resolver ),
                    $domain_resolver
                );
            }
        );

        $routes = array(
            HostingRoutes::class => array(
                $container->get( HostingApiHandler::class ),
            ),
        );

        foreach ( $routes as $class_name => $dependencies ) {
            $router = new $class_name( ...$dependencies );
            $container->set(
                $router::class,
                function () use ( $router ) {
                    return $router;
                }
            );

            $route = $container->get( $router::class );
            $route->init();
        }
    }
}
