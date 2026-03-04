<?php
/**
 * SEOAuto Admin Controller
 * Handles top-level menu, wizard flow and dashboard tabs.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SEOAuto_Admin {

    private $api;
    private $scraper;
    private $pages_handler;
    private $gallery_handler;
    private $views_dir;

    public function init() {
        $this->api             = new SEOAuto_API();
        $this->scraper         = new SEOAuto_Scraper();
        $this->pages_handler   = new SEOAuto_Pages();
        $this->gallery_handler = new SEOAuto_Gallery();
        $this->views_dir       = SEOAUTO_WP_PLUGIN_DIR . 'admin/views/';

        add_action( 'admin_menu',             array( $this, 'register_menu' ) );
        add_action( 'admin_enqueue_scripts',  array( $this, 'enqueue_assets' ) );

        // AJAX handlers
        add_action( 'wp_ajax_seoauto_save_api_key',       array( $this, 'ajax_save_api_key' ) );
        add_action( 'wp_ajax_seoauto_wizard_step1',        array( $this, 'ajax_wizard_step1' ) );
        add_action( 'wp_ajax_seoauto_save_master_prompt',  array( $this, 'ajax_save_master_prompt' ) );
        add_action( 'wp_ajax_seoauto_generate_main_json',  array( $this, 'ajax_generate_main_json' ) );
        add_action( 'wp_ajax_seoauto_finish_wizard',       array( $this, 'ajax_finish_wizard' ) );
        add_action( 'wp_ajax_seoauto_trigger_generation',       array( $this, 'ajax_trigger_generation' ) );
        add_action( 'wp_ajax_seoauto_poll_generation',          array( $this, 'ajax_poll_generation' ) );
        add_action( 'wp_ajax_seoauto_check_active_generation',  array( $this, 'ajax_check_active_generation' ) );
        add_action( 'wp_ajax_seoauto_get_pages',           array( $this, 'ajax_get_pages' ) );
        add_action( 'wp_ajax_seoauto_publish_page',        array( $this, 'ajax_publish_page' ) );
        add_action( 'wp_ajax_seoauto_unpublish_page',      array( $this, 'ajax_unpublish_page' ) );
        add_action( 'wp_ajax_seoauto_delete_page',         array( $this, 'ajax_delete_page' ) );
        add_action( 'wp_ajax_seoauto_confirm_existing',    array( $this, 'ajax_confirm_existing' ) );
        add_action( 'wp_ajax_seoauto_upload_image',        array( $this, 'ajax_upload_image' ) );
        add_action( 'wp_ajax_seoauto_reset_plugin',          array( $this, 'ajax_reset_plugin' ) );
        add_action( 'wp_ajax_seoauto_get_banner_images',      array( $this, 'ajax_get_banner_images' ) );
        add_action( 'wp_ajax_seoauto_delete_banner_image',    array( $this, 'ajax_delete_banner_image' ) );
        add_action( 'wp_ajax_seoauto_get_languages',          array( $this, 'ajax_get_languages' ) );
        add_action( 'wp_ajax_seoauto_get_settings',           array( $this, 'ajax_get_settings' ) );
        add_action( 'wp_ajax_seoauto_save_settings',          array( $this, 'ajax_save_settings' ) );
    }

    public function register_menu() {
        add_menu_page(
            'SEOAuto',
            'SEOAuto',
            'manage_options',
            SEOAUTO_WP_PLUGIN_SLUG,
            array( $this, 'render_page' ),
            'dashicons-networking',
            30
        );
    }

    public function enqueue_assets( $hook ) {
        if ( strpos( $hook, SEOAUTO_WP_PLUGIN_SLUG ) === false ) {
            return;
        }

        wp_enqueue_style(
            'seoauto-admin',
            SEOAUTO_WP_PLUGIN_URL . 'admin/css/seoauto-admin.css',
            array(),
            SEOAUTO_WP_PLUGIN_VERSION
        );

        wp_enqueue_media();

        wp_enqueue_script(
            'seoauto-admin',
            SEOAUTO_WP_PLUGIN_URL . 'admin/js/seoauto-admin.js',
            array( 'jquery' ),
            SEOAUTO_WP_PLUGIN_VERSION,
            true
        );

        wp_localize_script( 'seoauto-admin', 'seoauto', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'seoauto_nonce' ),
            'pseo_id'  => (int) get_option( 'seoauto_pseo_id', 0 ),
            'api_base' => SEOAUTO_API_BASE,
        ) );
    }

    // -------------------------------------------------------------------------
    // Page router
    // -------------------------------------------------------------------------

    public function render_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $api_key    = get_option( 'seoauto_api_key', '' );
        $wizard_done = get_option( 'seoauto_wizard_done', '0' );

        echo '<div class="wrap seoauto-wrap">';

        if ( ! $api_key ) {
            require $this->views_dir . 'api-key.php';
        } elseif ( '1' !== $wizard_done ) {
            $step = isset( $_GET['seoauto_step'] ) ? intval( $_GET['seoauto_step'] ) : 1; // phpcs:ignore
            $this->render_wizard_step( $step );
        } else {
            $tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'dashboard'; // phpcs:ignore
            $this->render_dashboard( $tab );
        }

        echo '</div><!-- .seoauto-wrap -->';
    }

    private function render_wizard_step( $step ) {
        switch ( $step ) {
            case 1:
                require $this->views_dir . 'wizard-step1.php';
                break;
            case 2:
                require $this->views_dir . 'wizard-step2.php';
                break;
            case 3:
                require $this->views_dir . 'wizard-step3.php';
                break;
            default:
                require $this->views_dir . 'wizard-step1.php';
                break;
        }
    }

    private function render_dashboard( $tab ) {
        $pseo_id          = (int) get_option( 'seoauto_pseo_id', 0 );
        $user             = $this->api->get_user_me();
        $general_settings = $this->api->get_general_settings();

        $tabs = array(
            'dashboard' => 'Dashboard',
            'pages'     => 'Pages',
            'gallery'   => 'Gallery',
            'settings'  => 'Settings',
        );

        echo '<h1 class="seoauto-heading">SEOAuto</h1>';
        echo '<nav class="nav-tab-wrapper seoauto-tabs">';
        foreach ( $tabs as $key => $label ) {
            $url     = add_query_arg( array( 'page' => SEOAUTO_WP_PLUGIN_SLUG, 'tab' => $key ), admin_url( 'admin.php' ) );
            $active  = ( $key === $tab ) ? ' nav-tab-active' : '';
            echo '<a href="' . esc_url( $url ) . '" class="nav-tab' . esc_attr( $active ) . '">' . esc_html( $label ) . '</a>';
        }
        echo '</nav>';

        switch ( $tab ) {
            case 'pages':
                require $this->views_dir . 'pages-list.php';
                break;
            case 'gallery':
                require $this->views_dir . 'gallery.php';
                break;
            case 'settings':
                require $this->views_dir . 'settings.php';
                break;
            default:
                require $this->views_dir . 'dashboard.php';
                break;
        }
    }

    // -------------------------------------------------------------------------
    // AJAX handlers
    // -------------------------------------------------------------------------

    private function verify_nonce() {
        if ( ! check_ajax_referer( 'seoauto_nonce', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => 'Security check failed.' ), 403 );
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Insufficient permissions.' ), 403 );
        }
    }

    private function parse_internal_links_input( $raw ) {
        if ( ! is_string( $raw ) ) {
            return array();
        }

        $parts = preg_split( '/[\r\n,]+/', $raw );
        $clean = array();

        foreach ( (array) $parts as $item ) {
            $item = trim( $item );
            if ( ! $item ) {
                continue;
            }

            $url = esc_url_raw( $item, array( 'http', 'https' ) );
            if ( ! $url ) {
                continue;
            }

            $clean[ $url ] = $url;
        }

        return array_values( $clean );
    }

    private function get_primary_language_code( $main_json, $default = 'en-US' ) {
        if ( is_string( $main_json ) ) {
            $decoded = json_decode( $main_json, true );
            if ( json_last_error() === JSON_ERROR_NONE ) {
                $main_json = $decoded;
            }
        }

        if ( ! is_array( $main_json ) || empty( $main_json['languages'] ) ) {
            return $default;
        }

        $languages = $main_json['languages'];

        if ( isset( $languages[0]['key'] ) ) {
            return sanitize_text_field( $languages[0]['key'] );
        }

        if ( is_array( $languages ) ) {
            $keys = array_keys( $languages );
            if ( ! empty( $keys ) && is_string( $keys[0] ) ) {
                return sanitize_text_field( $keys[0] );
            }
        }

        return $default;
    }

    private function extract_single_language_links_from_pseo( $pseo_data ) {
        $main_json = isset( $pseo_data['main_json'] ) ? $pseo_data['main_json'] : null;
        $lang_code = $this->get_primary_language_code( $main_json, 'en-US' );

        $pool = array();
        if ( isset( $pseo_data['internal_link_pool'] ) && is_array( $pseo_data['internal_link_pool'] ) ) {
            $pool = $pseo_data['internal_link_pool'];
        }

        $links = array();
        if ( isset( $pool[ $lang_code ] ) && is_array( $pool[ $lang_code ] ) ) {
            $links = $pool[ $lang_code ];
        } elseif ( ! empty( $pool ) ) {
            $first = reset( $pool );
            if ( is_array( $first ) ) {
                $links = $first;
            }
        }

        $links = array_values( array_filter( array_map( 'esc_url_raw', (array) $links ) ) );

        return array(
            'lang_code' => $lang_code,
            'links'     => $links,
        );
    }

    public function ajax_save_api_key() {
        $this->verify_nonce();

        $previous_api_key = (string) get_option( 'seoauto_api_key', '' );
        $api_key = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';

        if ( ! $api_key ) {
            wp_send_json_error( array( 'message' => 'API key is required.' ) );
        }

        $test_api = new SEOAuto_API( $api_key );
        $result   = $test_api->get_user_me();

        if ( isset( $result['error'] ) ) {
            wp_send_json_error( array( 'message' => 'Invalid API key. Please check your SEOAuto account.' ) );
        }

        // If API key changed, clear local setup state to prevent cross-account mixing.
        if ( $previous_api_key && $previous_api_key !== $api_key ) {
            delete_option( 'seoauto_pseo_id' );
            update_option( 'seoauto_wizard_done', '0' );
        }

        update_option( 'seoauto_api_key', $api_key );

        // Fetch all PSEO records belonging to this user.
        $user_id    = isset( $result['data']['id'] ) ? sanitize_text_field( $result['data']['id'] ) : '';
        $test_api2  = new SEOAuto_API( $api_key );
        $pseo_list  = $test_api2->list_pseo( $user_id );
        $wizard_url = add_query_arg( array( 'page' => SEOAUTO_WP_PLUGIN_SLUG, 'seoauto_step' => 1 ), admin_url( 'admin.php' ) );

        if ( ! isset( $pseo_list['error'] ) && ! empty( $pseo_list['data'] ) ) {
            wp_send_json_success( array(
                'has_existing' => true,
                'pseo_list'    => $pseo_list['data'],
                'wizard_url'   => $wizard_url,
            ) );
        }

        wp_send_json_success( array(
            'has_existing' => false,
            'redirect'     => $wizard_url,
        ) );
    }

    public function ajax_confirm_existing() {
        $this->verify_nonce();

        $pseo_id = isset( $_POST['pseo_id'] ) ? intval( $_POST['pseo_id'] ) : 0;

        if ( ! $pseo_id ) {
            wp_send_json_error( array( 'message' => 'Invalid PSEO ID.' ) );
        }

        update_option( 'seoauto_pseo_id', $pseo_id );
        update_option( 'seoauto_wizard_done', '1' );

        wp_send_json_success( array(
            'redirect' => add_query_arg( array( 'page' => SEOAUTO_WP_PLUGIN_SLUG ), admin_url( 'admin.php' ) ),
        ) );
    }

    public function ajax_wizard_step1() {
        $this->verify_nonce();

        $site_url      = get_site_url();
        $master_prompt = isset( $_POST['master_prompt'] ) ? sanitize_textarea_field( wp_unslash( $_POST['master_prompt'] ) ) : '';
        $force_new     = isset( $_POST['force_new'] ) ? ( '1' === sanitize_text_field( wp_unslash( $_POST['force_new'] ) ) ) : false;

        // Fallback: build prompt server-side if textarea was empty
        if ( ! $master_prompt ) {
            $master_prompt = $this->scraper->build_master_prompt();
        }
        $colors = $this->scraper->get_theme_colors();

        $pseo_payload = array(
            'master_prompt'        => $master_prompt,
            'website_bg_color'     => sanitize_hex_color( $colors['bg_color'] ),
            'website_fg_color'     => sanitize_hex_color( $colors['fg_color'] ),
            'website_header_color' => sanitize_hex_color( $colors['header_color'] ),
            'website_text_color'   => sanitize_hex_color( $colors['text_color'] ),
        );

        if ( $force_new ) {
            // Explicit "start fresh": ensure no local stale setup is reused.
            delete_option( 'seoauto_pseo_id' );
            update_option( 'seoauto_wizard_done', '0' );
        }

        if ( ! $force_new ) {
            // Check if PSEO already exists for this website and reuse it by default.
            $result = $this->api->find_pseo( $site_url );

            if ( isset( $result['error'] ) ) {
                wp_send_json_error( array( 'message' => $result['error'] ) );
            }

            if ( ! empty( $result['data'] ) ) {
                $pseo_id = $result['data'][0]['id'];
                update_option( 'seoauto_pseo_id', $pseo_id );
                // Update existing record with new prompt/colors/links
                $this->api->update_pseo( $pseo_id, $pseo_payload );
                wp_send_json_success( array(
                    'pseo_id'   => $pseo_id,
                    'existing'  => true,
                    'redirect'  => add_query_arg( array( 'page' => SEOAUTO_WP_PLUGIN_SLUG, 'seoauto_step' => 2 ), admin_url( 'admin.php' ) ),
                ) );
            }
        }

        // Create new PSEO with master_prompt included
        $create = $this->api->create_pseo( $site_url, $master_prompt );

        if ( isset( $create['error'] ) ) {
            wp_send_json_error( array( 'message' => $create['error'] ) );
        }

        $pseo_id = $create['data']['id'];
        update_option( 'seoauto_pseo_id', $pseo_id );

        // Also patch with colors and link pool
        $this->api->update_pseo( $pseo_id, array(
            'website_bg_color'     => $pseo_payload['website_bg_color'],
            'website_fg_color'     => $pseo_payload['website_fg_color'],
            'website_header_color' => $pseo_payload['website_header_color'],
            'website_text_color'   => $pseo_payload['website_text_color'],
        ) );

        wp_send_json_success( array(
            'pseo_id'  => $pseo_id,
            'existing' => false,
            'redirect' => add_query_arg( array( 'page' => SEOAUTO_WP_PLUGIN_SLUG, 'seoauto_step' => 2 ), admin_url( 'admin.php' ) ),
        ) );
    }

    public function ajax_save_master_prompt() {
        $this->verify_nonce();

        $pseo_id = (int) get_option( 'seoauto_pseo_id', 0 );

        if ( ! $pseo_id ) {
            wp_send_json_error( array( 'message' => 'PSEO record not found. Please run Step 1 again.' ) );
        }

        $master_prompt = isset( $_POST['master_prompt'] ) ? sanitize_textarea_field( wp_unslash( $_POST['master_prompt'] ) ) : '';

        $colors  = $this->scraper->get_theme_colors();

        $data = array(
            'master_prompt'        => $master_prompt,
            'website_bg_color'     => sanitize_hex_color( $colors['bg_color'] ),
            'website_fg_color'     => sanitize_hex_color( $colors['fg_color'] ),
            'website_header_color' => sanitize_hex_color( $colors['header_color'] ),
            'website_text_color'   => sanitize_hex_color( $colors['text_color'] ),
        );

        $result = $this->api->update_pseo( $pseo_id, $data );

        if ( isset( $result['error'] ) ) {
            wp_send_json_error( array( 'message' => $result['error'] ) );
        }

        wp_send_json_success( array(
            'redirect' => add_query_arg( array( 'page' => SEOAUTO_WP_PLUGIN_SLUG, 'seoauto_step' => 3 ), admin_url( 'admin.php' ) ),
        ) );
    }

    public function ajax_generate_main_json() {
        $this->verify_nonce();

        $pseo_id       = (int) get_option( 'seoauto_pseo_id', 0 );
        $description   = isset( $_POST['description'] )   ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '';
        $language_code = isset( $_POST['language_code'] ) ? sanitize_text_field( wp_unslash( $_POST['language_code'] ) )    : 'en-US';

        if ( ! $pseo_id ) {
            wp_send_json_error( array( 'message' => 'PSEO record not found.' ) );
        }

        if ( strlen( $description ) < 150 ) {
            wp_send_json_error( array( 'message' => 'Description must be at least 150 characters.' ) );
        }

        $result = $this->api->generate_main_json( $pseo_id, $description, $language_code );

        if ( isset( $result['error'] ) ) {
            wp_send_json_error( array( 'message' => $result['error'] ) );
        }

        wp_send_json_success( $result );
    }

    public function ajax_get_languages() {
        $this->verify_nonce();

        $result = $this->api->get_languages();

        if ( isset( $result['error'] ) ) {
            wp_send_json_error( array( 'message' => $result['error'] ) );
        }

        $languages = isset( $result['data'] ) ? $result['data'] : array();
        wp_send_json_success( array( 'languages' => $languages ) );
    }

    public function ajax_finish_wizard() {
        $this->verify_nonce();

        $pseo_id = (int) get_option( 'seoauto_pseo_id', 0 );
        if ( ! $pseo_id ) {
            wp_send_json_error( array( 'message' => 'PSEO record not found.' ) );
        }

        $pseo_data = $this->api->fetch_pseo( $pseo_id );
        if ( isset( $pseo_data['error'] ) ) {
            wp_send_json_error( array( 'message' => $pseo_data['error'] ) );
        }

        $links_info = $this->extract_single_language_links_from_pseo( $pseo_data['data'] );
        if ( empty( $links_info['links'] ) ) {
            wp_send_json_error( array( 'message' => 'Setup required: Add at least one internal URL before finishing setup.' ) );
        }

        update_option( 'seoauto_wizard_done', '1' );

        wp_send_json_success( array(
            'redirect' => add_query_arg( array( 'page' => SEOAUTO_WP_PLUGIN_SLUG ), admin_url( 'admin.php' ) ),
        ) );
    }

    public function ajax_trigger_generation() {
        $this->verify_nonce();

        $pseo_id    = (int) get_option( 'seoauto_pseo_id', 0 );
        $post_count = isset( $_POST['post_count'] ) ? intval( $_POST['post_count'] ) : 10;

        if ( ! $pseo_id ) {
            wp_send_json_error( array( 'message' => 'PSEO record not found.' ) );
        }

        $result = $this->api->trigger_generation( $pseo_id, $post_count );

        if ( isset( $result['error'] ) ) {
            wp_send_json_error( array( 'message' => $result['error'] ) );
        }

        wp_send_json_success( $result );
    }

    public function ajax_poll_generation() {
        $this->verify_nonce();

        $generation_id = isset( $_POST['generation_id'] ) ? intval( $_POST['generation_id'] ) : 0;

        if ( ! $generation_id ) {
            wp_send_json_error( array( 'message' => 'Invalid generation ID.' ) );
        }

        $result = $this->api->get_generation_status( $generation_id );

        if ( isset( $result['error'] ) ) {
            wp_send_json_error( array( 'message' => $result['error'] ) );
        }

        wp_send_json_success( $result );
    }

    public function ajax_check_active_generation() {
        $this->verify_nonce();

        $pseo_id = (int) get_option( 'seoauto_pseo_id', 0 );
        if ( ! $pseo_id ) {
            wp_send_json_success( array( 'active' => false ) );
            return;
        }

        $result = $this->api->list_generations( $pseo_id );

        if ( isset( $result['error'] ) ) {
            wp_send_json_success( array( 'active' => false ) );
            return;
        }

        $list = isset( $result['data'] ) ? (array) $result['data'] : array();

        // Find the most recent generation that is still running
        $active_statuses = array( 'pending', 'running', 'processing', 'queued' );
        $active = null;
        foreach ( $list as $gen ) {
            $status = isset( $gen['status'] ) ? strtolower( $gen['status'] ) : '';
            if ( in_array( $status, $active_statuses, true ) ) {
                $active = $gen;
                break; // list is ordered newest first by the API
            }
        }

        if ( ! $active ) {
            wp_send_json_success( array( 'active' => false ) );
            return;
        }

        wp_send_json_success( array(
            'active'        => true,
            'generation_id' => isset( $active['id'] ) ? $active['id'] : 0,
            'status'        => isset( $active['status'] ) ? $active['status'] : '',
            'post_count'    => isset( $active['post_count'] ) ? intval( $active['post_count'] ) : 0,
            'created_count' => isset( $active['created_count'] ) ? intval( $active['created_count'] ) : 0,
        ) );
    }

    public function ajax_get_pages() {
        $this->verify_nonce();

        $pseo_id = (int) get_option( 'seoauto_pseo_id', 0 );
        $page    = isset( $_POST['page'] ) ? intval( $_POST['page'] ) : 1;
        // 'posts' has no status field — status filter is handled client-side via wp_post_id presence

        // Determine language code from pseo main_json first language entry.
        $language_code = 'en-US';
        $pseo_data = $this->api->fetch_pseo( $pseo_id );
        if ( ! isset( $pseo_data['error'] ) ) {
            $mj_raw = isset( $pseo_data['data']['main_json'] ) ? $pseo_data['data']['main_json'] : '';
            if ( $mj_raw ) {
                $mj = is_array( $mj_raw ) ? $mj_raw : json_decode( $mj_raw, true );
                if ( $mj && isset( $mj['languages'] ) ) {
                    if ( isset( $mj['languages'][0]['key'] ) ) {
                        // Array format: [{key: "en-US", ...}]
                        $language_code = sanitize_text_field( $mj['languages'][0]['key'] );
                    } elseif ( is_array( $mj['languages'] ) ) {
                        // Object format: {"en-US": {...}}
                        $keys = array_keys( $mj['languages'] );
                        if ( $keys ) {
                            $language_code = sanitize_text_field( $keys[0] );
                        }
                    }
                }
            }
        }

        $result = $this->api->get_pages( $pseo_id, $page, 50, $language_code );

        if ( isset( $result['error'] ) ) {
            wp_send_json_error( array( 'message' => $result['error'] ) );
        }

        // Enrich each post with its WordPress publish status
        $map = json_decode( get_option( 'seoauto_page_map', '{}' ), true );
        if ( ! is_array( $map ) ) {
            $map = array();
        }

        $posts = isset( $result['data'] ) ? (array) $result['data'] : array();
        foreach ( $posts as &$post ) {
            $did = isset( $post['id'] ) ? (int) $post['id'] : 0;
            if ( $did && isset( $map[ $did ] ) && $map[ $did ] ) {
                $wp_id             = (int) $map[ $did ];
                $post['wp_post_id'] = $wp_id;
                $post['wp_url']     = get_permalink( $wp_id ) ?: '';
            } else {
                $post['wp_post_id'] = null;
                $post['wp_url']     = null;
            }
        }
        unset( $post );
        $result['data'] = $posts;

        wp_send_json_success( $result );
    }

    public function ajax_get_banner_images() {
        $this->verify_nonce();

        $pseo_id = (int) get_option( 'seoauto_pseo_id', 0 );
        if ( ! $pseo_id ) {
            wp_send_json_error( array( 'message' => 'No PSEO record found.' ) );
        }

        $result = $this->api->fetch_pseo( $pseo_id );

        if ( isset( $result['error'] ) ) {
            wp_send_json_error( array( 'message' => $result['error'] ) );
        }

        $data        = isset( $result['data'] ) ? $result['data'] : array();
        $raw_images  = isset( $data['banner_images'] ) ? (array) $data['banner_images'] : array();
        $base        = SEOAUTO_API_BASE;
        $images      = array();

        foreach ( $raw_images as $junction ) {
            if ( ! is_array( $junction ) ) {
                continue;
            }
            $file = isset( $junction['directus_files_id'] ) ? $junction['directus_files_id'] : null;
            // expand may return object or plain uuid string
            if ( is_array( $file ) ) {
                $uuid  = isset( $file['id'] ) ? $file['id'] : '';
                $title = isset( $file['title'] ) ? $file['title'] : $uuid;
            } else {
                $uuid  = $file;
                $title = $uuid;
            }
            if ( ! $uuid ) {
                continue;
            }
            $images[] = array(
                'uuid'  => $uuid,
                'url'   => $base . '/assets/' . $uuid,
                'title' => $title,
            );
        }

        wp_send_json_success( array( 'banner_images' => $images, 'count' => count( $images ) ) );
    }

    public function ajax_publish_page() {
        $this->verify_nonce();

        $page_data_raw = isset( $_POST['page_data'] ) ? wp_unslash( $_POST['page_data'] ) : ''; // phpcs:ignore
        $page_data     = json_decode( $page_data_raw, true );

        if ( ! $page_data || ! isset( $page_data['id'] ) ) {
            wp_send_json_error( array( 'message' => 'Invalid page data.' ) );
        }

        $result = $this->pages_handler->publish_to_wp( $page_data );

        if ( is_string( $result ) ) {
            wp_send_json_error( array( 'message' => $result ) );
        }

        $wp_id  = (int) $result;
        $wp_url = get_permalink( $wp_id ) ?: '';

        wp_send_json_success( array( 'wp_post_id' => $wp_id, 'wp_url' => $wp_url ) );
    }

    public function ajax_unpublish_page() {
        $this->verify_nonce();

        $page_id    = isset( $_POST['page_id'] )    ? intval( $_POST['page_id'] )    : 0;
        $wp_post_id = isset( $_POST['wp_post_id'] ) ? intval( $_POST['wp_post_id'] ) : 0;

        if ( ! $page_id ) {
            wp_send_json_error( array( 'message' => 'Invalid page ID.' ) );
        }

        // Try to set the WP post to draft; silently skip if it doesn't exist.
        if ( $wp_post_id ) {
            $wp_post = get_post( $wp_post_id );
            if ( $wp_post ) {
                wp_update_post( array(
                    'ID'          => $wp_post_id,
                    'post_status' => 'draft',
                ) );
            }
            // If post not found (site rebuilt, etc.) — ignore silently.
        }

        // Remove from seoauto_page_map.
        $map = json_decode( get_option( 'seoauto_page_map', '{}' ), true );
        if ( ! is_array( $map ) ) {
            $map = array();
        }
        unset( $map[ $page_id ] );
        update_option( 'seoauto_page_map', wp_json_encode( $map ) );

        wp_send_json_success();
    }

    public function ajax_delete_page() {
        $this->verify_nonce();

        $page_id = isset( $_POST['page_id'] ) ? intval( $_POST['page_id'] ) : 0;

        if ( ! $page_id ) {
            wp_send_json_error( array( 'message' => 'Invalid page ID.' ) );
        }

        $this->pages_handler->delete_page( $page_id );
        wp_send_json_success();
    }

    public function ajax_upload_image() {
        $this->verify_nonce();

        $attachment_id = isset( $_POST['attachment_id'] ) ? intval( $_POST['attachment_id'] ) : 0;
        $pseo_id       = (int) get_option( 'seoauto_pseo_id', 0 );

        if ( ! $attachment_id || ! $pseo_id ) {
            wp_send_json_error( array( 'message' => 'Missing attachment or PSEO ID.' ) );
        }

        $result = $this->gallery_handler->upload_wp_attachment( $attachment_id, $pseo_id );

        if ( isset( $result['error'] ) ) {
            wp_send_json_error( array( 'message' => $result['error'] ) );
        }

        wp_send_json_success( $result );
    }

    public function ajax_reset_plugin() {
        $this->verify_nonce();

        delete_option( 'seoauto_api_key' );
        delete_option( 'seoauto_pseo_id' );
        delete_option( 'seoauto_wizard_done' );
        delete_option( 'seoauto_page_map' );
        delete_option( 'seoauto_disabled_templates' );

        wp_send_json_success( array(
            'redirect' => add_query_arg( array( 'page' => SEOAUTO_WP_PLUGIN_SLUG ), admin_url( 'admin.php' ) ),
        ) );
    }

    public function ajax_delete_banner_image() {
        $this->verify_nonce();

        $uuid    = isset( $_POST['uuid'] ) ? sanitize_text_field( wp_unslash( $_POST['uuid'] ) ) : '';
        $pseo_id = (int) get_option( 'seoauto_pseo_id', 0 );

        if ( ! $uuid || ! $pseo_id ) {
            wp_send_json_error( array( 'message' => 'Missing image UUID or PSEO ID.' ) );
        }

        // Fetch current list, filter out the target UUID
        $pseo       = $this->api->fetch_pseo( $pseo_id );
        $raw_images = isset( $pseo['data']['banner_images'] ) ? (array) $pseo['data']['banner_images'] : array();
        $keep       = array();

        foreach ( $raw_images as $junction ) {
            if ( ! is_array( $junction ) ) {
                continue;
            }
            $file = isset( $junction['directus_files_id'] ) ? $junction['directus_files_id'] : null;
            $fid  = is_array( $file ) ? ( isset( $file['id'] ) ? $file['id'] : '' ) : $file;
            if ( $fid && $fid !== $uuid ) {
                $keep[] = array( 'directus_files_id' => $fid );
            }
        }

        $result = $this->api->link_banner_images( $pseo_id, $keep );

        if ( isset( $result['error'] ) ) {
            wp_send_json_error( array( 'message' => $result['error'] ) );
        }

        wp_send_json_success();
    }

    public function ajax_get_settings() {
        $this->verify_nonce();

        $pseo_id = (int) get_option( 'seoauto_pseo_id', 0 );
        if ( ! $pseo_id ) {
            wp_send_json_error( array( 'message' => 'No PSEO record found.' ) );
        }

        $result = $this->api->fetch_pseo( $pseo_id );

        if ( isset( $result['error'] ) ) {
            wp_send_json_error( array( 'message' => $result['error'] ) );
        }

        $data = isset( $result['data'] ) ? $result['data'] : array();
        $links_info = $this->extract_single_language_links_from_pseo( $data );

        wp_send_json_success( array(
            'master_prompt'        => isset( $data['master_prompt'] ) ? $data['master_prompt'] : '',
            'main_json'            => isset( $data['main_json'] )     ? $data['main_json']     : null,
            'theme_colors'         => $this->scraper->get_theme_colors(),
            'internal_links'       => implode( "\n", $links_info['links'] ),
            'internal_links_lang'  => $links_info['lang_code'],
            'internal_links_count' => count( $links_info['links'] ),
        ) );
    }

    public function ajax_save_settings() {
        $this->verify_nonce();

        $pseo_id = (int) get_option( 'seoauto_pseo_id', 0 );
        if ( ! $pseo_id ) {
            wp_send_json_error( array( 'message' => 'No PSEO record found.' ) );
        }

        $field = isset( $_POST['field'] ) ? sanitize_key( $_POST['field'] ) : '';

        if ( $field === 'master_prompt' ) {
            $value  = isset( $_POST['value'] ) ? sanitize_textarea_field( wp_unslash( $_POST['value'] ) ) : '';
            $result = $this->api->update_pseo( $pseo_id, array( 'master_prompt' => $value ) );
        } elseif ( $field === 'main_json' ) {
            $raw    = isset( $_POST['value'] ) ? wp_unslash( $_POST['value'] ) : '';
            $parsed = json_decode( $raw, true );
            if ( json_last_error() !== JSON_ERROR_NONE ) {
                wp_send_json_error( array( 'message' => 'Invalid JSON: ' . json_last_error_msg() ) );
            }
            $result = $this->api->update_pseo( $pseo_id, array( 'main_json' => $parsed ) );
        } elseif ( $field === 'internal_links' ) {
            $raw_links = isset( $_POST['value'] ) ? wp_unslash( $_POST['value'] ) : '';
            $links     = $this->parse_internal_links_input( (string) $raw_links );

            if ( empty( $links ) ) {
                wp_send_json_error( array( 'message' => 'Setup required: Please add at least one valid internal URL.' ) );
            }

            $pseo_data = $this->api->fetch_pseo( $pseo_id );
            if ( isset( $pseo_data['error'] ) ) {
                wp_send_json_error( array( 'message' => $pseo_data['error'] ) );
            }

            $main_json = isset( $pseo_data['data']['main_json'] ) ? $pseo_data['data']['main_json'] : null;
            $lang_code = $this->get_primary_language_code( $main_json, 'en-US' );

            $result = $this->api->update_pseo( $pseo_id, array(
                'internal_link_pool' => array( $lang_code => $links ),
            ) );
        } else {
            wp_send_json_error( array( 'message' => 'Unknown field.' ) );
        }

        if ( isset( $result['error'] ) ) {
            wp_send_json_error( array( 'message' => $result['error'] ) );
        }

        wp_send_json_success();
    }}