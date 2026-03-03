# SeoAuto WordPress Plugin — Technical Specification

## Overview

A WordPress plugin that connects a WordPress site to the SeoAuto platform (backend: Directus at `panel.seoauto.ai`). The plugin enables programmatic SEO page generation: it reads the WordPress site's structure and design, sends it to the SeoAuto AI backend, generates hundreds of SEO-optimised pages, and publishes them back to WordPress.

**Key constraints:**

- Plugin is entirely in English.
- No reference to the SeoAuto website URL anywhere in the plugin UI.
- WordPress admin sidebar menu item: **"SEOAuto"** (no "Settings" suffix).
- After the API key is saved, the plugin runs an install wizard before showing the main dashboard.
- All API calls go to `https://panel.seoauto.ai`.

---

## Authentication Model

The user authenticates with a personal **API key** (Directus static token) obtained from the SeoAuto dashboard after registration.

All HTTP requests from the plugin include:

```
Authorization: Bearer {api_key}
Content-Type: application/json
```

The API key is stored in WordPress options: `seoauto_api_key`.
The PSEO record ID linked to this site is stored as: `seoauto_pseo_id`.

---

## Base URL

```
SEOAUTO_API_BASE = https://panel.seoauto.ai
```

This must be defined as a single PHP constant so it can be changed easily.

---

## API Endpoints Reference

### 1. Validate API Key / Get User Info

```
GET {base}/users/me?fields=id,email,first_name,last_name,api_token
Authorization: Bearer {api_key}
```

Response fields used:

- `data.id` — Directus user UUID
- `data.email` — display in plugin dashboard
- `data.first_name`, `data.last_name` — display name
- `data.api_token` — token (credit) balance to display

---

### 2. Create PSEO Record (Step 1 of wizard)

```
POST {base}/pseo-automation/pseo
Authorization: Bearer {api_key}
Body: {
  "website_url": "https://example.com",       // get_site_url() in WordPress
  "website_software": "wordpress",
  "master_prompt": ""                          // empty at creation; filled in step 2
}
```

Response: `{ success: true, data: { id, website_url, ... } }`

Save returned `data.id` as `seoauto_pseo_id`.

---

### 3. Fetch Existing PSEO for This Site

```
GET {base}/items/pseo?fields=*,*.*&filter[website_url][_eq]={site_url}&filter[directus_user_id][_eq]=$CURRENT_USER
Authorization: Bearer {api_key}
```

Used at plugin activation to check if a PSEO record already exists for this WordPress URL.

---

### 4. Update PSEO Record (save master_prompt, colors, internal_link_pool)

```
PATCH {base}/items/pseo/{pseo_id}
Authorization: Bearer {api_key}
Body: {
  "master_prompt": "...",
  "website_bg_color": "#ffffff",
  "website_fg_color": "#1a1a1a",
  "website_header_color": "#000000",
  "website_text_color": "#333333",
  "internal_link_pool": { "en-US": ["https://...", ...] }
}
```

---

### 5. Generate main_json via AI (Step 3 of wizard)

```
POST {base}/pseo-automation/generate/main-json
Authorization: Bearer {api_key}
Body: {
  "pseo_id": 42,
  "language_code": "en-US",
  "description": "150–1000 chars describing business, services, sector, audience..."
}
```

Response: `{ success: true, data: { main_json: {...}, total_pages: 1800 } }`

The plugin shows this result to the user in a structured editable view before saving.

---

### 6. Trigger Page Generation

```
POST {base}/pseo-automation/trigger/on-demand-generation
Authorization: Bearer {api_key}
Body: {
  "pseo_id": 42,
  "post_count": 50
}
```

Response: `{ success: true, generation_id: 123, status: "pending" }`

Returns immediately (202). Poll for status:

```
GET {base}/pseo-automation/generations/{generation_id}
Authorization: Bearer {api_key}
```

Response fields: `status` (pending | running | completed | failed), `requested_count`, `created_count`, `failed_count`

---

### 7. List Generations for a PSEO

```
GET {base}/pseo-automation/generations?pseo_id={pseo_id}
Authorization: Bearer {api_key}
```

---

### 8. List Generated Pages

```
GET {base}/items/pages?fields=*,*.*&filter[pseo_id][_eq]={pseo_id}&sort=-date_created&limit=50&page=1
Authorization: Bearer {api_key}
```

Page fields used by plugin:

- `id`, `translations[].title`, `translations[].url`, `translations[].content`, `og_image`, `status`, `date_created`

---

### 9. Update / Publish a Page

