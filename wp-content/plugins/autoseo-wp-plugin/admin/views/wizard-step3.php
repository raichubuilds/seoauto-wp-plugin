<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="seoauto-wizard-header">
    <span class="seoauto-step done">1. Register &amp; Design</span>
    <span class="seoauto-step done">2. Structure</span>
    <span class="seoauto-step active">3. Review</span>
</div>
<div class="seoauto-card">
    <h2>Step 3 — Page Structure Overview</h2>
    <p>These are the page templates that will be used to generate your SEO pages.
       Toggle any template off if you do not want pages in that category.</p>

    <div id="seoauto-step4-notice"></div>
    <div id="seoauto-templates-table-wrap">
        <p><em>Loading templates…</em></p>
    </div>

    <hr style="margin:20px 0;">

    <h3 style="margin:0 0 8px;">Website Internal Links</h3>
    <p style="margin:0 0 10px;">
        Add your important internal URLs one by one. SEOAuto uses these links to connect generated pages with your existing content.
        Better internal linking helps Google discover and understand your pages.
    </p>
    <p class="description" style="margin:0 0 10px;">
        Language source: <strong id="seoauto-wizard-internal-links-lang">Loading…</strong>
        &nbsp;•&nbsp;
        Total links: <strong id="seoauto-wizard-internal-links-count">0</strong>
    </p>

    <div style="display:flex;gap:8px;align-items:center;margin-bottom:10px;">
        <input type="url"
               id="seoauto-wizard-internal-link-input"
               class="regular-text"
               placeholder="https://example.com/your-page"
               style="max-width:520px;width:100%;">
        <button type="button" id="seoauto-wizard-add-internal-link" class="button button-secondary">Add</button>
    </div>

    <div id="seoauto-wizard-internal-links-list"
         class="seoauto-tags-wrap"
         style="min-height:44px;padding:8px;border:1px solid #dcdcde;border-radius:6px;background:#fff;"></div>

    <p id="seoauto-wizard-internal-links-required"
       class="description"
       style="margin-top:8px;color:#b32d2e;display:none;">
       Setup required: Add at least one valid internal URL before finishing setup.
    </p>

    <p class="seoauto-actions" style="margin-top:20px;">
        <button id="seoauto-finish-wizard" class="button button-primary button-hero">
            Finish Setup
        </button>
        <button type="button" class="button button-secondary seoauto-wizard-cancel-btn" style="margin-left:8px;">
            Cancel &amp; Start Over
        </button>
    </p>
</div>
