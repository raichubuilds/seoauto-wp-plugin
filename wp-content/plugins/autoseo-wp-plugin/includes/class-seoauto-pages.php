<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SEOAuto_Pages {

    private $api;

    public function __construct() {
        $this->api = new SEOAuto_API();
    }

    /**
     * Publish a Directus post to WordPress.
     * Returns the WP post ID or an error string on failure.
     *
     * posts_translations fields: title, content, url, description, keywords
     */
    public function publish_to_wp( $directus_post ) {
        $title       = '';
        $content     = '';
        $url         = '';
        $description = '';
        $keywords    = '';

        if ( ! empty( $directus_post['translations'] ) ) {
            $t           = $directus_post['translations'][0];
            $title       = isset( $t['title'] )       ? $t['title']       : '';
            $content     = isset( $t['content'] )     ? $t['content']     : '';
            $url         = isset( $t['url'] )         ? $t['url']         : '';
            $description = isset( $t['description'] ) ? $t['description'] : '';
            $keywords    = isset( $t['keywords'] )    ? $t['keywords']    : '';
        }

        // Fallback slug from target_url (full URL stored on parent post)
        if ( ! $url && ! empty( $directus_post['target_url'] ) ) {
            $url = $directus_post['target_url'];
        }

        $post_name = sanitize_title( basename( rtrim( str_replace( array( 'https://', 'http://' ), '', $url ), '/' ) ) );

        $post_id = wp_insert_post( array(
            'post_title'   => sanitize_text_field( $title ),
            'post_content' => wp_kses_post( $content ),
            'post_status'  => 'publish',
            'post_type'    => 'page',
            'post_name'    => $post_name ?: 'seoauto-page-' . $directus_post['id'],
        ) );

        if ( is_wp_error( $post_id ) ) {
            return $post_id->get_error_message();
        }

        // SEO meta — compatible with Yoast, RankMath, and plain meta
        if ( $title ) {
            update_post_meta( $post_id, '_yoast_wpseo_title',    $title );
            update_post_meta( $post_id, 'rank_math_title',       $title );
        }
        if ( $description ) {
            update_post_meta( $post_id, '_yoast_wpseo_metadesc', $description );
            update_post_meta( $post_id, 'rank_math_description', $description );
            update_post_meta( $post_id, '_seoauto_description',  $description );
        }
        if ( $keywords ) {
            update_post_meta( $post_id, '_seoauto_keywords', $keywords );
        }

        // Track the Directus post ID ↔ WP post ID mapping
        $map = json_decode( get_option( 'seoauto_page_map', '{}' ), true );
        if ( ! is_array( $map ) ) {
            $map = array();
        }
        $map[ $directus_post['id'] ] = $post_id;
        update_option( 'seoauto_page_map', wp_json_encode( $map ) );

        return $post_id;
    }

    /**
     * Delete a Directus page and its corresponding WP post if published.
     */
    public function delete_page( $directus_page_id ) {
        $this->api->delete_page( $directus_page_id );

        $map = json_decode( get_option( 'seoauto_page_map', '{}' ), true );
        if ( isset( $map[ $directus_page_id ] ) ) {
            wp_delete_post( $map[ $directus_page_id ], true );
            unset( $map[ $directus_page_id ] );
            update_option( 'seoauto_page_map', wp_json_encode( $map ) );
        }
    }
}