```
PATCH {base}/items/pages/{page_id}
Authorization: Bearer {api_key}
Body: { "status": "published" }   // or "draft"
```

---

### 10. Delete a Page

```
DELETE {base}/items/pages/{page_id}
Authorization: Bearer {api_key}
```

---

### 11. Upload Image to Directus (from WordPress Media)

```
POST {base}/files
Authorization: Bearer {api_key}
Content-Type: multipart/form-data
Body: file binary + folder metadata
```

Response: `{ data: { id: "uuid-..." } }` — use this UUID to link banner_images to PSEO.

---

### 12. Link Banner Images to PSEO

```
PATCH {base}/items/pseo/{pseo_id}
Authorization: Bearer {api_key}
Body: { "banner_images": ["file-uuid-1", "file-uuid-2"] }
```

---

## Plugin File Structure

```
seoauto-wp-plugin/
  seoauto.php                  // main plugin file, defines constant, registers menu
  includes/
    class-seoauto-api.php      // all HTTP calls, uses SEOAUTO_API_BASE constant
    class-seoauto-wizard.php   // install wizard step controller
    class-seoauto-scraper.php  // reads WP site colors, menus, pages for prompt
    class-seoauto-pages.php    // CRUD for generated pages, publish to WP
    class-seoauto-gallery.php  // WP media picker + Directus upload
  admin/
    views/
      api-key.php              // step 0: API key entry screen
      wizard-step1.php         // create pseo, confirm website URL
      wizard-step2.php         // master prompt editor (pre-filled from scraper)
      wizard-step3.php         // description input → generate main_json → review
      wizard-step4.php         // page structure / template overview
      dashboard.php            // main page: account info, token balance, generate
      pages-list.php           // list generated pages, publish/delete
      gallery.php              // WP media picker + upload to Directus
    css/
      seoauto-admin.css
    js/
      seoauto-admin.js
```

---

## Install Wizard Flow

### Step 0 — API Key Entry

- Single text input: "Enter your SeoAuto API Key"
- On submit: call `GET /users/me`, if 200 → save key, proceed to wizard Step 1
- On error: show "Invalid API key. Please check your SeoAuto account."

### Step 1 — Website Registration

- Plugin reads `get_site_url()` from WordPress.
- Check: `GET /items/pseo?filter[website_url][_eq]={site_url}&filter[directus_user_id][_eq]=$CURRENT_USER`
  - If record exists → skip creation, save pseo_id, go to Step 2.
  - If not → `POST /pseo-automation/pseo` with `website_url` and `website_software: "wordpress"` → save pseo_id.
- Show user: "Your website `{site_url}` has been registered."

### Step 2 — Master Prompt Editor

- `class-seoauto-scraper.php` reads from WordPress:
  - Active theme's `style.css` header (theme name, author)
  - CSS custom properties or hardcoded color values from theme (primary bg, text, accent)
  - Nav menus (all registered menus + their items) → used for internal link pool
  - Published pages list (ID, title, slug) → used for internal link pool
  - Site title (`get_bloginfo('name')`) and tagline (`get_bloginfo('description')`)
- Scraper constructs a `master_prompt` draft string (see template below).
- Plugin shows this text in a `<textarea>` (full-width, ~20 rows) with the label:
  "Review and edit your Master Prompt. It controls the design and tone of all generated pages."
- User can freely edit the text.
- "Save & Continue" → `PATCH /items/pseo/{pseo_id}` with `master_prompt`, `website_bg_color`, `website_fg_color`, `website_header_color`, `website_text_color`, `internal_link_pool`.

**Master prompt template (PHP string, values replaced programmatically):**

```
Design and framework preferences:
- Use Tailwind CSS utility classes
- Do not use inline style, custom <style>, or <script> tags

Color theme (fixed palette):
- Background: {bg_color}
- Main text: {text_color}
- Primary: {primary_color}
- Header: {header_color}

Layout:
- Mobile-first responsive layout

Page character:
- Modern, clean landing-page feel
- Rounded cards with shadows using primary and secondary colors
- Use sections, cards, checklists instead of long plain paragraphs
- Light icons, not excessive

Brand tone:
- Naturally include {site_name}
- Avoid aggressive or artificial sales language
```

### Step 3 — Generate main_json

- Show textarea: "Describe your business (services, sector, target audience, unique value). Minimum 150 characters."
- Plugin auto-fills this textarea by reading:
  - WordPress site tagline
  - Content of the "About" page if it exists (first 500 chars stripped of HTML)
  - Any pages with "service" or "services" in their slug (titles joined)
