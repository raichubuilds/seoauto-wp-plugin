<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>

<div id="seoauto-settings-notice" style="margin-top:16px;"></div>

<!-- Master Prompt -->
<div class="seoauto-card" style="margin-top:16px;">
    <h2 style="margin-top:0;">Master Prompt</h2>

    <div class="seoauto-settings-tip">
        <strong>💡 What is this?</strong>
        The AI reads this text before writing every page. It controls the <em>tone, visual style, and personality</em> of all generated content.
        <strong>Only edit this if you know what you're doing — if unsure, leave it as-is.</strong>

        <div style="margin-top:12px;">
            <strong>What to include:</strong>
            <ul>
                <li><strong>Design preferences</strong> — CSS framework, color palette, layout style</li>
                <li><strong>Page character</strong> — how sections should be structured (cards, lists, checklists…)</li>
                <li><strong>Brand tone</strong> — how the AI should "speak" (modern, friendly, professional…)</li>
            </ul>
        </div>

        <details style="margin-top:12px;">
            <summary style="cursor:pointer; font-weight:600; color:#2271b1;">Show example ▾</summary>
            <pre class="seoauto-settings-example">Design and framework preferences:
- Use Tailwind CSS utility classes
- Do not use inline style, custom &lt;style&gt;, or &lt;script&gt; tags

Color theme (fixed palette):
- Background: #FFFFFF
- Main text:  #333333
- Primary:    #111111
- Header:     #000000

Layout:
- Mobile-first responsive layout

Page character:
- Modern, clean landing-page feel
- Rounded cards with shadows
- Use sections, cards, checklists instead of long paragraphs
- Light icons, not excessive

Brand tone:
- Naturally include your brand name
- Avoid aggressive or artificial sales language</pre>
        </details>
    </div>

    <div id="seoauto-color-detection" style="margin-top:14px;"></div>
    <textarea id="seoauto-master-prompt-edit" rows="12" class="large-text" placeholder="Loading…" style="margin-top:0; font-family: monospace; font-size:13px;"></textarea>
    <div style="margin-top:10px; display:flex; gap:10px; align-items:center;">
        <button id="seoauto-save-master-prompt" class="button button-primary">Save Master Prompt</button>
        <span id="seoauto-save-prompt-spinner" class="spinner" style="float:none; visibility:hidden;"></span>
    </div>
</div>

<!-- Pages to Be Generated -->
<div class="seoauto-card" id="seoauto-pp-card" style="margin-top:20px;">
    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:6px;">
        <h2 style="margin:0;">Pages to Be Generated</h2>
        <button id="seoauto-pp-refresh" class="button" title="Reload list">&#8635; Refresh</button>
    </div>
    <p class="description" style="margin:0 0 16px;">Live preview of all pages SEOAuto will generate for your site.</p>

    <div id="seoauto-pp-loading" style="padding:10px 0;">
        <span class="spinner is-active" style="float:none;"></span>
    </div>

    <div id="seoauto-pp-content" style="display:none;">
        <div id="seoauto-pp-summary" class="seoauto-pp-summary"></div>
        <div id="seoauto-pp-grid" class="seoauto-pp-grid"></div>
        <div id="seoauto-pp-pagination" class="seoauto-pp-pagination"></div>
        <div class="seoauto-pp-footer">
            &#8505;&#65039; To add, remove or reorganise these pages &mdash; edit the <strong>Page Structure</strong> section below.
        </div>
    </div>

    <div id="seoauto-pp-empty" style="display:none;">
        <p style="color:#888; font-style:italic; margin:0;">No pages to preview yet. Make sure your <strong>Page Structure</strong> below has at least one URL template with token groups filled in.</p>
    </div>
</div>

