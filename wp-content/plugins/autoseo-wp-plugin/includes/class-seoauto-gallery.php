<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SEOAuto_Gallery {

    private $api;

    public function __construct() {
        $this->api = new SEOAuto_API();
    }

    /**
     * Upload a WP media attachment to Directus and link it to PSEO.
     * Returns Directus file UUID or error string.
     */
    public function upload_wp_attachment( $attachment_id, $pseo_id ) {
        $file      = get_attached_file( $attachment_id );
        $file_name = basename( $file );
        $mime_type = get_post_mime_type( $attachment_id );

        if ( ! $file || ! file_exists( $file ) ) {
            return array( 'error' => 'Attachment file not found locally.' );
        }

        $result = $this->api->upload_file( $file, $file_name, $mime_type );

        if ( isset( $result['error'] ) ) {
            return $result;
        }

        $uuid = isset( $result['data']['id'] ) ? $result['data']['id'] : '';

        if ( ! $uuid ) {
            return array( 'error' => 'Directus did not return a file UUID.' );
        }

        // Append to existing banner_images.
        // Directus M2M file relationships require objects: [{"directus_files_id": "uuid"}]
        $existing_pseo = $this->api->fetch_pseo( $pseo_id );
        $current_uuids = array();
        if ( isset( $existing_pseo['data']['banner_images'] ) && is_array( $existing_pseo['data']['banner_images'] ) ) {
            foreach ( $existing_pseo['data']['banner_images'] as $img ) {
                // junction record has directus_files_id; plain string fallback just in case
                if ( is_array( $img ) ) {
                    $fid = isset( $img['directus_files_id'] ) ? $img['directus_files_id'] : '';
                    if ( is_array( $fid ) ) {
                        $fid = isset( $fid['id'] ) ? $fid['id'] : '';
                    }
                } else {
                    $fid = $img;
                }
                if ( $fid ) {
                    $current_uuids[] = $fid;
                }
            }
        }

        if ( ! in_array( $uuid, $current_uuids, true ) ) {
            $current_uuids[] = $uuid;
        }

        // Build M2M payload: [{"directus_files_id": "uuid"}, ...]
        $m2m_payload = array_map( function ( $fid ) {
            return array( 'directus_files_id' => $fid );
        }, $current_uuids );

        $link_result = $this->api->link_banner_images( $pseo_id, $m2m_payload );

        if ( isset( $link_result['error'] ) ) {
            return array( 'error' => 'File uploaded (UUID: ' . $uuid . ') but linking to PSEO failed: ' . $link_result['error'] );
        }

        return array( 'success' => true, 'uuid' => $uuid );
    }
}
