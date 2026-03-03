<?php
/**
 * Plugin Name: SEOAuto WP Plugin
 * Description: Connects WordPress with SEOAuto platform and runs guided SEO page generation workflow.
 * Version: 0.2.0
 * Author: SEOAuto
 * Text Domain: seoauto-wp-plugin
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'SEOAUTO_WP_PLUGIN_VERSION', '0.2.0' );
define( 'SEOAUTO_WP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SEOAUTO_WP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SEOAUTO_WP_PLUGIN_SLUG', 'seoauto-wp-plugin' );
define( 'SEOAUTO_API_BASE', 'https://panel.seoauto.ai' );

require_once SEOAUTO_WP_PLUGIN_DIR . 'includes/class-seoauto-api.php';
require_once SEOAUTO_WP_PLUGIN_DIR . 'includes/class-seoauto-scraper.php';
require_once SEOAUTO_WP_PLUGIN_DIR . 'includes/class-seoauto-pages.php';
require_once SEOAUTO_WP_PLUGIN_DIR . 'includes/class-seoauto-gallery.php';
require_once SEOAUTO_WP_PLUGIN_DIR . 'includes/class-seoauto-plugin.php';
require_once SEOAUTO_WP_PLUGIN_DIR . 'admin/class-autoseo-admin.php';

function seoauto_wp_plugin_activate() {
    if ( false === get_option( 'seoauto_api_key' ) ) {
        add_option( 'seoauto_api_key', '' );
    }

    if ( false === get_option( 'seoauto_pseo_id' ) ) {
        add_option( 'seoauto_pseo_id', 0 );
    }

    if ( false === get_option( 'seoauto_wizard_done' ) ) {
        add_option( 'seoauto_wizard_done', '0' );
    }

    if ( false === get_option( 'seoauto_page_map' ) ) {
        add_option( 'seoauto_page_map', wp_json_encode( array() ) );
    }

    if ( false === get_option( 'seoauto_disabled_templates' ) ) {
        add_option( 'seoauto_disabled_templates', wp_json_encode( array() ) );
    }
}
register_activation_hook( __FILE__, 'seoauto_wp_plugin_activate' );

function seoauto_wp_plugin_run() {
    $plugin = new SEOAuto_Plugin();
    $plugin->run();
}
seoauto_wp_plugin_run();
