<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$scraper     = new SEOAuto_Scraper();
$description = $scraper->build_description();
?>
<div class="seoauto-wizard-header">
    <span class="seoauto-step done">1. Register &amp; Design</span>
    <span class="seoauto-step active">2. Structure</span>
    <span class="seoauto-step">3. Review</span>
</div>
<div class="seoauto-card">
    <h2>Step 2 — Generate Page Structure</h2>
    <p>Describe your business so SEOAuto can generate the right page templates and token categories.
       <strong>Minimum 150 characters.</strong></p>

    <div id="seoauto-step3-notice"></div>

    <div style="margin-bottom:16px;">
        <label for="seoauto-language-code"><strong>Language</strong></label><br>
        <select id="seoauto-language-code" style="margin-top:6px; min-width:220px;">
            <option value="">Loading languages…</option>
        </select>
        <p class="description" style="margin-top:4px;">The language SEOAuto will use to generate all pages.</p>
    </div>

    <label for="seoauto-description"><strong>Business Description</strong></label><br>
    <textarea id="seoauto-description"
              rows="8"
              style="width:100%;margin-top:8px;"
              placeholder="Describe your business: services, sector, target audience, unique value..."
    ><?php echo esc_textarea( $description ); ?></textarea>
    <p class="description" id="seoauto-desc-chars">
        Characters: <span id="seoauto-char-count"><?php echo strlen( $description ); ?></span>
        / minimum 150
    </p>

    <p class="seoauto-actions">
        <button id="seoauto-step3-btn" class="button button-primary button-large">
            Generate Page Structure
        </button>
        <button type="button" class="button button-secondary seoauto-wizard-cancel-btn" style="margin-left:8px;">
            Cancel &amp; Start Over
        </button>
        <span id="seoauto-step3-spinner" class="spinner seoauto-inline-spinner" style="display:none;float:none;"></span>
        <em id="seoauto-step3-hint" style="display:none;">This may take 20–40 seconds…</em>
    </p>

    <div id="seoauto-main-json-preview" style="display:none;">
        <h3>Generated Structure</h3>
        <div id="seoauto-main-json-content"></div>
        <p class="seoauto-actions">
            <button id="seoauto-step3-confirm" class="button button-primary button-large">
                Looks Good, Continue &rarr;
            </button>
            <button id="seoauto-step3-regenerate" class="button button-secondary button-large">
                Regenerate
            </button>
            <button type="button" class="button button-secondary seoauto-wizard-cancel-btn" style="margin-left:8px;">
                Cancel &amp; Start Over
            </button>
        </p>
    </div>
</div>
