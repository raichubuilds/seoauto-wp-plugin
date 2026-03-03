<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>

<div class="seoauto-card seoauto-gallery-upload-card">
    <div class="seoauto-gallery-upload-inner">
        <div class="seoauto-gallery-upload-text">
            <h3 style="margin-top:0;">📷 Upload Banner Images</h3>
            <p class="description">
                These images will be used as the header/banner of every auto-generated page.
                <strong>Upload as many images as possible</strong> — SEOAuto picks one per page so pages look unique.
                We recommend <strong>at least 10–20 different images</strong> for best results.
            </p>
            <p class="description">
                Supported: JPG, PNG, WebP &nbsp;·&nbsp; Recommended: <strong>1200 × 630 px or larger</strong>.
            </p>
        </div>
        <div class="seoauto-gallery-upload-action">
            <button id="seoauto-open-media" class="button button-primary button-hero">
                Open Media Library
            </button>
            <p class="seoauto-hint" style="margin-top:8px;text-align:center;">You can select multiple images at once</p>
        </div>
    </div>
    <div id="seoauto-gallery-notice" style="margin-top:10px;"></div>
</div>

<div class="seoauto-card" style="margin-top:16px;">
    <div class="seoauto-gallery-linked-header">
        <h3 style="margin:0;">Linked Banner Images <span id="seoauto-linked-count" class="seoauto-count-badge">0</span></h3>
        <span class="seoauto-hint">Uploaded and linked to this site's SEOAuto record. Used automatically during generation.</span>
    </div>

    <div id="seoauto-linked-images" style="margin-top:16px;">
        <p><em>Loading…</em></p>
    </div>

    <div class="seoauto-gallery-pagination" id="seoauto-gallery-pagination" style="display:none; margin-top:16px;">
        <button class="button" id="seoauto-gallery-prev">← Prev</button>
        <span id="seoauto-gallery-page-info" style="margin:0 10px; font-size:13px; color:#555;"></span>
        <button class="button" id="seoauto-gallery-next">Next →</button>
    </div>
</div>