- User reviews and edits, then clicks "Generate Page Structure".
- `POST /pseo-automation/generate/main-json` → `{ pseo_id, language_code: "en-US", description }`
- Show spinner while waiting (synchronous call, may take 20–40s).
- On success: show a structured preview of `main_json`:
  - Languages detected
  - Token categories (service, solution, industry, etc.) with item counts
  - Total estimated pages count
- "Looks good, confirm" button → wizard continues.
- "Regenerate" button → re-call same endpoint.

### Step 4 — Page Structure Overview

- Display the template list from `main_json.languages[0].templates` as a simple table:
  | Template Key | Slug Pattern | Required Tokens |
  |---|---|---|
  | service_company | `{service}-company` | service |
- Each row has an enable/disable toggle (stored locally in WP options as JSON array of disabled template keys, passed via `master_prompt` or a separate PSEO field in future).
- "Finish Setup" → mark wizard complete (`seoauto_wizard_done = 1` in WP options) → redirect to main Dashboard.

---

## Main Dashboard

Located at: WordPress Admin → SEOAuto (top-level menu item, no submenu visible by default)

Tabs:

1. **Dashboard** — account info + generate panel
2. **Pages** — generated pages list
3. **Gallery** — media manager

### Dashboard Tab

- Account card: Email, name, token balance (from `/users/me`)
- PSEO info card: website URL, platform, total pages generated, today's count
- "Generate Pages" panel:
  - Number input: "How many pages to generate?" (min 1, max limited by token balance)
  - "Generate" button → `POST /pseo-automation/trigger/on-demand-generation`
  - After submit: show live status bar polling `GET /pseo-automation/generations/{id}` every 3s
  - Progress: "Generated: X / Y pages"

### Pages Tab

- Paginated table of pages from `GET /items/pages?filter[pseo_id][_eq]={pseo_id}`
- Columns: Title, URL, Status, Date Created, Actions
- Actions per row:
  - **Publish to WordPress** — creates a WordPress page/post with the page `content` HTML and `title`, sets permalink from `url` field, then updates Directus status to "published"
  - **View** — opens `{site_url}{url}` in new tab
  - **Delete** — calls `DELETE /items/pages/{id}` AND deletes the WP page if it was published
- Bulk actions: Publish Selected, Delete Selected
- Filter by status: All / Draft / Published

### Gallery Tab

- Left panel: WordPress Media Library grid picker (uses WP media modal)
- Right panel: "Linked Banner Images" — images already uploaded to Directus for this PSEO
- "Add to SeoAuto" button on each WP media item:
  - Fetches the image file binary from WordPress
  - `POST {base}/files` multipart upload → Directus file UUID
  - `PATCH /items/pseo/{pseo_id}` → append UUID to `banner_images`
  - Image appears in right panel
- Right panel "Remove" button → removes UUID from `banner_images` (PATCH)

---

## WordPress Integration Details

### Publish to WordPress Flow

When the user clicks "Publish to WordPress" on a generated page:

1. PHP: `wp_insert_post([ 'post_title' => $title, 'post_content' => $content, 'post_status' => 'publish', 'post_type' => 'page', 'post_name' => basename($url) ])`
2. If `og_image` UUID present: download from `{base}/assets/{og_image}` → `media_sideload_image()` → set as featured image.
3. Store mapping: `seoauto_page_map` WP option (JSON): `{ directus_page_id: wp_post_id }` for two-way sync.
4. `PATCH /items/pages/{directus_page_id}` → `{ "status": "published" }`

### Reading WordPress Site Colors

```php
// In class-seoauto-scraper.php
function get_theme_colors() {
  $theme = wp_get_theme();
  $theme_dir = get_template_directory();
  $style_css = file_get_contents($theme_dir . '/style.css');
  // parse --wp--preset--color CSS vars or fallback to hardcoded hex
  // also check theme.json if it exists
  preg_match_all('/--wp--preset--color--[^:]+:\s*(#[0-9a-fA-F]{3,6})/', $style_css, $matches);
  return $matches[1] ?? [];
}
```

### Reading Internal Link Pool

```php
function get_internal_links() {
  $links = [];
  $pages = get_pages(['post_status' => 'publish']);
  foreach ($pages as $p) {
    $links[] = get_permalink($p);
  }
  $posts = get_posts(['numberposts' => 50, 'post_status' => 'publish']);
  foreach ($posts as $post) {
    $links[] = get_permalink($post);
  }
  return array_values(array_unique($links));
}
```

---

## PSEO Table Fields Reference (Directus)