<!-- Main JSON — visual editor -->
<div class="seoauto-card" style="margin-top:20px;">
    <h2 style="margin-top:0;">Page Structure</h2>

    <div class="seoauto-settings-tip">
        <strong>💡 What is this?</strong>
        This defines what pages SEOAuto generates. It has two parts:
        <ul>
            <li><strong>Token Groups</strong> — the variables (e.g. "services", "cities"). Each group is a list of words/phrases.</li>
            <li><strong>URL Templates</strong> — patterns that combine groups. e.g. <code>{service}-in-{city}</code> generates one page per service × city combination.</li>
        </ul>
        Total page count is automatically calculated from your token counts × templates. <strong>You usually don't need to edit this.</strong>
    </div>

    <div id="seoauto-mj-loading" style="margin-top:16px;"><em>Loading…</em></div>

    <div id="seoauto-mj-editor" style="display:none; margin-top:20px;">

        <!-- Language tabs (shown if > 1 language) -->
        <div id="seoauto-mj-lang-tabs" style="display:none; margin-bottom:20px;"></div>

        <!-- Token Groups -->
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
            <h3 style="margin:0;">Token Groups</h3>
            <button id="seoauto-add-token-group" class="button">+ Add Group</button>
        </div>
        <p class="description" style="margin-bottom:14px;">Each group is a list of values. SEOAuto picks one value per group per page to create unique URLs.</p>
        <div id="seoauto-token-groups"></div>

        <!-- URL Templates -->
        <div style="display:flex; align-items:center; justify-content:space-between; margin:24px 0 10px;">
            <h3 style="margin:0;">URL Templates</h3>
            <button id="seoauto-add-template" class="button">+ Add Template</button>
        </div>
        <p class="description" style="margin-bottom:14px;">Each template creates pages by combining groups. Type <code>{</code> in the URL pattern to pick a token group.</p>
        <div id="seoauto-templates"></div>

        <!-- Summary -->
        <div class="seoauto-mj-summary" style="margin-top:20px;">
            Estimated total pages: <strong id="seoauto-mj-total-calc">0</strong>
        </div>

        <!-- Save -->
        <div style="margin-top:16px; display:flex; gap:10px; align-items:center;">
            <button id="seoauto-save-main-json" class="button button-primary">Save Page Structure</button>
            <span id="seoauto-save-json-spinner" class="spinner" style="float:none;visibility:hidden;"></span>
        </div>
    </div>
</div>

<!-- Internal Links -->
<div class="seoauto-card" style="margin-top:20px;">
    <h2 style="margin-top:0;">Internal Links</h2>

    <div class="seoauto-settings-tip">
        <strong>🔗 Why this matters</strong>
        Internal links help generated pages connect with your existing content. This improves crawl paths and helps Google understand your topical relationships.
        Add URLs one by one and press Enter to quickly build your internal link list.
    </div>

    <p class="description" style="margin-top:10px;">
        Language source: <strong id="seoauto-internal-links-lang">Loading…</strong>
        &nbsp;•&nbsp;
        Total links: <strong id="seoauto-internal-links-count">0</strong>
    </p>

    <div style="display:flex;gap:8px;align-items:center;margin-bottom:10px;">
        <input type="url"
               id="seoauto-internal-link-input"
               class="regular-text"
               placeholder="https://example.com/important-page"
               style="max-width:520px;width:100%;">
        <button type="button" id="seoauto-add-internal-link" class="button button-secondary">Add</button>
    </div>

    <div id="seoauto-internal-links-list"
         class="seoauto-tags-wrap"
         style="min-height:44px;padding:8px;border:1px solid #dcdcde;border-radius:6px;background:#fff;"></div>

    <p id="seoauto-internal-links-required"
       class="description"
       style="margin-top:8px;color:#b32d2e;display:none;">
       Setup required: Please add at least one valid internal URL before saving.
    </p>

    <div style="margin-top:10px; display:flex; gap:10px; align-items:center;">
        <button id="seoauto-save-internal-links" class="button button-primary">Save Internal Links</button>
        <span id="seoauto-save-internal-links-spinner" class="spinner" style="float:none; visibility:hidden;"></span>
    </div>
</div>
