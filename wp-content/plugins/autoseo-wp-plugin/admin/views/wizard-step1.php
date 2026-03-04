<?php
if ( ! defined( 'ABSPATH' ) ) exit;
$scraper       = new SEOAuto_Scraper();
$master_prompt = $scraper->build_master_prompt();
$colors        = $scraper->get_theme_colors();
$palette       = isset( $colors['_palette'] ) ? $colors['_palette'] : array();
$framework     = isset( $colors['_framework'] ) ? $colors['_framework'] : 'none';

$source_labels = array(
    'wp_global_styles' => 'Global Styles',
    'elementor'        => 'Elementor',
    'theme_mod'        => 'Theme Mod',
    'theme.json'       => 'theme.json',
    'style.css'        => 'style.css',
);

$fw_labels = array(
    'bootstrap'  => array( 'label' => 'Bootstrap 5',  'color' => '#7952b3' ),
    'tailwind'   => array( 'label' => 'Tailwind CSS', 'color' => '#38bdf8' ),
    'bulma'      => array( 'label' => 'Bulma',        'color' => '#00d1b2' ),
    'foundation' => array( 'label' => 'Foundation',   'color' => '#1779ba' ),
    'none'       => array( 'label' => 'None detected', 'color' => '#888' ),
);
$fw_info = isset( $fw_labels[ $framework ] ) ? $fw_labels[ $framework ] : $fw_labels['none'];
?>
<div class="seoauto-wizard-header">
    <span class="seoauto-step active">1. Register &amp; Design</span>
    <span class="seoauto-step">2. Structure</span>
    <span class="seoauto-step">3. Review</span>
</div>
<div class="seoauto-card">
    <h2>Step 1 — Register Your Website &amp; Set Design</h2>
    <table class="form-table">
        <tr>
            <th>Website URL</th>
            <td><strong><?php echo esc_html( get_site_url() ); ?></strong></td>
        </tr>
    </table>
    <p style="margin-top:16px;">Review and edit your Master Prompt below. It controls the design and tone of all
    generated pages. SEOAuto has pre-filled this based on your active theme.</p>

    <div class="seoauto-color-detect-wrap" style="margin-bottom:14px;">
        <div class="seoauto-color-detect-header">
            <span class="seoauto-color-detect-icon">&#9888;</span>
            <span>
                <strong>Auto-detected theme colors</strong> &mdash;
                scraped automatically from your theme. They may not be 100% accurate &mdash;
                please review and adjust the color values in the prompt below if needed.
            </span>
        </div>
        <div class="seoauto-color-detect-meta">
            <span class="seoauto-fw-badge" style="background:<?php echo esc_attr( $fw_info['color'] ); ?>">
                &#128167; CSS Framework: <?php echo esc_html( $fw_info['label'] ); ?>
            </span>
        </div>
        <?php if ( ! empty( $palette ) ) : ?>
        <div class="seoauto-color-detect-swatches">
            <?php foreach ( $palette as $entry ) :
                $label     = esc_html( $entry['label'] );
                $hex       = esc_attr( $entry['color'] );
                $src_key   = $entry['source'] ?? '';
                $src_label = esc_html( isset( $source_labels[ $src_key ] ) ? $source_labels[ $src_key ] : $src_key );
            ?>
            <div class="seoauto-color-swatch">
                <div class="seoauto-color-swatch-dot" style="background:<?php echo $hex; ?>;" title="<?php echo $hex; ?>"></div>
                <div class="seoauto-color-swatch-info">
                    <span class="seoauto-color-swatch-label"><?php echo $label; ?></span>
                    <span class="seoauto-color-swatch-hex"><?php echo esc_html( $entry['color'] ); ?></span>
                    <span class="seoauto-color-swatch-src"><?php echo $src_label; ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else : ?>
        <p class="seoauto-color-detect-empty">No theme colors detected &mdash; using built-in defaults.</p>
        <?php endif; ?>
    </div>

    <div id="seoauto-step1-notice"></div>
    <textarea id="seoauto-master-prompt"
              rows="22"
              style="width:100%;font-family:monospace;font-size:13px;"
    ><?php echo esc_textarea( $master_prompt ); ?></textarea>
    <p class="seoauto-actions">
        <button id="seoauto-step1-btn" class="button button-primary button-large">
            Register &amp; Continue
        </button>
        <button type="button" class="button button-secondary seoauto-wizard-cancel-btn" style="margin-left:8px;">
            Cancel &amp; Start Over
        </button>
    </p>
</div>
