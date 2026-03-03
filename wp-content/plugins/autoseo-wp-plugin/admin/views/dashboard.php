<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// $user, $pseo_id and $general_settings are available from SEOAuto_Admin::render_dashboard()
$user_name    = '';
$user_email   = '';
$user_credits = '—';
$token_per_page      = '—';
$token_per_main_json = '—';

if ( ! isset( $user['error'] ) && isset( $user['data'] ) ) {
    $u            = $user['data'];
    $user_name    = trim( ( $u['first_name'] ?? '' ) . ' ' . ( $u['last_name'] ?? '' ) );
    $user_email   = $u['email'] ?? '';
    $user_credits = $u['api_token'] ?? '—';
}

if ( isset( $general_settings ) && ! isset( $general_settings['error'] ) && isset( $general_settings['data'] ) ) {
    $gs                  = $general_settings['data'];
    $token_per_page      = isset( $gs['token_per_page'] )      ? (int) $gs['token_per_page']      : '—';
    $token_per_main_json = isset( $gs['token_per_main_json'] ) ? (int) $gs['token_per_main_json'] : '—';
}
?>

<!-- How it works banner -->
<div class="seoauto-info-banner">
    <div class="seoauto-info-step">
        <span class="seoauto-info-num">1</span>
        <div>
            <strong>Upload Banner Images</strong><br>
            <span>Go to the <a href="<?php echo esc_url( add_query_arg( array( 'page' => SEOAUTO_WP_PLUGIN_SLUG, 'tab' => 'gallery' ), admin_url( 'admin.php' ) ) ); ?>">Gallery tab</a> and upload images from your WordPress media library. These will be used as banner images on your generated pages.</span>
        </div>
    </div>
    <div class="seoauto-info-sep">›</div>
    <div class="seoauto-info-step">
        <span class="seoauto-info-num">2</span>
        <div>
            <strong>Generate Pages</strong><br>
            <span>Choose how many SEO pages to generate and click Generate. SEOAuto will create pages based on your site's master prompt and page structure.</span>
        </div>
    </div>
    <div class="seoauto-info-sep">›</div>
    <div class="seoauto-info-step">
        <span class="seoauto-info-num">3</span>
        <div>
            <strong>Publish to WordPress</strong><br>
            <span>Go to the <a href="<?php echo esc_url( add_query_arg( array( 'page' => SEOAUTO_WP_PLUGIN_SLUG, 'tab' => 'pages' ), admin_url( 'admin.php' ) ) ); ?>">Pages tab</a> to review your generated pages and publish them with one click.</span>
        </div>
    </div>
</div>

<div class="seoauto-dashboard-grid">

    <!-- Account Card -->
    <div class="seoauto-card">
        <h3>Your Account</h3>
        <?php if ( $user_name || $user_email ) : ?>
            <table class="seoauto-info-table">
                <tr><td>Name</td><td><strong><?php echo esc_html( $user_name ); ?></strong></td></tr>
                <tr><td>Email</td><td><?php echo esc_html( $user_email ); ?></td></tr>
                <tr>
                    <td>Token Balance</td>
                    <td><strong><?php echo esc_html( $user_credits ); ?></strong></td>
                </tr>
                <tr>
                    <td>Cost per Page</td>
                    <td><strong><?php echo esc_html( $token_per_page ); ?></strong> token<?php echo is_numeric( $token_per_page ) && (int) $token_per_page !== 1 ? 's' : ''; ?></td>
                </tr>
                <tr>
                    <td>Cost per Main JSON</td>
                    <td><strong><?php echo esc_html( $token_per_main_json ); ?></strong> token<?php echo is_numeric( $token_per_main_json ) && (int) $token_per_main_json !== 1 ? 's' : ''; ?></td>
                </tr>
                <tr><td>Site URL</td><td><?php echo esc_html( get_site_url() ); ?></td></tr>
                <tr><td>PSEO Record ID</td><td><?php echo esc_html( get_option( 'seoauto_pseo_id', '—' ) ); ?></td></tr>
            </table>
        <?php else : ?>
            <div class="notice notice-warning inline"><p>Could not fetch account info. Please check your API key.</p></div>
        <?php endif; ?>
        <p style="margin-top:16px;">
            <button id="seoauto-reset-btn" class="button button-link-delete">
                ⚙ Disconnect / Reset Plugin
            </button>
        </p>
    </div>

    <!-- Generate Card -->
    <div class="seoauto-card">
        <h3>Generate Pages</h3>
        <p class="description">
            SEOAuto will generate SEO-optimised pages based on your site's content structure and master prompt.
            Each page uses <strong><?php echo esc_html( $token_per_page ); ?> token<?php echo is_numeric( $token_per_page ) && (int) $token_per_page !== 1 ? 's' : ''; ?></strong> from your balance.
        </p>

        <div id="seoauto-gallery-warning" class="seoauto-warning-box" style="display:none;">
            ⚠ <strong>No banner images uploaded yet.</strong>
            Generated pages may not include visuals.
            <a href="<?php echo esc_url( add_query_arg( array( 'page' => SEOAUTO_WP_PLUGIN_SLUG, 'tab' => 'gallery' ), admin_url( 'admin.php' ) ) ); ?>">Upload images in the Gallery tab</a> first for better results.
        </div>

        <div id="seoauto-gen-notice"></div>

        <div class="seoauto-generate-row">
            <label for="seoauto-post-count"><strong>Pages to generate:</strong></label>
            <input type="number"
                   id="seoauto-post-count"
                   class="small-text"
                   value="50"
                   min="1"
                   max="500" />
            <button id="seoauto-generate-btn" class="button button-primary button-large">
                🚀 Generate Now
            </button>
            <span id="seoauto-gen-spinner" class="spinner seoauto-inline-spinner" style="display:none;float:none;"></span>
        </div>

        <div id="seoauto-gen-progress" style="display:none;margin-top:16px;">
            <div class="seoauto-progress-bar-wrap">
                <div class="seoauto-progress-bar" id="seoauto-progress-bar-inner" style="width:0%"></div>
            </div>
            <p id="seoauto-progress-text">Starting…</p>
        </div>

        <p class="description" style="margin-top:12px;">
            After generation, go to the <a href="<?php echo esc_url( add_query_arg( array( 'page' => SEOAUTO_WP_PLUGIN_SLUG, 'tab' => 'pages' ), admin_url( 'admin.php' ) ) ); ?>">Pages tab</a> to publish them to your WordPress site.
        </p>
    </div>

</div><!-- .seoauto-dashboard-grid -->
