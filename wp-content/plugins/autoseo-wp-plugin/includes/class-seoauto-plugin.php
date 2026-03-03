<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SEOAuto_Plugin {
    public function run() {
        if ( is_admin() ) {
            $admin = new SEOAuto_Admin();
            $admin->init();
        }
    }
}
