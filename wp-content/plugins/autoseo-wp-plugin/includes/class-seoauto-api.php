<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SEOAuto_API {

    private $api_key;
    private $base;

    public function __construct( $api_key = '' ) {
        $this->api_key = $api_key ? $api_key : get_option( 'seoauto_api_key', '' );
        $this->base    = SEOAUTO_API_BASE;
    }

    // -------------------------------------------------------------------------
    // Internal helpers
    // -------------------------------------------------------------------------

    private function extract_error( $data, $raw_body, $code ) {
        // Directus standard: { errors: [{ message, extensions }] }
        if ( isset( $data['errors'][0]['message'] ) ) {
            return $data['errors'][0]['message'];
        }
        // Some endpoints return { error: { message } }
        if ( isset( $data['error']['message'] ) ) {
            return $data['error']['message'];
        }
        // Custom endpoint returns { success: false, message: "..." }
        if ( isset( $data['message'] ) ) {
            return $data['message'];
        }
        // Fallback: show raw body (truncated) so developer can see what came back
        $raw = trim( $raw_body );
        if ( $raw ) {
            return 'HTTP ' . $code . ': ' . substr( $raw, 0, 300 );
        }
        return 'HTTP ' . $code;
    }

    private function headers() {
        return array(
            'Authorization' => 'Bearer ' . $this->api_key,
            'Content-Type'  => 'application/json',
        );
    }

    private function get( $path ) {
        $response = wp_remote_get(
            $this->base . $path,
            array(
                'headers' => $this->headers(),
                'timeout' => 30,
            )
        );

        if ( is_wp_error( $response ) ) {
            return array( 'error' => $response->get_error_message() );
        }

        $body = wp_remote_retrieve_body( $response );
        $code = wp_remote_retrieve_response_code( $response );
        $data = json_decode( $body, true );

        if ( $code >= 400 ) {
            $msg = $this->extract_error( $data, $body, $code );
            return array( 'error' => $msg );
        }

        return $data;
    }

    private function post( $path, $body ) {
        $json = wp_json_encode( $body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

        // Encoding guard: if json_encode failed (e.g. invalid UTF-8), force clean encode
        if ( false === $json ) {
            array_walk_recursive( $body, function ( &$val ) {
                if ( is_string( $val ) ) {
                    $val = mb_convert_encoding( $val, 'UTF-8', 'UTF-8' );
                }
            } );
            $json = json_encode( $body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
        }

        $response = wp_remote_request(
            $this->base . $path,
            array(
                'method'  => 'POST',
                'headers' => $this->headers(),
                'body'    => $json,
                'timeout' => 60,
            )
        );

        if ( is_wp_error( $response ) ) {
            return array( 'error' => $response->get_error_message() );
        }

        $resp_body = wp_remote_retrieve_body( $response );
        $code      = wp_remote_retrieve_response_code( $response );
        $data      = json_decode( $resp_body, true );

        if ( $code >= 400 ) {
            $msg = $this->extract_error( $data, $resp_body, $code );
            return array( 'error' => $msg );
        }

        return $data;
    }

    private function patch( $path, $body ) {
        $json = wp_json_encode( $body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
        if ( false === $json ) {
            array_walk_recursive( $body, function ( &$val ) {
                if ( is_string( $val ) ) {
                    $val = mb_convert_encoding( $val, 'UTF-8', 'UTF-8' );
                }
            } );
            $json = json_encode( $body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
        }

        $response = wp_remote_request(
            $this->base . $path,
            array(
                'method'  => 'PATCH',
                'headers' => $this->headers(),
                'body'    => $json,
                'timeout' => 30,
            )
        );

        if ( is_wp_error( $response ) ) {
            return array( 'error' => $response->get_error_message() );
        }

        $resp_body = wp_remote_retrieve_body( $response );
        $code      = wp_remote_retrieve_response_code( $response );
        $data      = json_decode( $resp_body, true );

        if ( $code >= 400 ) {
            $msg = $this->extract_error( $data, $resp_body, $code );
            return array( 'error' => $msg );
        }

        return $data;
    }

    private function delete( $path ) {
        $response = wp_remote_request(
            $this->base . $path,
            array(
                'method'  => 'DELETE',
                'headers' => $this->headers(),
                'timeout' => 30,
            )
        );

        if ( is_wp_error( $response ) ) {
            return array( 'error' => $response->get_error_message() );
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( $code >= 400 ) {
            return array( 'error' => 'HTTP ' . $code );
        }

        return array( 'success' => true );
    }

    // -------------------------------------------------------------------------
    // Public API methods
    // -------------------------------------------------------------------------

    /** Step 0 — Validate API key and return user info */
    public function get_user_me() {
        return $this->get( '/users/me?fields=id,email,first_name,last_name,api_token' );
    }

    /** Fetch general_settings singleton (token costs, limits) */
    public function get_general_settings() {
        return $this->get( '/items/general_settings?fields=token_per_page,token_per_main_json,pages_chunk_size,max_creation_request' );
    }

    /** Step 1 — Check if a PSEO record already exists for this site URL */
    public function find_pseo( $site_url ) {
        $encoded = rawurlencode( $site_url );
        return $this->get( '/items/pseo?fields=id,website_url&filter[website_url][_eq]=' . $encoded );
    }

    /** Step 0 — List all PSEO records belonging to the authenticated user */
    public function list_pseo( $user_id = '' ) {
        $url = '/items/pseo?fields=id,website_url,created_at&sort=-created_at&limit=50';
        if ( $user_id ) {
            $url .= '&filter[directus_user_id][_eq]=' . rawurlencode( $user_id );
        }
        return $this->get( $url );
    }

    /** Step 1 — Create a new PSEO record */
    public function create_pseo( $site_url, $master_prompt = '' ) {
        return $this->post( '/pseo-endpoints/pseo', array(
            'website_url'      => $site_url,
            'website_software' => 'wordpress',
            'master_prompt'    => $master_prompt,
        ) );
    }

    /** Step 2 — Save master_prompt, colors and internal_link_pool */
    public function update_pseo( $pseo_id, $data ) {
        return $this->patch( '/items/pseo/' . intval( $pseo_id ), $data );
    }

    /** Step 3 — Generate main_json via AI */
    public function generate_main_json( $pseo_id, $description, $language_code = 'en-US' ) {
        return $this->post( '/pseo-endpoints/generate/main-json', array(
            'pseo_id'       => intval( $pseo_id ),
            'language_code' => $language_code,
            'description'   => $description,
        ) );
    }

    /** Settings — Fetch available languages */
    public function get_languages() {
        return $this->get( '/items/languages?fields=code,name&sort=name' );
    }

    /** Dashboard — Trigger on-demand page generation */
    public function trigger_generation( $pseo_id, $post_count ) {
        return $this->post( '/pseo-endpoints/trigger/on-demand-generation', array(
            'pseo_id'    => intval( $pseo_id ),
            'post_count' => intval( $post_count ),
        ) );
    }

    /** Dashboard — Poll generation status */
    public function get_generation_status( $generation_id ) {
        return $this->get( '/pseo-endpoints/generations/' . intval( $generation_id ) );
    }

    /** Dashboard — List all generations for a PSEO */
    public function list_generations( $pseo_id ) {
        return $this->get( '/pseo-endpoints/generations?pseo_id=' . intval( $pseo_id ) );
    }

    /** Pages — Fetch generated posts list with pagination meta */
    public function get_pages( $pseo_id, $page = 1, $limit = 50, $language_code = '' ) {
        // Generated content lives in 'posts', not 'pages'.
        // 'posts' has no status field — WP-publish tracking is handled via seoauto_page_map WP option.
        $url = '/items/posts?fields=id,pseo_id,created_at,target_url,translations.title,translations.url,translations.content,translations.description,translations.keywords&meta=total_count,filter_count'
             . '&filter[pseo_id][_eq]=' . intval( $pseo_id )
             . '&sort=-created_at&limit=' . intval( $limit )
             . '&page=' . intval( $page );
        if ( $language_code ) {
            $url .= '&deep[translations][_filter][languages_id][code][_eq]=' . rawurlencode( $language_code );
        }
        return $this->get( $url );
    }

    /** Pages — Update / publish a page */
    public function update_page_status( $page_id, $status ) {
        return $this->patch( '/items/pages/' . intval( $page_id ), array( 'status' => $status ) );
    }

    /** Pages — Delete a generated post */
    public function delete_page( $page_id ) {
        return $this->delete( '/items/posts/' . intval( $page_id ) );
    }

    /** Gallery — Upload a file to Directus */
    public function upload_file( $file_path, $file_name, $mime_type ) {
        $boundary = wp_generate_password( 24, false );
        $headers  = array(
            'Authorization' => 'Bearer ' . $this->api_key,
            'Content-Type'  => 'multipart/form-data; boundary=' . $boundary,
        );

        $body  = "--{$boundary}\r\n";
        $body .= "Content-Disposition: form-data; name=\"file\"; filename=\"{$file_name}\"\r\n";
        $body .= "Content-Type: {$mime_type}\r\n\r\n";
        $body .= file_get_contents( $file_path ); // phpcs:ignore
        $body .= "\r\n--{$boundary}--\r\n";

        $response = wp_remote_post(
            $this->base . '/files',
            array(
                'headers' => $headers,
                'body'    => $body,
                'timeout' => 60,
            )
        );

        if ( is_wp_error( $response ) ) {
            return array( 'error' => $response->get_error_message() );
        }

        $code      = wp_remote_retrieve_response_code( $response );
        $resp_body = wp_remote_retrieve_body( $response );
        $data      = json_decode( $resp_body, true );

        if ( $code >= 400 ) {
            $msg = $this->extract_error( $data, $resp_body, $code );
            return array( 'error' => $msg );
        }

        return $data;
    }

    /** Gallery — Link banner images to PSEO */
    public function link_banner_images( $pseo_id, $file_uuids ) {
        return $this->patch( '/items/pseo/' . intval( $pseo_id ), array( 'banner_images' => $file_uuids ) );
    }

    /** Fetch a single PSEO record (banner_images with full file info nested) */
    public function fetch_pseo( $pseo_id ) {
        return $this->get( '/items/pseo/' . intval( $pseo_id ) . '?fields=id,website_url,master_prompt,main_json,internal_link_pool,banner_images.id,banner_images.directus_files_id.id,banner_images.directus_files_id.title,banner_images.directus_files_id.filename_disk' );
    }
}