| Field                   | Type          | Description                        |
| ----------------------- | ------------- | ---------------------------------- |
| id                      | integer       | Auto-increment PK                  |
| directus_user_id        | string (UUID) | Owner user                         |
| website_url             | string        | Full URL of the WordPress site     |
| website_software        | string        | "wordpress"                        |
| master_prompt           | text          | Design + brand instructions for AI |
| main_json               | text (JSON)   | Token categories + slug templates  |
| internal_link_pool      | json          | `{ "en-US": ["url1", ...] }`       |
| banner_images           | alias         | M2M relation to Directus files     |
| website_bg_color        | string        | CSS color hex                      |
| website_fg_color        | string        | CSS color hex                      |
| website_header_color    | string        | CSS color hex                      |
| website_text_color      | string        | CSS color hex                      |
| daily_post_limit        | integer       | Max pages/day                      |
| post_counts_today       | integer       | Pages generated today              |
| post_counts_total       | integer       | Total pages generated              |
| last_post_date          | date          | Date of last generation            |
| content_type            | string        | "html"                             |
| auth_key                | string        | Internal auth key                  |
| auto_share              | boolean       | Auto-publish flag                  |
| created_at / updated_at | timestamp     | Timestamps                         |

---

## Security Notes

- API key stored in WordPress DB as `seoauto_api_key` option; never expose in frontend JS.
- All AJAX calls from the admin panel go through WordPress `admin-ajax.php` with nonce verification.
- No API key or panel URL is ever visible in page source or browser network tab on the public site.
- The plugin only activates in WP Admin context (`is_admin()`).

---

## WordPress Options Used

| Option Key                   | Value                                |
| ---------------------------- | ------------------------------------ |
| `seoauto_api_key`            | Bearer token string                  |
| `seoauto_pseo_id`            | integer — Directus pseo row ID       |
| `seoauto_wizard_done`        | "1" when setup complete              |
| `seoauto_page_map`           | JSON — `{directus_id: wp_post_id}`   |
| `seoauto_disabled_templates` | JSON array of disabled template keys |

# İzlenecek Akış

1. Plugin ve admin kuralları

- Plugin adı/slug: `seoauto-wp-plugin`.
- Eklenti arayüzü tamamen İngilizce olacak.
- WordPress admin sidebar’da üst seviye menü adı yalnızca **SEOAuto** olacak ("Settings" eki olmayacak).
- SeoAuto web site URL’si plugin UI içinde görünmeyecek.

2. API key doğrulama (Step 0)

- Kullanıcı API key girer.
- `GET /users/me` ile doğrulama yapılır.
- Başarılıysa `seoauto_api_key` kaydedilir ve wizard başlar.

3. Website/PSEO kaydı (Step 1)

- `get_site_url()` ile site URL alınır.
- Önce mevcut kayıt kontrolü yapılır (`GET /items/pseo` filtreli).
- Kayıt yoksa `POST /pseo-automation/pseo` ile yeni kayıt açılır (`website_software = wordpress`).
- Dönen `pseo_id` değeri `seoauto_pseo_id` olarak kaydedilir.

4. Master prompt hazırlama ve düzenleme (Step 2)

- Plugin, WordPress’ten tema renkleri, menüler, iç link havuzu, site adı/tagline gibi verileri okur.
- Bu verilerle otomatik bir `master_prompt` üretilir.
- Prompt editörde kullanıcıya gösterilir; kullanıcı isterse düzenler, istemezse direkt kaydeder.
- Kayıt: `PATCH /items/pseo/{pseo_id}` (`master_prompt` + renk alanları + `internal_link_pool`).

5. main_json üretimi ve onay (Step 3)

- Site özelliklerine göre WordPress’ten alınan içerikle açıklama/prompt taslağı doldurulur.
- `POST /pseo-automation/generate/main-json` çağrısı yapılır.
- Dönen yapı kullanıcıya anlaşılır bir önizleme ile sunulur (diller, token grupları, tahmini sayfa sayısı).
- Kullanıcı onaylarsa devam edilir, isterse regenerate yapılır.

6. Page structure düzenleme (Step 4)

- Template/slug yapısı kolay düzenlenebilir bir ekranla gösterilir.
- Şablon bazlı enable/disable desteği sağlanır.
- Kurulum tamamlandığında `seoauto_wizard_done = 1` olarak işaretlenir.

7. Dashboard + Generate + Gallery

- Dashboard’dan sayfa üretimi tetiklenir ve generation durumu izlenir.
- Pages sekmesinde listeleme, yayınlama/silme işlemleri yapılır.
- Gallery sekmesinde WordPress galeriden görsel seçilir, Directus’a yüklenir ve PSEO `banner_images` alanına bağlanır.
