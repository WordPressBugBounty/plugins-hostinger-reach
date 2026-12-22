<?php

namespace Hostinger\Reach\Integrations\Reach;

use Hostinger\Reach\Api\ApiKeyManager;
use Hostinger\Reach\Blocks\SubscriptionFormBlock;
use Hostinger\Reach\Functions;
use Hostinger\Reach\Repositories\PopupRepository;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ReachFormBuilder {

    public const SCRIPT_HANDLE  = 'hostinger-reach-embed';
    public const SHORTCODE_NAME = 'hostinger_reach_form';

    protected Functions $functions;
    private ApiKeyManager $api_key_manager;
    private PopupRepository $popup_repository;

    public function __construct( Functions $functions, ApiKeyManager $api_key_manager, PopupRepository $popup_repository ) {
        $this->functions        = $functions;
        $this->api_key_manager  = $api_key_manager;
        $this->popup_repository = $popup_repository;
    }

    public function init(): void {
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_embed_script' ) );
        add_shortcode( self::SHORTCODE_NAME, array( $this, 'render_shortcode' ) );
    }

    public function enqueue_embed_script(): void {
        if ( ! apply_filters( 'hostinger_reach_load_embed_script', true ) ) {
            return;
        }

        $file_name = 'reach-embed-loader.js';
        $file_path = $this->functions->get_frontend_dir() . $file_name;

        if ( ! file_exists( $file_path ) ) {
            return;
        }

        wp_enqueue_script(
            self::SCRIPT_HANDLE,
            Functions::get_frontend_url() . $file_name,
            array(),
            filemtime( $file_path ),
            true
        );

        wp_localize_script(
            self::SCRIPT_HANDLE,
            'hostinger_reach_embed_data',
            array_merge(
                array(
                    'src' => HOSTINGER_REACH_EMBED_SCRIPT_URL,
                ),
                $this->get_popup_data()
            )
        );
    }

    public function render_shortcode( mixed $atts ): string {
        $atts = shortcode_atts(
            array(
                'formbuilderid' => '',
            ),
            is_array( $atts ) ? $atts : array(),
            self::SHORTCODE_NAME
        );

        $form_builder_id = sanitize_text_field( $atts['formbuilderid'] );

        if ( empty( $form_builder_id ) ) {
            return '';
        }

        ob_start();
        SubscriptionFormBlock::render_block_html( array( 'formBuilderId' => $form_builder_id ) );

        return (string) ob_get_clean();
    }

    private function get_popup_data(): array {
        $profile_uuid = $this->popup_repository->get_profile_uuid();
        $popups       = $this->popup_repository->all();

        if ( $profile_uuid === '' || empty( $popups ) || ! $this->api_key_manager->is_connected() ) {
            return array();
        }

        return array(
            'profile' => $profile_uuid,
            'popups'  => implode( ',', wp_list_pluck( $popups, 'uuid' ) ),
        );
    }
}
