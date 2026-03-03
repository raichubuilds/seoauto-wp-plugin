<?php

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

delete_option( 'seoauto_api_key' );
delete_option( 'seoauto_pseo_id' );
delete_option( 'seoauto_wizard_done' );
delete_option( 'seoauto_page_map' );
delete_option( 'seoauto_disabled_templates' );
