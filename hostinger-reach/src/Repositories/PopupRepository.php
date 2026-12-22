<?php

namespace Hostinger\Reach\Repositories;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class PopupRepository {
    public const OPTION_NAME = 'hostinger_reach_popups';

    public function get_profile_uuid(): string {
        return (string) ( $this->get_option()['profile_uuid'] ?? '' );
    }

    public function all(): array {
        return array_values( (array) ( $this->get_option()['popups'] ?? array() ) );
    }

    public function add( string $profile_uuid, array $popup ): void {
        $option = $this->get_option();
        $popups = array();

        if ( ( $option['profile_uuid'] ?? '' ) === $profile_uuid ) {
            $popups = (array) ( $option['popups'] ?? array() );
        }

        $uuid            = (string) ( $popup['uuid'] ?? '' );
        $popups[ $uuid ] = array(
            'uuid'    => $uuid,
            'name'    => sanitize_text_field( (string) ( $popup['name'] ?? '' ) ),
            'variant' => sanitize_text_field( (string) ( $popup['variant'] ?? '' ) ),
        );

        $this->save(
            array(
                'profile_uuid' => $profile_uuid,
                'popups'       => $popups,
            )
        );
    }

    public function remove( string $uuid ): void {
        $option = $this->get_option();

        if ( ! isset( $option['popups'][ $uuid ] ) ) {
            return;
        }

        unset( $option['popups'][ $uuid ] );
        $this->save( $option );
    }

    public function clear(): void {
        $this->purge_page_cache_when_changed( delete_option( self::OPTION_NAME ) );
    }

    private function get_option(): array {
        $option = get_option( self::OPTION_NAME, array() );

        return is_array( $option ) ? $option : array();
    }

    private function save( array $option ): void {
        $this->purge_page_cache_when_changed( update_option( self::OPTION_NAME, $option, true ) );
    }

    private function purge_page_cache_when_changed( bool $changed ): void {
        if ( ! $changed || ! has_action( 'litespeed_purge_all' ) ) {
            return;
        }

        do_action( 'litespeed_purge_all' );
    }
}
