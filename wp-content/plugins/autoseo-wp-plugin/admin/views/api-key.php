<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>

<div class="seoauto-onboard-wrap">

    <!-- ===== API Key Entry Card ===== -->
    <div class="seoauto-onboard-card" id="seoauto-apikey-card">

        <!-- Hero -->
        <div class="seoauto-onboard-hero">
            <p class="seoauto-onboard-logo">SEO<span>Auto</span></p>
            <p class="seoauto-onboard-tagline">Programmatic SEO — thousands of optimised pages, on autopilot.</p>
            <div class="seoauto-onboard-chips">
                <span class="seoauto-onboard-chip">✨ AI-generated pages</span>
                <span class="seoauto-onboard-chip">🔗 WordPress native</span>
                <span class="seoauto-onboard-chip">📊 Auto keyword targeting</span>
                <span class="seoauto-onboard-chip">🌐 Multi-language</span>
            </div>
        </div>

        <!-- Body -->
        <div class="seoauto-onboard-body">

            <!-- Guarantee badge -->
            <div class="seoauto-onboard-guarantee">
                <div class="seoauto-onboard-guarantee-icon">⚡</div>
                <div>
                    <strong>2-minute setup, guaranteed.</strong>
                    <p>Sign up with Google at <a href="https://seoauto.ai" target="_blank">seoauto.ai</a>,
                    grab your free API key and paste it below. That’s it &mdash; your first pages will be generating before your coffee’s ready.</p>
                </div>
            </div>

            <!-- Input -->
            <label class="seoauto-onboard-label" for="seoauto-api-key-input">
                Your SEOAuto API Key
            </label>
            <div class="seoauto-onboard-input-row">
                <input type="password"
                       id="seoauto-api-key-input"
                       placeholder="Paste your API key here…"
                       autocomplete="off" />
                <button id="seoauto-save-api-key" class="button button-primary">
                    Connect &rarr;
                </button>
            </div>

            <div class="seoauto-onboard-getkey">
                Don’t have a key yet?
                <a href="https://seoauto.ai" target="_blank">
                    Get your free API key at seoauto.ai &rarr;
                </a>
                &nbsp;&middot;&nbsp; Sign in with Google, no credit card needed.
            </div>

            <div id="seoauto-api-key-notice"></div>

            <hr class="seoauto-onboard-divider">

            <!-- How it works mini -->
            <div class="seoauto-onboard-how">
                <div class="seoauto-onboard-how-step">
                    <div class="seoauto-onboard-how-num">1</div>
                    <strong>Paste API key</strong>
                    <p>One-time connection to your SEOAuto account.</p>
                </div>
                <div class="seoauto-onboard-how-step">
                    <div class="seoauto-onboard-how-num">2</div>
                    <strong>Quick setup wizard</strong>
                    <p>Define your page structure and keywords. Takes ~90 seconds.</p>
                </div>
                <div class="seoauto-onboard-how-step">
                    <div class="seoauto-onboard-how-num">3</div>
                    <strong>Generate &amp; publish</strong>
                    <p>Hit Generate and publish SEO pages directly to WordPress.</p>
                </div>
            </div>

            <p class="seoauto-onboard-security">
                🔒 Your API key is stored securely in your WordPress database and is never exposed publicly.
            </p>

        </div>
    </div>

    <!-- ===== Existing Setup Found Card ===== -->
    <div class="seoauto-onboard-card" id="seoauto-existing-pseo-card" style="display:none;">

        <div class="seoauto-onboard-hero" style="padding:28px 40px 24px;">
            <p class="seoauto-onboard-logo">SEO<span>Auto</span></p>
            <p class="seoauto-onboard-tagline" style="margin:0;">📂 Choose an existing setup or start fresh</p>
        </div>

        <div class="seoauto-onboard-body">
            <p style="margin:0 0 14px;font-size:13px;color:#555;"
               >We found SEOAuto setups linked to your account. Pick the one for this site, or start the setup wizard to create a new one.</p>

            <div id="seoauto-pseo-list"></div>

            <hr class="seoauto-onboard-divider">

            <div id="seoauto-existing-notice"></div>

            <div style="text-align:center;">
                <button id="seoauto-start-fresh-btn" class="button button-secondary">
                    🔄 None of these &mdash; run setup wizard
                </button>
            </div>
        </div>
    </div>

</div>

