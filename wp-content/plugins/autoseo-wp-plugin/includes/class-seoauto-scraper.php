<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SEOAuto_Scraper {

    /**
     * Hierarchical theme color detection.
     *
     * Priority (highest → lowest):
     *   1. wp_get_global_styles()  — block / FSE themes (WP 5.9+)
     *   2. Elementor kit settings  — elementor_kit_settings option
     *   3. Classic theme mods      — get_theme_mod()
     *   4. theme.json static file  — WP 5.8+
     *   5. style.css CSS variables — regex fallback
     *
     * Returns $colors array with keys bg_color, fg_color, header_color, text_color
     * PLUS a '_palette' key: array of [ label, color, source ] for UI rendering.
     */
    public function get_theme_colors() {
        $theme_dir = get_template_directory();
        // Start with null so first-match-wins logic works below.
        // Defaults are applied at the end for any field still null.
        $colors    = array(
            'bg_color'     => null,
            'fg_color'     => null,
            'header_color' => null,
            'text_color'   => null,
        );
        $palette = array(); // all detected swatches with source info

        // --- 1. wp_get_global_styles() — Block/FSE themes (WP 5.9+) ---------
        if ( function_exists( 'wp_get_global_styles' ) ) {
            $gs = wp_get_global_styles( array( 'color' ) );
            if ( ! empty( $gs['palette']['theme'] ) && is_array( $gs['palette']['theme'] ) ) {
                foreach ( $gs['palette']['theme'] as $entry ) {
                    $slug  = strtolower( $entry['slug'] ?? '' );
                    $color = $entry['color'] ?? '';
                    if ( ! $color || ! preg_match( '/^#[0-9a-fA-F]{3,8}$/', $color ) ) {
                        continue;
                    }
                    $palette[] = array(
                        'label'  => $entry['name'] ?? $slug,
                        'color'  => $color,
                        'source' => 'wp_global_styles',
                    );
                    $this->_map_color_by_slug( $slug, $color, $colors );
                }
            }
        }

        // --- 2. Elementor kit (system_colors) --------------------------------
        $elementor_kit = get_option( 'elementor_kit_settings' );
        if ( is_array( $elementor_kit ) && ! empty( $elementor_kit['system_colors'] ) ) {
            foreach ( $elementor_kit['system_colors'] as $entry ) {
                $slug  = strtolower( $entry['title'] ?? '' );
                $color = $entry['color'] ?? '';
                if ( ! $color || ! preg_match( '/^#[0-9a-fA-F]{3,8}$/', $color ) ) {
                    continue;
                }
                $palette[] = array(
                    'label'  => $entry['title'] ?? $slug,
                    'color'  => $color,
                    'source' => 'elementor',
                );
                $this->_map_color_by_slug( $slug, $color, $colors );
            }
        }

        // --- 3. Classic theme mods -------------------------------------------
        $bg_mod = get_theme_mod( 'background_color' );
        if ( $bg_mod ) {
            $bg_mod = '#' . ltrim( $bg_mod, '#' );
            $palette[] = array( 'label' => 'Background', 'color' => $bg_mod, 'source' => 'theme_mod' );
            $colors['bg_color'] = $bg_mod;
        }
        $header_tc = get_theme_mod( 'header_textcolor' );
        if ( $header_tc ) {
            $header_tc = '#' . ltrim( $header_tc, '#' );
            $palette[] = array( 'label' => 'Header Text', 'color' => $header_tc, 'source' => 'theme_mod' );
            $colors['header_color'] = $header_tc;
        }

        // --- 4. theme.json static file ---------------------------------------
        $theme_json_path = $theme_dir . '/theme.json';
        if ( file_exists( $theme_json_path ) ) {
            $json = json_decode( file_get_contents( $theme_json_path ), true ); // phpcs:ignore
            if ( isset( $json['settings']['color']['palette'] ) ) {
                foreach ( $json['settings']['color']['palette'] as $entry ) {
                    $slug  = strtolower( $entry['slug'] ?? '' );
                    $color = $entry['color'] ?? '';
                    // Only accept plain hex colors — skip color-mix(), var(), rgb(), etc.
                    if ( ! $color || ! preg_match( '/^#[0-9a-fA-F]{3,8}$/', $color ) ) {
                        continue;
                    }
                    $palette[] = array(
                        'label'  => $entry['name'] ?? $slug,
                        'color'  => $color,
                        'source' => 'theme.json',
                    );
                    $this->_map_color_by_slug( $slug, $color, $colors );
                }
            }
        }

        // --- 5. CSS custom-property regex (last resort) ----------------------
        if ( empty( $palette ) ) {
            $style_css_path = $theme_dir . '/style.css';
            if ( file_exists( $style_css_path ) ) {
                $css = file_get_contents( $style_css_path ); // phpcs:ignore
                preg_match_all( '/--wp--preset--color--([^:]+):\s*(#[0-9a-fA-F]{3,6})/', $css, $matches );
                if ( ! empty( $matches[1] ) ) {
                    foreach ( $matches[1] as $i => $slug ) {
                        $slug_clean = strtolower( trim( $slug ) );
                        $color      = $matches[2][ $i ];
                        $palette[]  = array(
                            'label'  => ucwords( str_replace( '-', ' ', $slug_clean ) ),
                            'color'  => $color,
                            'source' => 'style.css',
                        );
                        $this->_map_color_by_slug( $slug_clean, $color, $colors );
                    }
                }
            }
        }

        $colors['_palette']    = $palette;
        $colors['_framework'] = $this->detect_css_framework();
        // Apply defaults for any field that was never matched
        if ( $colors['bg_color']     === null ) $colors['bg_color']     = '#ffffff';
        if ( $colors['fg_color']     === null ) $colors['fg_color']     = '#1a1a1a';
        if ( $colors['header_color'] === null ) $colors['header_color'] = '#000000';
        if ( $colors['text_color']   === null ) $colors['text_color']   = '#333333';
        return $colors;
    }

    /**
     * Detect the CSS framework used by the active theme.
     *
     * Checks (in order):
     *   1. Common framework files in theme/child-theme directories
     *   2. keywords in functions.php wp_enqueue_style/script calls
     *
     * Returns: 'bootstrap' | 'tailwind' | 'bulma' | 'foundation' | 'none'
     */
    public function detect_css_framework() {
        $theme_dir = get_template_directory();
        $child_dir = get_stylesheet_directory();
        $dirs      = array_unique( array( $theme_dir, $child_dir ) );

        // filename fragments that signal a framework
        $file_patterns = array(
            'bootstrap'  => array( 'bootstrap.css', 'bootstrap.min.css' ),
            'tailwind'   => array( 'tailwind.css', 'tailwind.min.css', 'output.css' ),
            'bulma'      => array( 'bulma.css', 'bulma.min.css' ),
            'foundation' => array( 'foundation.css', 'foundation.min.css' ),
        );

        // sub-directories to search inside the theme
        $sub_dirs = array( '', 'css', 'assets/css', 'assets', 'dist', 'dist/css', 'public/css', 'vendor' );

        foreach ( $file_patterns as $fw => $basenames ) {
            foreach ( $dirs as $dir ) {
                foreach ( $sub_dirs as $sub ) {
                    $base = rtrim( $dir . ( $sub ? '/' . $sub : '' ), '/' );
                    foreach ( $basenames as $fname ) {
                        if ( file_exists( $base . '/' . $fname ) ) {
                            return $fw;
                        }
                    }
                }
            }
        }

        // Fallback: scan functions.php for enqueue keywords
        foreach ( $dirs as $dir ) {
            $fn_php = $dir . '/functions.php';
            if ( ! file_exists( $fn_php ) ) {
                continue;
            }
            $src = strtolower( file_get_contents( $fn_php ) ); // phpcs:ignore
            foreach ( array_keys( $file_patterns ) as $fw ) {
                if ( strpos( $src, $fw ) !== false ) {
                    return $fw;
                }
            }
        }

        return 'none';
    }

    /**
     * Map a color slug to the named $colors array (bg/fg/header/text).
     *
     * @param string $slug
     * @param string $color  Hex color value.
     * @param array  &$colors Reference to the named-colors array.
     */
    private function _map_color_by_slug( $slug, $color, &$colors ) {
        // First-match-wins: only set a field if it is still null.
        if ( ( strpos( $slug, 'background' ) !== false || $slug === 'base' )
            && $colors['bg_color'] === null ) {
            $colors['bg_color'] = $color;
        } elseif ( ( strpos( $slug, 'primary' ) !== false || strpos( $slug, 'contrast' ) !== false )
            && $colors['fg_color'] === null ) {
            // 'accent-*' slugs are intentionally excluded — they are highlight/spot colors,
            // not the primary foreground color.
            $colors['fg_color'] = $color;
        } elseif ( strpos( $slug, 'header' ) !== false
            && $colors['header_color'] === null ) {
            $colors['header_color'] = $color;
        } elseif ( ( strpos( $slug, 'text' ) !== false || strpos( $slug, 'foreground' ) !== false )
            && $colors['text_color'] === null ) {
            $colors['text_color'] = $color;
        }
    }

    /** Collect all published page/post URLs for the internal link pool */
    public function get_internal_links() {
        $links = array();

        $pages = get_pages( array( 'post_status' => 'publish' ) );
        foreach ( $pages as $p ) {
            $links[] = get_permalink( $p );
        }

        $posts = get_posts( array( 'numberposts' => 50, 'post_status' => 'publish' ) );
        foreach ( $posts as $post ) {
            $links[] = get_permalink( $post );
        }

        return array_values( array_unique( $links ) );
    }

    /** Build the master_prompt string by reading WordPress site data */
    public function build_master_prompt() {
        $colors    = $this->get_theme_colors();
        $framework = $colors['_framework'];
        $site_name = get_bloginfo( 'name' );
        $tagline   = get_bloginfo( 'description' );

        $prompt = "Design and framework preferences:\n";

        switch ( $framework ) {
            case 'bootstrap':
                $prompt .= "- CSS framework: Bootstrap 5\n";
                $prompt .= "- Use Bootstrap 5 utility classes, the grid (row / col-*), and components (cards, badges, alerts, buttons)\n";
                $prompt .= "- Do not use custom <style> or JavaScript <script> tags\n";
                break;
            case 'tailwind':
                $prompt .= "- CSS framework: Tailwind CSS\n";
                $prompt .= "- Use Tailwind CSS utility classes for all styling\n";
                $prompt .= "- Do not use inline style, custom <style>, or <script> tags\n";
                break;
            case 'bulma':
                $prompt .= "- CSS framework: Bulma\n";
                $prompt .= "- Use Bulma CSS classes and components (columns, cards, tags, buttons, section)\n";
                $prompt .= "- Do not use custom <style> or JavaScript <script> tags\n";
                break;
            case 'foundation':
                $prompt .= "- CSS framework: Foundation\n";
                $prompt .= "- Use Foundation CSS classes and grid (grid-x, cell, small-N)\n";
                $prompt .= "- Do not use custom <style> or JavaScript <script> tags\n";
                break;
            default: // none
                $prompt .= "- No CSS framework detected on this theme\n";
                $prompt .= "- Add the following two tags once, in order, inside <head>:\n";
                $prompt .= '  <script src="https://cdn.tailwindcss.com"></script>' . "\n";
                $prompt .= '  <script>tailwind.config = { corePlugins: { preflight: false } }</script>' . "\n";
                $prompt .= "  (preflight:false prevents Tailwind from resetting the site's existing CSS)\n";
                $prompt .= "- Then use Tailwind CSS utility classes for all styling\n";
                $prompt .= "- Do not add any other <style> or <script> tags\n";
                break;
        }

        $prompt .= "\nColor theme (fixed palette):\n";
        $prompt .= '- Background: ' . $colors['bg_color'] . "\n";
        $prompt .= '- Main text:  ' . $colors['text_color'] . "\n";
        $prompt .= '- Primary:    ' . $colors['fg_color'] . "\n\n";
        $prompt .= "Layout:\n";
        $prompt .= "- Mobile-first responsive layout\n\n";
        $prompt .= "Page character:\n";
        $prompt .= "- Modern, clean landing-page feel\n";
        $prompt .= "- Rounded cards with subtle shadows\n";
        $prompt .= "- Use sections, cards, checklists instead of long plain paragraphs\n";
        $prompt .= "- Light icons, not excessive\n\n";
        $prompt .= "Brand tone:\n";
        if ( $tagline ) {
            $prompt .= '- Site tagline: ' . $tagline . "\n";
        }
        $prompt .= "- Avoid aggressive or artificial sales language\n";

        return $prompt;
    }

    /** Build a description string for main_json generation */
    public function build_description() {
        $parts = array();

        $tagline = get_bloginfo( 'description' );
        if ( $tagline ) {
            $parts[] = $tagline;
        }

        // About page content
        $about = get_page_by_path( 'about' );
        if ( ! $about ) {
            $about = get_page_by_path( 'about-us' );
        }
        if ( $about ) {
            $clean = wp_strip_all_tags( $about->post_content );
            $parts[] = substr( $clean, 0, 500 );
        }

        // Service pages
        $service_pages = get_posts( array(
            'post_type'   => 'page',
            'post_status' => 'publish',
            'numberposts' => 10,
            'name__like'  => 'service',
        ) );
        foreach ( $service_pages as $sp ) {
            if ( strpos( $sp->post_name, 'service' ) !== false ) {
                $parts[] = $sp->post_title;
            }
        }

        $description = implode( ' | ', array_filter( $parts ) );
        if ( strlen( $description ) < 150 ) {
            $description .= ' — ' . get_bloginfo( 'name' );
        }

        return $description;
    }
}
