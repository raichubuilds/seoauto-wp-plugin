/* global seoauto, wp */
(function ($) {
  "use strict";

  var ajax = seoauto.ajax_url;
  var nonce = seoauto.nonce;
  var pseoId = seoauto.pseo_id || 0;
  var settingsInternalLinks = [];
  var wizardInternalLinks = [];

  // -------------------------------------------------------------------------
  // Helpers
  // -------------------------------------------------------------------------

  function notice(selector, msg, type) {
    var cls =
      type === "error" ? "seoauto-notice-error" : "seoauto-notice-success";
    $(selector).html('<p class="' + cls + '">' + msg + "</p>");
  }

  function postAjax(action, data, cb) {
    data = $.extend({ action: action, nonce: nonce }, data);
    $.post(ajax, data, function (res) {
      cb(res);
    }).fail(function () {
      cb({ success: false, data: { message: "Connection error." } });
    });
  }

  function escHtml(str) {
    return String(str)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }
  function parseInternalLinks(raw) {
    if (!raw) return [];
    var seen = {};
    var links = [];
    String(raw)
      .split(/[\n,]+/)
      .map(function (item) {
        return $.trim(item);
      })
      .forEach(function (item) {
        if (!item || !/^https?:\/\//i.test(item)) return;
        if (seen[item]) return;
        seen[item] = true;
        links.push(item);
      });
    return links;
  }

  function renderInternalLinksList(scope) {
    var isWizard = scope === "wizard";
    var links = isWizard ? wizardInternalLinks : settingsInternalLinks;
    var listSelector = isWizard
      ? "#seoauto-wizard-internal-links-list"
      : "#seoauto-internal-links-list";
    var countSelector = isWizard
      ? "#seoauto-wizard-internal-links-count"
      : "#seoauto-internal-links-count";
    var requiredSelector = isWizard
      ? "#seoauto-wizard-internal-links-required"
      : "#seoauto-internal-links-required";

    var html = "";
    if (!links.length) {
      html =
        '<span class="seoauto-hint" style="display:inline-block;padding:2px 0;">No links added yet.</span>';
    } else {
      links.forEach(function (url) {
        html +=
          '<span class="seoauto-tag" style="margin:0 6px 6px 0;display:inline-flex;align-items:center;gap:6px;">' +
          '<span style="max-width:320px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="' +
          esc(url) +
          '">' +
          esc(url) +
          "</span>" +
          '<button type="button" class="seoauto-internal-link-remove" data-scope="' +
          (isWizard ? "wizard" : "settings") +
          '" data-url="' +
          esc(url) +
          '" style="background:none;border:none;cursor:pointer;line-height:1;">×</button>' +
          "</span>";
      });
    }

    $(listSelector).html(html);
    $(countSelector).text(links.length);
    $(requiredSelector).toggle(!links.length);
  }

  function addInternalLinkFromInput(scope) {
    var isWizard = scope === "wizard";
    var inputSelector = isWizard
      ? "#seoauto-wizard-internal-link-input"
      : "#seoauto-internal-link-input";
    var noticeSelector = isWizard
      ? "#seoauto-step4-notice"
      : "#seoauto-settings-notice";
    var requiredSelector = isWizard
      ? "#seoauto-wizard-internal-links-required"
      : "#seoauto-internal-links-required";

    var value = $.trim($(inputSelector).val());
    if (!value) {
      return;
    }
    if (!/^https?:\/\//i.test(value)) {
      notice(
        noticeSelector,
        "Please enter a valid URL starting with http:// or https://",
        "error",
      );
      return;
    }

    var links = isWizard ? wizardInternalLinks : settingsInternalLinks;
    if (links.indexOf(value) !== -1) {
      $(inputSelector).val("");
      return;
    }

    links.push(value);
    $(inputSelector).val("");
    $(requiredSelector).hide();
    renderInternalLinksList(scope);
  }

  function linksToRaw(links) {
    return (links || []).join("\n");
  }

  /**
   * Render auto-detected theme colors above the master-prompt textarea.
   * @param {Object} colors  – PHP get_theme_colors() return value (includes _palette)
   */
  function renderColorDetection(colors) {
    var $wrap = $("#seoauto-color-detection");
    if (!$wrap.length) return;

    var palette = colors._palette || [];
    var framework = colors._framework || "none";
    var sourceMap = {
      wp_global_styles: "Global Styles",
      elementor: "Elementor",
      theme_mod: "Theme Mod",
      "theme.json": "theme.json",
      "style.css": "style.css",
    };
    var fwMap = {
      bootstrap: { label: "Bootstrap 5", color: "#7952b3" },
      tailwind: { label: "Tailwind CSS", color: "#38bdf8" },
      bulma: { label: "Bulma", color: "#00d1b2" },
      foundation: { label: "Foundation", color: "#1779ba" },
      none: {
        label: "None detected",
        color: "#888",
      },
    };
    var fw = fwMap[framework] || fwMap["none"];

    var html =
      '<div class="seoauto-color-detect-wrap">' +
      '<div class="seoauto-color-detect-header">' +
      '<span class="seoauto-color-detect-icon">&#9888;</span>' +
      "<span><strong>Auto-detected theme colors</strong> &mdash; " +
      "scraped automatically from your theme. They may not be 100% accurate &mdash; " +
      "please review and adjust the color values in the prompt below if needed.</span>" +
      "</div>" +
      '<div class="seoauto-color-detect-meta">' +
      '<span class="seoauto-fw-badge" style="background:' +
      escHtml(fw.color) +
      '">' +
      "&#128167; CSS Framework: " +
      escHtml(fw.label) +
      "</span>" +
      "</div>";

    if (palette.length) {
      html += '<div class="seoauto-color-detect-swatches">';
      $.each(palette, function (i, p) {
        var srcLabel = sourceMap[p.source] || p.source;
        // Determine if the swatch dot needs a dark border (light colors)
        html +=
          '<div class="seoauto-color-swatch">' +
          '<div class="seoauto-color-swatch-dot" style="background:' +
          escHtml(p.color) +
          ';" title="' +
          escHtml(p.color) +
          '"></div>' +
          '<div class="seoauto-color-swatch-info">' +
          '<span class="seoauto-color-swatch-label">' +
          escHtml(p.label) +
          "</span>" +
          '<span class="seoauto-color-swatch-hex">' +
          escHtml(p.color) +
          "</span>" +
          '<span class="seoauto-color-swatch-src">' +
          escHtml(srcLabel) +
          "</span>" +
          "</div>" +
          "</div>";
      });
      html += "</div>";
    } else {
      html +=
        '<p class="seoauto-color-detect-empty">No theme colors detected &mdash; using built-in defaults.</p>';
    }

    html += "</div>";
    $wrap.html(html);
  }

  // -------------------------------------------------------------------------
  // Step 0 — API Key
  // -------------------------------------------------------------------------

  $(document).on("click", "#seoauto-save-api-key", function () {
    var key = $.trim($("#seoauto-api-key-input").val());
    if (!key) {
      notice("#seoauto-api-key-notice", "Please enter your API key.", "error");
      return;
    }
    var $btn = $(this).prop("disabled", true).text("Connecting…");
    postAjax("seoauto_save_api_key", { api_key: key }, function (res) {
      if (res.success) {
        if (res.data.has_existing) {
          $("#seoauto-apikey-card").hide();
          var list = res.data.pseo_list || [];
          var html = "";
          list.forEach(function (p) {
            var date = (p.created_at || "").substr(0, 10);
            html +=
              '<div class="seoauto-pseo-row">' +
              '<div class="seoauto-pseo-row-info">' +
              "<strong>" +
              esc(p.website_url || "(no URL)") +
              "</strong>" +
              (date
                ? '<span class="seoauto-hint"> &mdash; created ' +
                  esc(date) +
                  "</span>"
                : "") +
              "</div>" +
              '<button class="button button-primary seoauto-use-pseo-btn"' +
              ' data-pseo-id="' +
              parseInt(p.id, 10) +
              '">' +
              "Use this &rarr;</button>" +
              "</div>";
          });
          $("#seoauto-pseo-list").html(
            html || "<p>No setups found for this account.</p>",
          );
          $("#seoauto-existing-pseo-card")
            .data("wizard-url", res.data.wizard_url)
            .show();
        } else {
          notice(
            "#seoauto-api-key-notice",
            "API key saved! Redirecting…",
            "success",
          );
          window.location.href = res.data.redirect;
        }
      } else {
        notice("#seoauto-api-key-notice", res.data.message, "error");
        $btn.prop("disabled", false).text("Connect");
      }
    });
  });

  // Existing pseo — use a specific pseo from the list
  $(document).on("click", ".seoauto-use-pseo-btn", function () {
    var pseoId = parseInt($(this).data("pseo-id"), 10);
    var $btn = $(this).prop("disabled", true).text("Loading…");
    postAjax("seoauto_confirm_existing", { pseo_id: pseoId }, function (res) {
      if (res.success) {
        notice(
          "#seoauto-existing-notice",
          "Redirecting to dashboard…",
          "success",
        );
        window.location.href = res.data.redirect;
      } else {
        notice("#seoauto-existing-notice", res.data.message, "error");
        $btn.prop("disabled", false).text("Use this \u2192");
      }
    });
  });

  // Existing pseo — run wizard fresh
  $(document).on("click", "#seoauto-start-fresh-btn", function () {
    var wizardUrl = $("#seoauto-existing-pseo-card").data("wizard-url");
    if (!wizardUrl) {
      return;
    }

    var separator = wizardUrl.indexOf("?") === -1 ? "?" : "&";
    window.location.href = wizardUrl + separator + "seoauto_force_new=1";
  });

  // -------------------------------------------------------------------------
  // Step 1 — Register website
  // -------------------------------------------------------------------------

  $(document).on("click", "#seoauto-step1-btn", function () {
    var $btn = $(this).prop("disabled", true).text("Registering…");
    var prompt = $("#seoauto-master-prompt").val();

    var params = new URLSearchParams(window.location.search);
    var forceNew = params.get("seoauto_force_new") === "1" ? 1 : 0;

    postAjax(
      "seoauto_wizard_step1",
      {
        master_prompt: prompt,
        force_new: forceNew,
      },
      function (res) {
        if (res.success) {
          pseoId = res.data.pseo_id;
          var msg = res.data.existing
            ? "Existing record found"
            : "Website registered!";
          notice("#seoauto-step1-notice", msg + " Redirecting…", "success");
          window.location.href = res.data.redirect;
        } else {
          notice("#seoauto-step1-notice", res.data.message, "error");
          $btn.prop("disabled", false).text("Register & Continue");
        }
      },
    );
  });

  // -------------------------------------------------------------------------
  // Step 3 — Generate main_json
  // -------------------------------------------------------------------------

  // Load language dropdown on Step 2
  if ($("#seoauto-language-code").length) {
    postAjax("seoauto_get_languages", {}, function (res) {
      var $sel = $("#seoauto-language-code");
      if (!res.success || !res.data.languages.length) {
        $sel.html('<option value="en-US">English (en-US)</option>');
        return;
      }
      var opts = "";
      res.data.languages.forEach(function (lang) {
        var code = lang.code || lang.language_code || lang.id || "";
        var name = lang.name || code;
        var sel = code === "en-US" ? " selected" : "";
        opts +=
          '<option value="' +
          code +
          '"' +
          sel +
          ">" +
          name +
          " (" +
          code +
          ")</option>";
      });
      $sel.html(opts);
    });
  }

  $(document).on("input", "#seoauto-description", function () {
    $("#seoauto-char-count").text($(this).val().length);
  });

  function doGenerateMainJson() {
    var desc = $("#seoauto-description").val();
    var lang = $("#seoauto-language-code").val() || "en-US";
    var $btn = $("#seoauto-step3-btn")
      .prop("disabled", true)
      .text("Generating…");
    $("#seoauto-step3-regenerate").prop("disabled", true);
    $("#seoauto-step3-spinner").show();
    $("#seoauto-step3-hint").show();
    $("#seoauto-main-json-preview").hide();

    postAjax(
      "seoauto_generate_main_json",
      { description: desc, language_code: lang },
      function (res) {
        $btn.prop("disabled", false).text("Generate Page Structure");
        $("#seoauto-step3-spinner, #seoauto-step3-hint").hide();
        $("#seoauto-step3-regenerate").prop("disabled", false);

        if (res.success) {
          renderMainJsonPreview(res.data);
          $("#seoauto-main-json-preview").show();
          notice("#seoauto-step3-notice", "", "success");
        } else {
          notice("#seoauto-step3-notice", res.data.message, "error");
        }
      },
    );
  }

  $(document).on("click", "#seoauto-step3-btn", doGenerateMainJson);
  $(document).on("click", "#seoauto-step3-regenerate", doGenerateMainJson);

  function renderMainJsonPreview(data) {
    var d = data.data || data;
    var mj = d.main_json || {};
    var total = d.total_pages || "—";

    // Support both array [{key,tokens,templates}] and object {"en-US":{templates}}
    var langEntries = [];
    if (Array.isArray(mj.languages)) {
      langEntries = mj.languages;
    } else if (mj.languages && typeof mj.languages === "object") {
      langEntries = Object.keys(mj.languages).map(function (code) {
        var l = mj.languages[code] || {};
        return {
          key: code,
          tokens: l.tokens || {},
          templates: l.templates || [],
        };
      });
    }

    var langKeys = langEntries.map(function (l) {
      return l.key;
    });
    var firstLang = langEntries[0] || {};
    var templates = firstLang.templates || [];
    var tokens = firstLang.tokens || {};

    var html = '<div class="seoauto-main-json-box">';

    // Summary row
    html +=
      '<div style="display:flex;gap:20px;flex-wrap:wrap;margin-bottom:16px;">';
    html +=
      '<div class="seoauto-info-card-small"><span class="seoauto-info-card-num">' +
      total +
      "</span><span>Total Pages</span></div>";
    html +=
      '<div class="seoauto-info-card-small"><span class="seoauto-info-card-num">' +
      templates.length +
      "</span><span>Templates</span></div>";
    html +=
      '<div class="seoauto-info-card-small"><span class="seoauto-info-card-num">' +
      (langKeys.length || 1) +
      "</span><span>Language" +
      (langKeys.length !== 1 ? "s" : "") +
      (langKeys.length ? ": " + esc(langKeys.join(", ")) : "") +
      "</span></div>";
    html += "</div>";

    // Explanation
    html +=
      '<p class="seoauto-hint" style="margin-bottom:12px;">Each template below defines a type of SEO page SEOAuto will generate. The <strong>URL Pattern</strong> shows how the page URL is built using your token values (e.g. <code>/service/city</code>). <strong>Required Filters</strong> are the token groups whose values will be combined &mdash; the more values, the more pages.</p>';

    if (templates.length) {
      html +=
        '<table class="wp-list-table widefat fixed striped seoauto-tpl-preview-table">';
      html +=
        '<thead><tr><th style="width:26%">Template</th><th style="width:34%">URL Pattern</th><th>Required Filters</th><th style="width:10%;text-align:right">Pages</th></tr></thead><tbody>';
      templates.forEach(function (t) {
        var slug = t.slug || t.slug_pattern || "";
        var requires = t.requires || t.required_tokens || [];
        if (typeof requires === "string") requires = [requires];
        requires = requires.map(function (r) {
          return typeof r === "object" ? r.key || r.name || "" : String(r);
        });

        // Per-template page count
        var pageCount = 1;
        requires.forEach(function (grp) {
          var vals = tokens[grp];
          var cnt = Array.isArray(vals)
            ? vals.length
            : vals && typeof vals === "object"
              ? Object.keys(vals).length
              : 0;
          if (cnt > 0) pageCount *= cnt;
        });

        var requiresHtml = requires.length
          ? requires
              .map(function (r) {
                return "<code>" + esc(r) + "</code>";
              })
              .join(" &times; ")
          : '<em style="color:#aaa">none</em>';

        html += "<tr>";
        html += "<td><strong>" + esc(t.key || "") + "</strong></td>";
        html += "<td><code>" + esc(slug || "(not set)") + "</code></td>";
        html += "<td>" + requiresHtml + "</td>";
        html +=
          '<td style="text-align:right;font-weight:600;">' +
          (requires.length ? pageCount : "—") +
          "</td>";
        html += "</tr>";
      });
      html += "</tbody></table>";
    } else {
      html += "<p><em>No templates generated yet.</em></p>";
    }

    html += "</div>";
    $("#seoauto-main-json-content").html(html);

    window._seoautoMainJson = d.main_json;
    window._seoautoTotalPages = total;
  }

  $(document).on("click", "#seoauto-step3-confirm", function () {
    var $btn = $(this).prop("disabled", true).text("Continuing…");
    var url = window.location.href
      .replace(/seoauto_step=\d+/, "")
      .replace(/[?&]$/, "");
    url += (url.indexOf("?") === -1 ? "?" : "&") + "seoauto_step=3";
    window.location.href = url;
  });

  // -------------------------------------------------------------------------
  // Step 4 — Templates table
  // -------------------------------------------------------------------------

  if ($("#seoauto-templates-table-wrap").length) {
    if (window._seoautoMainJson) {
      loadTemplatesTable();
    } else {
      postAjax("seoauto_get_settings", {}, function (res) {
        if (!res.success) {
          $("#seoauto-templates-table-wrap").html(
            "<p><em>Could not load page structure.</em></p>",
          );
          return;
        }
        var mainJson =
          res.data && res.data.main_json ? res.data.main_json : null;
        if (typeof mainJson === "string") {
          try {
            mainJson = JSON.parse(mainJson);
          } catch (e) {
            mainJson = null;
          }
        }
        window._seoautoMainJson = mainJson;
        loadTemplatesTable();
      });
    }
  }

  function loadTemplatesTable() {
    var mj = window._seoautoMainJson;
    if (!mj) {
      $("#seoauto-templates-table-wrap").html(
        "<p><em>Template data not available. Please go back to Step 3.</em></p>",
      );
      return;
    }

    // Support both array and object formats
    var langEntries = [];
    if (Array.isArray(mj.languages)) {
      langEntries = mj.languages;
    } else if (mj.languages && typeof mj.languages === "object") {
      langEntries = Object.keys(mj.languages).map(function (code) {
        var l = mj.languages[code] || {};
        return {
          key: code,
          tokens: l.tokens || {},
          templates: l.templates || [],
        };
      });
    }

    var firstLang = langEntries[0] || {};
    var templates = firstLang.templates || [];
    var tokens = firstLang.tokens || {};

    if (!templates.length) {
      $("#seoauto-templates-table-wrap").html(
        "<p><em>No templates found.</em></p>",
      );
      return;
    }

    var html =
      '<p class="seoauto-hint" style="margin-bottom:12px;">Enable or disable the page templates you want SEOAuto to generate. Each template produces one page per combination of its required filters. Disabled templates will be skipped during generation.</p>';
    html += '<table class="wp-list-table widefat fixed striped">';
    html +=
      '<thead><tr><th style="width:24%">Template</th><th style="width:32%">URL Pattern</th><th>Required Filters</th><th style="width:8%;text-align:right">Pages</th><th style="width:8%;text-align:center">Enable</th></tr></thead><tbody>';

    templates.forEach(function (t) {
      var slug = t.slug || t.slug_pattern || "";
      var requires = t.requires || t.required_tokens || [];
      if (typeof requires === "string") requires = [requires];
      requires = requires.map(function (r) {
        return typeof r === "object" ? r.key || r.name || "" : String(r);
      });

      var pageCount = 1;
      requires.forEach(function (grp) {
        var vals = tokens[grp];
        var cnt = Array.isArray(vals)
          ? vals.length
          : vals && typeof vals === "object"
            ? Object.keys(vals).length
            : 0;
        if (cnt > 0) pageCount *= cnt;
      });

      var requiresHtml = requires.length
        ? requires
            .map(function (r) {
              return "<code>" + esc(r) + "</code>";
            })
            .join(" &times; ")
        : '<em style="color:#aaa">none</em>';

      html += "<tr>";
      html += "<td><strong>" + esc(t.key || "") + "</strong></td>";
      html += "<td><code>" + esc(slug || "(not set)") + "</code></td>";
      html += "<td>" + requiresHtml + "</td>";
      html +=
        '<td style="text-align:right;font-weight:600;">' +
        (requires.length ? pageCount : "—") +
        "</td>";
      html +=
        '<td style="text-align:center"><label class="seoauto-toggle"><input type="checkbox" checked data-key="' +
        esc(t.key || "") +
        '" /><span></span></label></td>';
      html += "</tr>";
    });

    html += "</tbody></table>";
    $("#seoauto-templates-table-wrap").html(html);
  }

  if ($("#seoauto-wizard-internal-links-list").length) {
    postAjax("seoauto_get_settings", {}, function (res) {
      if (!res.success) {
        notice("#seoauto-step4-notice", res.data.message, "error");
        return;
      }
      wizardInternalLinks = parseInternalLinks(res.data.internal_links || "");
      $("#seoauto-wizard-internal-links-lang").text(
        res.data.internal_links_lang || "en-US",
      );
      renderInternalLinksList("wizard");
    });
  }

  $(document).on("click", "#seoauto-wizard-add-internal-link", function () {
    addInternalLinkFromInput("wizard");
  });

  $(document).on(
    "keydown",
    "#seoauto-wizard-internal-link-input",
    function (e) {
      if (e.key !== "Enter") return;
      e.preventDefault();
      addInternalLinkFromInput("wizard");
    },
  );

  $(document).on("click", "#seoauto-finish-wizard", function () {
    var $btn = $(this).prop("disabled", true).text("Finishing…");

    if (!wizardInternalLinks.length) {
      $("#seoauto-wizard-internal-links-required").show();
      notice(
        "#seoauto-step4-notice",
        "Setup required: add at least one valid internal URL before finishing setup.",
        "error",
      );
      $btn.prop("disabled", false).text("Finish Setup");
      return;
    }

    postAjax(
      "seoauto_save_settings",
      { field: "internal_links", value: linksToRaw(wizardInternalLinks) },
      function (saveRes) {
        if (!saveRes.success) {
          notice("#seoauto-step4-notice", saveRes.data.message, "error");
          $btn.prop("disabled", false).text("Finish Setup");
          return;
        }

        postAjax("seoauto_finish_wizard", {}, function (res) {
          if (res.success) {
            window.location.href = res.data.redirect;
          } else {
            notice("#seoauto-step4-notice", res.data.message, "error");
            $btn.prop("disabled", false).text("Finish Setup");
          }
        });
      },
    );
  });

  // -------------------------------------------------------------------------
  // Dashboard — Gallery warning check + auto-resume active generation
  // -------------------------------------------------------------------------

  if ($("#seoauto-generate-btn").length) {
    // Gallery warning
    postAjax("seoauto_get_banner_images", {}, function (res) {
      var count =
        res.success && res.data && res.data.count ? res.data.count : 0;
      if (count === 0) {
        $("#seoauto-gallery-warning").show();
      }
    });

    // Auto-resume: check if there's already an active generation for this PSEO
    postAjax("seoauto_check_active_generation", {}, function (res) {
      if (!res.success || !res.data.active) return;
      var d = res.data;
      var $btn = $("#seoauto-generate-btn")
        .prop("disabled", true)
        .text("Generating\u2026");
      notice(
        "#seoauto-gen-notice",
        "A generation is already in progress \u2014 resuming progress tracking\u2026",
        "success",
      );
      // Show progress bar with any already-known counts
      $("#seoauto-gen-progress").show();
      var total = d.post_count || 0;
      var created = d.created_count || 0;
      var pct = total ? Math.round((created / total) * 100) : 0;
      $("#seoauto-progress-bar-inner").css("width", pct + "%");
      $("#seoauto-progress-text").text(
        total
          ? "Generated: " + created + " / " + total + " \u2014 " + d.status
          : "Status: " + d.status,
      );
      pollGeneration(d.generation_id, total, $btn);
    });
  }

  // Dashboard — Generate pages
  $(document).on("click", "#seoauto-generate-btn", function () {
    var count = parseInt($("#seoauto-post-count").val(), 10) || 10;
    var $btn = $(this).prop("disabled", true).text("Generating…");
    notice("#seoauto-gen-notice", "", "success");
    $("#seoauto-gen-spinner").show();
    $("#seoauto-gen-progress").hide();

    postAjax(
      "seoauto_trigger_generation",
      { post_count: count },
      function (res) {
        $("#seoauto-gen-spinner").hide();
        if (res.success) {
          var genId =
            res.data.generation_id ||
            (res.data.data && res.data.data.generation_id);
          if (genId) {
            pollGeneration(genId, count, $btn);
          } else {
            notice("#seoauto-gen-notice", "Generation started!", "success");
            $btn.prop("disabled", false).text("Generate");
          }
        } else {
          notice("#seoauto-gen-notice", res.data.message, "error");
          $btn.prop("disabled", false).text("Generate");
        }
      },
    );
  });

  function pollGeneration(genId, total, $btn) {
    $("#seoauto-gen-progress").show();
    var timer = setInterval(function () {
      postAjax(
        "seoauto_poll_generation",
        { generation_id: genId },
        function (res) {
          if (!res.success) {
            clearInterval(timer);
            return;
          }
          var d = res.data.data || res.data;
          var status = d.status || "";
          var created = d.created_count || 0;
          var pct = total ? Math.round((created / total) * 100) : 0;

          $("#seoauto-progress-bar-inner").css("width", pct + "%");
          $("#seoauto-progress-text").text(
            "Generated: " + created + " / " + total + " — " + status,
          );

          if (status === "completed" || status === "failed") {
            clearInterval(timer);
            $btn.prop("disabled", false).text("Generate");
            notice(
              "#seoauto-gen-notice",
              status === "completed"
                ? "Generation complete!"
                : "Generation failed.",
              status === "completed" ? "success" : "error",
            );
          }
        },
      );
    }, 3000);
  }

  // -------------------------------------------------------------------------
  // Pages tab
  // -------------------------------------------------------------------------

  var currentPage = 1;
  var currentStatus = "";
  var totalPages = 1;
  var totalItems = 0;
  var _lastPagesData = [];

  if ($("#seoauto-pages-tbody").length) {
    loadPages();
  }

  function loadPages() {
    $("#seoauto-pages-tbody").html(
      '<tr><td colspan="6"><span class="spinner is-active" style="float:none"></span></td></tr>',
    );
    postAjax("seoauto_get_pages", { page: currentPage }, function (res) {
      if (!res.success) {
        $("#seoauto-pages-tbody").html(
          '<tr><td colspan="6">Error loading pages.</td></tr>',
        );
        return;
      }
      var meta = res.data.meta || {};
      totalItems = meta.filter_count || meta.total_count || 0;
      totalPages = Math.ceil(totalItems / 50) || 1;
      $("#seoauto-pages-total").text(totalItems);
      _lastPagesData = res.data.data || [];
      renderPagesTable(_lastPagesData);
      renderPagination();
    });
  }

  function renderPagination() {
    $("#seoauto-page-info").text(
      "Page " +
        currentPage +
        " of " +
        totalPages +
        " (" +
        totalItems +
        " total)",
    );
    $("#seoauto-page-prev").prop("disabled", currentPage <= 1);
    $("#seoauto-page-next").prop("disabled", currentPage >= totalPages);

    var nums = "";
    var start = Math.max(1, currentPage - 2);
    var end = Math.min(totalPages, currentPage + 2);
    for (var i = start; i <= end; i++) {
      nums +=
        '<button class="button seoauto-page-num' +
        (i === currentPage ? " active" : "") +
        '" data-p="' +
        i +
        '">' +
        i +
        "</button> ";
    }
    $("#seoauto-page-numbers").html(nums);
  }

  function renderPagesTable(pages) {
    if (!pages.length) {
      $("#seoauto-pages-tbody").html(
        '<tr><td colspan="6"><em>No pages found.</em></td></tr>',
      );
      return;
    }

    // Client-side status filter
    var filtered = pages.filter(function (p) {
      if (!currentStatus) return true;
      if (currentStatus === "published") return !!p.wp_post_id;
      if (currentStatus === "draft") return !p.wp_post_id;
      return true;
    });

    if (!filtered.length) {
      $("#seoauto-pages-tbody").html(
        '<tr><td colspan="6"><em>No pages match this filter.</em></td></tr>',
      );
      return;
    }

    var html = "";
    filtered.forEach(function (p) {
      // posts_translations fields: title, url, description, keywords
      var t = p.translations && p.translations[0] ? p.translations[0] : {};
      var title = t.title || "(untitled)";
      var url = t.url || p.target_url || "";
      var date = (p.created_at || "").substr(0, 10);
      var wpPublished = !!p.wp_post_id;
      var wpUrl = p.wp_url || "";

      html +=
        '<tr data-id="' +
        p.id +
        '" data-page-data="' +
        encodeURIComponent(JSON.stringify(p)) +
        '">';
      html += '<td><input type="checkbox" class="seoauto-row-cb" /></td>';
      html += "<td>" + esc(title) + "</td>";
      html +=
        '<td><span class="seoauto-hint" style="font-family:monospace;font-style:normal;">' +
        esc(url) +
        "</span></td>";
      html += "<td>";
      if (wpPublished) {
        html +=
          '<span class="seoauto-status-badge published">Published to WP</span>';
        if (wpUrl) {
          html +=
            ' <a href="' +
            wpUrl +
            '" target="_blank" style="font-size:11px;">View ↗</a>';
        }
      } else {
        html += '<span class="seoauto-status-badge draft">Not Published</span>';
      }
      html += "</td>";
      html += "<td>" + esc(date) + "</td>";
      html += "<td>";
      if (!wpPublished) {
        html +=
          '<button class="button seoauto-publish-btn" style="margin-right:4px;">Publish to WP</button>';
      } else {
        html +=
          '<button class="button disabled seoauto-publish-btn" disabled style="margin-right:4px;">Published ✓</button>';
        html +=
          '<button class="button seoauto-unpublish-btn" style="margin-right:4px;">Unpublish</button>';
      }
      html +=
        '<button class="button button-link-delete seoauto-delete-btn">Delete</button>';
      html += "</td></tr>";
    });
    $("#seoauto-pages-tbody").html(html);
  }

  // Publish single
  $(document).on("click", ".seoauto-publish-btn", function () {
    var $row = $(this).closest("tr");
    var raw = decodeURIComponent($row.data("page-data"));
    var $btn = $(this).prop("disabled", true).text("Publishing…");
    var $status = $row.find(".seoauto-status-badge");

    postAjax("seoauto_publish_page", { page_data: raw }, function (res) {
      if (res.success) {
        var wpUrl = res.data.wp_url || "";
        $btn.text("Published ✓").addClass("disabled");
        $status
          .text("Published to WP")
          .removeClass("draft")
          .addClass("published");
        if (wpUrl) {
          $status.after(
            ' <a href="' +
              wpUrl +
              '" target="_blank" style="font-size:11px;">View ↗</a>',
          );
        }
      } else {
        notice("#seoauto-pages-notice", res.data.message, "error");
        $btn.prop("disabled", false).text("Publish to WP");
      }
    });
  });

  // Unpublish single
  $(document).on("click", ".seoauto-unpublish-btn", function () {
    if (
      !confirm("Set this page to draft? It will be unpublished from WordPress.")
    )
      return;
    var $row = $(this).closest("tr");
    var data = JSON.parse(decodeURIComponent($row.data("page-data")));
    var $btn = $(this).prop("disabled", true).text("Unpublishing…");
    postAjax(
      "seoauto_unpublish_page",
      { page_id: data.id, wp_post_id: data.wp_post_id || 0 },
      function (res) {
        if (res.success) {
          // Update stored data on row
          data.wp_post_id = null;
          data.wp_url = null;
          $row.attr("data-page-data", encodeURIComponent(JSON.stringify(data)));
          // Update status badge
          $row
            .find(".seoauto-status-badge")
            .removeClass("published")
            .addClass("draft")
            .text("Not Published");
          // Remove view link
          $row.find("a[target='_blank']").remove();
          // Replace action buttons
          var $td = $btn.closest("td");
          $td.find(".seoauto-publish-btn").remove();
          $td
            .find(".seoauto-unpublish-btn")
            .replaceWith(
              '<button class="button seoauto-publish-btn" style="margin-right:4px;">Publish to WP</button>',
            );
        } else {
          notice("#seoauto-pages-notice", res.data.message, "error");
          $btn.prop("disabled", false).text("Unpublish");
        }
      },
    );
  });

  // Delete single
  $(document).on("click", ".seoauto-delete-btn", function () {
    if (!confirm("Delete this page?")) return;
    var $row = $(this).closest("tr");
    var pageId = $row.data("id");
    postAjax("seoauto_delete_page", { page_id: pageId }, function (res) {
      if (res.success) {
        $row.remove();
      } else {
        notice("#seoauto-pages-notice", res.data.message, "error");
      }
    });
  });

  // Select all
  $(document).on("change", "#seoauto-select-all", function () {
    $(".seoauto-row-cb").prop("checked", this.checked);
  });

  // Bulk publish
  $(document).on("click", "#seoauto-bulk-publish", function () {
    $(".seoauto-row-cb:checked").each(function () {
      $(this).closest("tr").find(".seoauto-publish-btn").trigger("click");
    });
  });

  // Bulk delete
  $(document).on("click", "#seoauto-bulk-delete", function () {
    if (!confirm("Delete all selected pages?")) return;
    $(".seoauto-row-cb:checked").each(function () {
      $(this).closest("tr").find(".seoauto-delete-btn").trigger("click");
    });
  });

  // Prev / Next / page number buttons
  $(document).on("click", "#seoauto-page-prev", function () {
    if (currentPage > 1) {
      currentPage--;
      loadPages();
    }
  });

  $(document).on("click", "#seoauto-page-next", function () {
    if (currentPage < totalPages) {
      currentPage++;
      loadPages();
    }
  });

  $(document).on("click", ".seoauto-page-num", function () {
    currentPage = parseInt($(this).data("p"), 10);
    loadPages();
  });

  // Status filter — client-side (posts has no status in Directus)
  $(document).on("click", ".seoauto-status-filter", function () {
    $(".seoauto-status-filter").removeClass("active");
    $(this).addClass("active");
    currentStatus = $(this).data("status") || "";
    renderPagesTable(_lastPagesData);
  });

  // -------------------------------------------------------------------------
  // Gallery tab
  // -------------------------------------------------------------------------

  var galleryImages = [];
  var galleryPage = 1;
  var galleryPerPage = 12;

  if ($("#seoauto-open-media").length) {
    loadLinkedImages();
  }

  function loadLinkedImages() {
    $("#seoauto-linked-images").html("<p><em>Loading linked images…</em></p>");
    postAjax("seoauto_get_banner_images", {}, function (res) {
      if (!res.success) {
        $("#seoauto-linked-images").html(
          "<p><em>Could not load images.</em></p>",
        );
        return;
      }
      galleryImages = res.data.banner_images || [];
      var count = galleryImages.length;
      $("#seoauto-linked-count").text(count);
      galleryPage = 1;
      renderGalleryPage();
    });
  }

  function renderGalleryPage() {
    var total = galleryImages.length;
    var totalPages = Math.ceil(total / galleryPerPage) || 1;

    if (!total) {
      $("#seoauto-linked-images").html(
        "<p><em>No images linked yet. Upload some from the media library above.</em></p>",
      );
      $("#seoauto-gallery-pagination").hide();
      return;
    }

    var start = (galleryPage - 1) * galleryPerPage;
    var slice = galleryImages.slice(start, start + galleryPerPage);

    var html = '<div class="seoauto-linked-images-grid">';
    slice.forEach(function (img) {
      var uuid = img.uuid || img;
      var src = img.url || seoauto.api_base + "/assets/" + uuid;
      var title = img.title || uuid;
      html +=
        '<div class="seoauto-linked-thumb-wrap">' +
        '<img src="' +
        src +
        '" class="seoauto-linked-thumb" alt="' +
        title +
        '" />' +
        '<button type="button" class="seoauto-thumb-delete" data-uuid="' +
        uuid +
        '" title="Remove image">&times;</button>' +
        "</div>";
    });
    html += "</div>";
    $("#seoauto-linked-images").html(html);

    if (totalPages > 1) {
      $("#seoauto-gallery-pagination").show();
      $("#seoauto-gallery-page-info").text(
        "Page " + galleryPage + " of " + totalPages + " (" + total + " images)",
      );
      $("#seoauto-gallery-prev").prop("disabled", galleryPage <= 1);
      $("#seoauto-gallery-next").prop("disabled", galleryPage >= totalPages);
    } else {
      $("#seoauto-gallery-pagination").hide();
    }
  }

  $(document).on("click", "#seoauto-gallery-prev", function () {
    if (galleryPage > 1) {
      galleryPage--;
      renderGalleryPage();
    }
  });

  $(document).on("click", "#seoauto-gallery-next", function () {
    var totalPages = Math.ceil(galleryImages.length / galleryPerPage) || 1;
    if (galleryPage < totalPages) {
      galleryPage++;
      renderGalleryPage();
    }
  });

  // Delete a linked banner image
  $(document).on("click", ".seoauto-thumb-delete", function (e) {
    e.stopPropagation();
    var uuid = $(this).data("uuid");
    if (!uuid) return;
    if (!confirm("Remove this image from SEOAuto?")) return;
    var $wrap = $(this)
      .closest(".seoauto-linked-thumb-wrap")
      .css("opacity", 0.4);
    postAjax("seoauto_delete_banner_image", { uuid: uuid }, function (res) {
      if (res.success) {
        galleryImages = galleryImages.filter(function (img) {
          return (img.uuid || img) !== uuid;
        });
        $("#seoauto-linked-count").text(galleryImages.length);
        renderGalleryPage();
      } else {
        $wrap.css("opacity", 1);
        notice("#seoauto-gallery-notice", res.data.message, "error");
      }
    });
  });

  var mediaFrame;

  $(document).on("click", "#seoauto-open-media", function (e) {
    e.preventDefault();

    if (mediaFrame) {
      mediaFrame.open();
      return;
    }

    mediaFrame = wp.media({
      title: "Select Image to Add to SEOAuto",
      button: { text: "Add to SEOAuto" },
      multiple: true,
      library: { type: "image" },
    });

    mediaFrame.on("select", function () {
      var attachments = mediaFrame.state().get("selection").toJSON();
      attachments.forEach(function (att) {
        uploadAttachment(att.id, att.url);
      });
    });

    mediaFrame.open();
  });

  function uploadAttachment(attachmentId, previewUrl) {
    notice("#seoauto-gallery-notice", "Uploading…", "success");
    postAjax(
      "seoauto_upload_image",
      { attachment_id: attachmentId },
      function (res) {
        if (res.success) {
          notice(
            "#seoauto-gallery-notice",
            "Image uploaded successfully.",
            "success",
          );
          loadLinkedImages();
        } else {
          notice("#seoauto-gallery-notice", res.data.message, "error");
        }
      },
    );
  }

  // -------------------------------------------------------------------------
  // Settings tab — main_json visual editor
  // -------------------------------------------------------------------------

  var _mjState = []; // [ { key, tokens:{grp:[vals]}, templates:[{key,slug,requires:[]}] } ]
  var _activeLang = 0;

  // ---- Normalize any incoming main_json format into our internal array format ----
  function normalizeMj(mj) {
    if (!mj) return [];
    var langs = [];
    if (Array.isArray(mj.languages)) {
      langs = mj.languages.map(function (l) {
        return {
          key: l.key || "en-US",
          tokens: l.tokens || {},
          templates: (l.templates || []).map(normalizeTpl),
        };
      });
    } else if (mj.languages && typeof mj.languages === "object") {
      langs = Object.keys(mj.languages).map(function (code) {
        var l = mj.languages[code] || {};
        return {
          key: code,
          tokens: l.tokens || {},
          templates: (l.templates || []).map(normalizeTpl),
        };
      });
    }
    if (!langs.length) langs = [{ key: "en-US", tokens: {}, templates: [] }];
    return langs;
  }

  function normalizeTpl(t, i) {
    var slug = t.slug || t.slug_pattern || "";
    var requires = t.requires || t.required_tokens || extractRequires(slug);
    // required_tokens may be an array of objects like {key:"service"} or plain strings
    if (Array.isArray(requires)) {
      requires = requires.map(function (r) {
        return typeof r === "object"
          ? r.key || r.name || JSON.stringify(r)
          : String(r);
      });
    } else {
      requires = extractRequires(slug);
    }
    return {
      key: t.key || "template_" + (i + 1),
      slug: slug,
      requires: requires,
    };
  }

  function extractRequires(slug) {
    var matches = slug.match(/\{(\w+)\}/g) || [];
    return $.map(matches, function (m) {
      return m.slice(1, -1);
    });
  }

  function serializeMj() {
    return {
      languages: _mjState.map(function (lang) {
        return {
          key: lang.key,
          tokens: lang.tokens,
          templates: lang.templates,
        };
      }),
    };
  }

  function calcTemplatePages(tpl, tokens) {
    if (!tpl.requires || !tpl.requires.length) return 1;
    var product = 1;
    tpl.requires.forEach(function (grp) {
      var cnt = (tokens[grp] || []).length;
      if (cnt > 0) product *= cnt;
    });
    return product;
  }

  function calcTotalPages() {
    var total = 0;
    _mjState.forEach(function (lang) {
      lang.templates.forEach(function (t) {
        total += calcTemplatePages(t, lang.tokens);
      });
    });
    return total;
  }

  function updateTotalCalc() {
    $("#seoauto-mj-total-calc").text(calcTotalPages());
  }

  function esc(str) {
    return String(str)
      .replace(/&/g, "&amp;")
      .replace(/"/g, "&quot;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;");
  }

  function syncRawTextarea() {
    $("#seoauto-main-json-edit").val(JSON.stringify(serializeMj(), null, 2));
  }

  // ---- Render ----

  function populateMjEditor(mj) {
    // Directus may store main_json as a string — parse if needed
    if (typeof mj === "string") {
      try {
        mj = JSON.parse(mj);
      } catch (e) {
        mj = null;
      }
    }
    if (!mj) {
      $("#seoauto-mj-loading")
        .html("<em>No page structure found. Complete wizard Step 2 first.</em>")
        .show();
      return;
    }
    _mjState = normalizeMj(mj);
    _activeLang = 0;
    renderLangTabs();
    renderCurrentLang();
    $("#seoauto-mj-loading").hide();
    $("#seoauto-mj-editor").show();
    // Compute & render page preview from the loaded structure
    _ppSlugs = computePageSlugs();
    renderPagesPreview(1);
  }

  function renderLangTabs() {
    var $tabs = $("#seoauto-mj-lang-tabs");
    if (_mjState.length <= 1) {
      $tabs.hide();
      return;
    }
    var html = '<div class="seoauto-mj-tabs">';
    _mjState.forEach(function (lang, i) {
      html +=
        '<button class="seoauto-mj-tab' +
        (i === _activeLang ? " active" : "") +
        '" data-li="' +
        i +
        '">' +
        esc(lang.key) +
        "</button>";
    });
    html += "</div>";
    $tabs.html(html).show();
  }

  function renderCurrentLang() {
    renderTokenGroups();
    renderTemplateList();
    updateTotalCalc();
  }

  function getGroupNames() {
    return Object.keys(_mjState[_activeLang].tokens || {});
  }

  // ---- Token groups ----

  function renderTokenGroups() {
    var lang = _mjState[_activeLang];
    var groups = Object.keys(lang.tokens);
    var html = "";
    if (!groups.length) {
      html =
        '<p class="seoauto-hint" style="margin:0;">No groups yet. Click "+ Add Group" to create one.</p>';
    } else {
      groups.forEach(function (name, idx) {
        html += renderGroupCard(name, lang.tokens[name], idx, groups.length);
      });
    }
    $("#seoauto-token-groups").html(html);
  }

  function renderGroupCard(name, values, idx, total) {
    var valueHtml = "";
    if ((values || []).length) {
      valueHtml = '<div class="seoauto-value-list">';
      values.forEach(function (v, vi) {
        valueHtml +=
          '<div class="seoauto-value-row">' +
          '<span class="seoauto-value-label">' +
          esc(v) +
          "</span>" +
          '<div class="seoauto-value-btns">' +
          (vi > 0
            ? '<button type="button" class="seoauto-tag-move-up" data-group="' +
              esc(name) +
              '" data-val="' +
              esc(v) +
              '" title="Move up">↑</button>'
            : '<button type="button" style="visibility:hidden;width:22px;height:22px;"></button>') +
          (vi < values.length - 1
            ? '<button type="button" class="seoauto-tag-move-down" data-group="' +
              esc(name) +
              '" data-val="' +
              esc(v) +
              '" title="Move down">↓</button>'
            : '<button type="button" style="visibility:hidden;width:22px;height:22px;"></button>') +
          '<button type="button" class="seoauto-tag-remove" data-group="' +
          esc(name) +
          '" data-val="' +
          esc(v) +
          '" title="Remove">×</button>' +
          "</div>" +
          "</div>";
      });
      valueHtml += "</div>";
    } else {
      valueHtml =
        '<div class="seoauto-group-empty">No values yet. Add one below.</div>';
    }
    return (
      '<div class="seoauto-group-card">' +
      '<div class="seoauto-group-head">' +
      '<div class="seoauto-group-head-left">' +
      '<span class="seoauto-group-bullet">#</span>' +
      '<input type="text" class="seoauto-group-name-input" value="' +
      esc(name) +
      '" data-orig="' +
      esc(name) +
      '" />' +
      '<span class="seoauto-val-count">' +
      (values || []).length +
      " value" +
      ((values || []).length !== 1 ? "s" : "") +
      "</span>" +
      "</div>" +
      '<button type="button" class="button-link button-link-delete seoauto-delete-group" data-group="' +
      esc(name) +
      '">Delete</button>' +
      "</div>" +
      '<div class="seoauto-group-body">' +
      valueHtml +
      '<div class="seoauto-value-add-row">' +
      '<input type="text" class="seoauto-tag-input" data-group="' +
      esc(name) +
      '" placeholder="Add value, press Enter or comma…" />' +
      "</div>" +
      "</div>" +
      "</div>"
    );
  }

  // ---- URL Templates ----

  function renderTemplateList() {
    var lang = _mjState[_activeLang];
    var templates = lang.templates || [];
    var html = "";
    if (!templates.length) {
      html =
        '<p class="seoauto-hint" style="margin:0;">No templates yet. Click "+ Add Template".</p>';
    } else {
      templates.forEach(function (tpl, idx) {
        html += renderTemplateCard(tpl, idx, templates.length, lang.tokens);
      });
    }
    $("#seoauto-templates").html(html);
  }

  function renderTemplateCard(tpl, idx, total, tokens) {
    var pages = calcTemplatePages(tpl, tokens);
    var reqTags = (tpl.requires || [])
      .map(function (r) {
        return (
          '<span class="seoauto-tag">' +
          esc(r) +
          '<button type="button" class="seoauto-req-remove" data-tpl="' +
          idx +
          '" data-val="' +
          esc(r) +
          '">×</button></span>'
        );
      })
      .join("");
    return (
      '<div class="seoauto-tpl-card" data-tpl="' +
      idx +
      '">' +
      '<div class="seoauto-tpl-head">' +
      '<span class="seoauto-tpl-label">Template ' +
      (idx + 1) +
      "</span>" +
      '<div class="seoauto-tpl-head-actions">' +
      '<span class="seoauto-pages-badge">' +
      pages +
      " pages</span>" +
      (idx > 0
        ? '<button class="button seoauto-move-tpl-up" data-tpl="' +
          idx +
          '">↑</button>'
        : "") +
      (idx < total - 1
        ? '<button class="button seoauto-move-tpl-down" data-tpl="' +
          idx +
          '">↓</button>'
        : "") +
      '<button class="button button-link-delete seoauto-delete-tpl" data-tpl="' +
      idx +
      '">Delete</button>' +
      "</div>" +
      "</div>" +
      '<div class="seoauto-tpl-body">' +
      '<div class="seoauto-tpl-field">' +
      '<label>URL Pattern <span class="seoauto-hint">(type <code>{</code> to insert a token group)</span></label>' +
      '<div style="position:relative;">' +
      '<input type="text" class="large-text seoauto-slug-input" data-tpl="' +
      idx +
      '" value="' +
      esc(tpl.slug || "") +
      '" placeholder="{service}-in-{city}" />' +
      '<div class="seoauto-autocomplete" id="seoauto-ac-' +
      idx +
      '" style="display:none;"></div>' +
      "</div>" +
      "</div>" +
      '<div class="seoauto-tpl-field">' +
      '<label>Uses groups <span class="seoauto-hint">(auto-detected from URL)</span></label>' +
      '<div class="seoauto-tags-wrap seoauto-req-wrap">' +
      reqTags +
      '<input type="text" class="seoauto-req-input" data-tpl="' +
      idx +
      '" placeholder="Add group name…" />' +
      "</div>" +
      "</div>" +
      "</div>" +
      "</div>"
    );
  }

  // ---- Events ----

  $(document).on("click", ".seoauto-mj-tab", function () {
    _activeLang = parseInt($(this).data("li"), 10);
    renderLangTabs();
    renderCurrentLang();
  });

  $(document).on("click", "#seoauto-add-token-group", function () {
    var lang = _mjState[_activeLang];
    var keys = Object.keys(lang.tokens);
    var i = keys.length + 1;
    var name = "group" + i;
    while (lang.tokens[name]) {
      name = "group" + ++i;
    }
    lang.tokens[name] = [];
    renderTokenGroups();
    syncRawTextarea();
  });

  $(document).on("change", ".seoauto-group-name-input", function () {
    var oldName = $(this).data("orig");
    var newName = $.trim($(this).val());
    if (!newName || newName === oldName) return;
    var lang = _mjState[_activeLang];
    var vals = lang.tokens[oldName] || [];
    delete lang.tokens[oldName];
    lang.tokens[newName] = vals;
    lang.templates.forEach(function (t) {
      t.requires = t.requires.map(function (r) {
        return r === oldName ? newName : r;
      });
      t.slug = t.slug.replace(
        new RegExp("\\{" + oldName + "\\}", "g"),
        "{" + newName + "}",
      );
    });
    renderCurrentLang();
    syncRawTextarea();
  });

  $(document).on("click", ".seoauto-delete-group", function () {
    var name = $(this).data("group");
    if (!confirm('Delete group "' + name + '"?')) return;
    var lang = _mjState[_activeLang];
    delete lang.tokens[name];
    lang.templates.forEach(function (t) {
      t.requires = t.requires.filter(function (r) {
        return r !== name;
      });
    });
    renderCurrentLang();
    syncRawTextarea();
  });

  $(document).on("keydown", ".seoauto-tag-input", function (e) {
    if (e.key === "Enter" || e.key === ",") {
      e.preventDefault();
      addGroupTag($(this));
    }
  });
  $(document).on("blur", ".seoauto-tag-input", function () {
    addGroupTag($(this));
  });

  function addGroupTag($input) {
    var group = $input.data("group");
    var val = $.trim($input.val().replace(/,/g, ""));
    if (!val) return;
    var lang = _mjState[_activeLang];
    if (!lang.tokens[group]) lang.tokens[group] = [];
    if (lang.tokens[group].indexOf(val) === -1) lang.tokens[group].push(val);
    $input.val("");
    renderCurrentLang();
    syncRawTextarea();
  }

  $(document).on("click", ".seoauto-tag-remove", function () {
    var group = $(this).data("group");
    var val = $(this).data("val");
    var lang = _mjState[_activeLang];
    lang.tokens[group] = (lang.tokens[group] || []).filter(function (v) {
      return v !== val;
    });
    renderCurrentLang();
    syncRawTextarea();
  });

  $(document).on(
    "click",
    ".seoauto-tag-move-up, .seoauto-tag-move-down",
    function () {
      var group = $(this).data("group");
      var val = String($(this).data("val"));
      var lang = _mjState[_activeLang];
      var arr = lang.tokens[group] || [];
      var idx = arr.indexOf(val);
      if (idx === -1) return;
      var dir = $(this).hasClass("seoauto-tag-move-up") ? -1 : 1;
      var swap = idx + dir;
      if (swap < 0 || swap >= arr.length) return;
      arr.splice(idx, 1);
      arr.splice(swap, 0, val);
      lang.tokens[group] = arr;
      renderTokenGroups();
      syncRawTextarea();
    },
  );

  $(document).on("click", "#seoauto-add-template", function () {
    var lang = _mjState[_activeLang];
    lang.templates.push({
      key: "template_" + (lang.templates.length + 1),
      slug: "",
      requires: [],
    });
    renderTemplateList();
    syncRawTextarea();
  });

  $(document).on("click", ".seoauto-delete-tpl", function () {
    var idx = parseInt($(this).data("tpl"), 10);
    var lang = _mjState[_activeLang];
    lang.templates.splice(idx, 1);
    renderCurrentLang();
    syncRawTextarea();
  });

  $(document).on(
    "click",
    ".seoauto-move-tpl-up, .seoauto-move-tpl-down",
    function () {
      var idx = parseInt($(this).data("tpl"), 10);
      var dir = $(this).hasClass("seoauto-move-tpl-up") ? -1 : 1;
      var lang = _mjState[_activeLang];
      var swap = idx + dir;
      if (swap < 0 || swap >= lang.templates.length) return;
      var tmp = lang.templates[idx];
      lang.templates[idx] = lang.templates[swap];
      lang.templates[swap] = tmp;
      renderCurrentLang();
      syncRawTextarea();
    },
  );

  $(document).on("input", ".seoauto-slug-input", function () {
    var idx = parseInt($(this).data("tpl"), 10);
    var slug = $(this).val();
    var lang = _mjState[_activeLang];
    lang.templates[idx].slug = slug;
    lang.templates[idx].key =
      slug
        .replace(/[^a-z0-9]+/gi, "_")
        .replace(/^_|_$/g, "")
        .toLowerCase() || "template_" + (idx + 1);
    lang.templates[idx].requires = extractRequires(slug);
    // update badge + requires tags without full re-render
    var pages = calcTemplatePages(lang.templates[idx], lang.tokens);
    var $card = $(this).closest(".seoauto-tpl-card");
    $card.find(".seoauto-pages-badge").text(pages + " pages");
    var reqTags =
      lang.templates[idx].requires
        .map(function (r) {
          return (
            '<span class="seoauto-tag">' +
            esc(r) +
            '<button type="button" class="seoauto-req-remove" data-tpl="' +
            idx +
            '" data-val="' +
            esc(r) +
            '">×</button></span>'
          );
        })
        .join("") +
      '<input type="text" class="seoauto-req-input" data-tpl="' +
      idx +
      '" placeholder="Add group name…" />';
    $card.find(".seoauto-req-wrap").html(reqTags);
    updateTotalCalc();
    syncRawTextarea();
    showSlugAutocomplete($(this), idx, slug);
  });

  function showSlugAutocomplete($input, tplIdx, slug) {
    var $ac = $("#seoauto-ac-" + tplIdx);
    var pos = $input[0].selectionStart;
    var before = slug.substring(0, pos);
    var bi = before.lastIndexOf("{");
    if (bi === -1 || before.indexOf("}", bi) !== -1) {
      $ac.hide();
      return;
    }
    var partial = before.slice(bi + 1).toLowerCase();
    var groups = getGroupNames().filter(function (g) {
      return g.toLowerCase().indexOf(partial) === 0;
    });
    if (!groups.length) {
      $ac.hide();
      return;
    }
    $ac
      .html(
        groups
          .map(function (g) {
            return (
              '<div class="seoauto-ac-item" data-group="' +
              esc(g) +
              '" data-tpl="' +
              tplIdx +
              '" data-bi="' +
              bi +
              '">' +
              esc(g) +
              "</div>"
            );
          })
          .join(""),
      )
      .show();
  }

  $(document).on("click", ".seoauto-ac-item", function () {
    var group = $(this).data("group");
    var tplIdx = parseInt($(this).data("tpl"), 10);
    var bi = parseInt($(this).data("bi"), 10);
    var $input = $(".seoauto-slug-input[data-tpl='" + tplIdx + "']");
    var slug = $input.val();
    var pos = $input[0].selectionStart;
    $input
      .val(slug.slice(0, bi) + "{" + group + "}" + slug.slice(pos))
      .trigger("input");
    $("#seoauto-ac-" + tplIdx).hide();
    $input.focus();
  });

  $(document).on("click", function (e) {
    if (
      !$(e.target).closest(".seoauto-slug-input, .seoauto-autocomplete").length
    ) {
      $(".seoauto-autocomplete").hide();
    }
  });

  $(document).on("keydown", ".seoauto-req-input", function (e) {
    if (e.key !== "Enter" && e.key !== ",") return;
    e.preventDefault();
    var idx = parseInt($(this).data("tpl"), 10);
    var val = $.trim($(this).val().replace(/,/g, ""));
    if (!val) return;
    var lang = _mjState[_activeLang];
    if (lang.templates[idx].requires.indexOf(val) === -1)
      lang.templates[idx].requires.push(val);
    $(this).val("");
    renderCurrentLang();
    syncRawTextarea();
  });

  $(document).on("click", ".seoauto-req-remove", function () {
    var idx = parseInt($(this).data("tpl"), 10);
    var val = $(this).data("val");
    var lang = _mjState[_activeLang];
    lang.templates[idx].requires = lang.templates[idx].requires.filter(
      function (r) {
        return r !== val;
      },
    );
    renderCurrentLang();
    syncRawTextarea();
  });

  // ---- Pages-to-be-generated preview (Settings tab) ----
  // Computed entirely client-side from _mjState — no API call needed.

  var _ppPage = 1;
  var _ppSlugs = []; // all computed slugs
  var PP_LIMIT = 50;

  function computePageSlugs() {
    var result = [];
    if (!_mjState.length) return result;
    _mjState.forEach(function (lang) {
      var tokens = lang.tokens || {};
      (lang.templates || []).forEach(function (tpl) {
        var pattern = tpl.slug;
        if (!pattern) return;
        // Collect unique group names in order of first appearance
        var seen = {};
        var groups = [];
        var re = /\{(\w+)\}/g;
        var m;
        while ((m = re.exec(pattern)) !== null) {
          var gname = m[1];
          if (!seen[gname]) {
            seen[gname] = true;
            var vals = tokens[gname];
            if (vals && vals.length) {
              groups.push({ name: gname, vals: vals });
            }
          }
        }
        if (!groups.length) {
          result.push(pattern); // static slug, no tokens
          return;
        }
        // Cartesian product expansion
        var combos = [pattern];
        groups.forEach(function (g) {
          var next = [];
          combos.forEach(function (c) {
            g.vals.forEach(function (v) {
              next.push(c.split("{" + g.name + "}").join(v));
            });
          });
          combos = next;
        });
        result = result.concat(combos);
      });
    });
    return result;
  }

  function renderPagesPreview(page) {
    _ppPage = page || 1;
    if (!$("#seoauto-pp-card").length) return;
    $("#seoauto-pp-loading").hide();

    if (!_ppSlugs.length) {
      $("#seoauto-pp-content").hide();
      $("#seoauto-pp-empty").show();
      return;
    }

    var total = _ppSlugs.length;
    var totalPages = Math.ceil(total / PP_LIMIT) || 1;
    var start = (_ppPage - 1) * PP_LIMIT;
    var slice = _ppSlugs.slice(start, start + PP_LIMIT);

    // Summary
    $("#seoauto-pp-summary").html(
      "<strong>" +
        total +
        "</strong> page" +
        (total !== 1 ? "s" : "") +
        " will be generated" +
        (totalPages > 1
          ? " &mdash; showing " +
            (start + 1) +
            "&ndash;" +
            (start + slice.length)
          : "") +
        ".",
    );

    // Grid
    var gridHtml = "";
    slice.forEach(function (slug) {
      gridHtml +=
        '<div class="seoauto-pp-item" title="' +
        esc(slug) +
        '">' +
        '<span class="seoauto-pp-dot draft"></span>' +
        '<span class="seoauto-pp-slug">' +
        esc(slug) +
        "</span>" +
        "</div>";
    });
    $("#seoauto-pp-grid").html(gridHtml);

    // Pagination
    var pagHtml = "";
    if (totalPages > 1) {
      pagHtml +=
        '<button class="button seoauto-pp-prev"' +
        (_ppPage <= 1 ? " disabled" : "") +
        ">&larr; Prev</button>" +
        '<span class="seoauto-pp-pageinfo">Page ' +
        _ppPage +
        " of " +
        totalPages +
        "</span>" +
        '<button class="button seoauto-pp-next"' +
        (_ppPage >= totalPages ? " disabled" : "") +
        ">Next &rarr;</button>";
    }
    $("#seoauto-pp-pagination").html(pagHtml);

    $("#seoauto-pp-empty").hide();
    $("#seoauto-pp-content").show();
  }

  $(document).on("click", "#seoauto-pp-refresh", function () {
    _ppSlugs = computePageSlugs();
    renderPagesPreview(1);
  });

  $(document).on("click", ".seoauto-pp-prev", function () {
    if (_ppPage > 1) renderPagesPreview(_ppPage - 1);
  });

  $(document).on("click", ".seoauto-pp-next", function () {
    renderPagesPreview(_ppPage + 1);
  });

  // Init settings tab
  if ($("#seoauto-master-prompt-edit").length) {
    postAjax("seoauto_get_settings", {}, function (res) {
      if (!res.success) {
        notice("#seoauto-settings-notice", res.data.message, "error");
        return;
      }
      $("#seoauto-master-prompt-edit").val(res.data.master_prompt || "");
      settingsInternalLinks = parseInternalLinks(res.data.internal_links || "");
      $("#seoauto-internal-links-lang").text(
        res.data.internal_links_lang || "en-US",
      );
      renderInternalLinksList("settings");
      if (res.data.theme_colors) {
        renderColorDetection(res.data.theme_colors);
      }
      populateMjEditor(res.data.main_json);
      // preview is triggered inside populateMjEditor after _mjState is ready
    });
  }

  $(document).on("click", "#seoauto-add-internal-link", function () {
    addInternalLinkFromInput("settings");
  });

  $(document).on("keydown", "#seoauto-internal-link-input", function (e) {
    if (e.key !== "Enter") return;
    e.preventDefault();
    addInternalLinkFromInput("settings");
  });

  $(document).on("click", ".seoauto-internal-link-remove", function () {
    var scope = $(this).data("scope") === "wizard" ? "wizard" : "settings";
    var url = String($(this).data("url") || "");
    if (!url) return;

    if (scope === "wizard") {
      wizardInternalLinks = wizardInternalLinks.filter(function (item) {
        return item !== url;
      });
    } else {
      settingsInternalLinks = settingsInternalLinks.filter(function (item) {
        return item !== url;
      });
    }

    renderInternalLinksList(scope);
  });

  $(document).on("click", "#seoauto-save-internal-links", function () {
    if (!settingsInternalLinks.length) {
      $("#seoauto-internal-links-required").show();
      notice(
        "#seoauto-settings-notice",
        "Setup required: add at least one valid internal URL before saving.",
        "error",
      );
      return;
    }

    $("#seoauto-internal-links-required").hide();

    var $btn = $(this).prop("disabled", true).text("Saving…");
    $("#seoauto-save-internal-links-spinner").css("visibility", "visible");
    postAjax(
      "seoauto_save_settings",
      { field: "internal_links", value: linksToRaw(settingsInternalLinks) },
      function (res) {
        $btn.prop("disabled", false).text("Save Internal Links");
        $("#seoauto-save-internal-links-spinner").css("visibility", "hidden");

        if (res.success) {
          $("#seoauto-internal-links-count").text(settingsInternalLinks.length);
          notice(
            "#seoauto-settings-notice",
            "Internal links saved.",
            "success",
          );
        } else {
          notice("#seoauto-settings-notice", res.data.message, "error");
        }
      },
    );
  });

  $(document).on("click", "#seoauto-fmt-json", function () {
    var raw = $("#seoauto-main-json-edit").val();
    try {
      $("#seoauto-main-json-edit").val(
        JSON.stringify(JSON.parse(raw), null, 2),
      );
    } catch (e) {
      notice("#seoauto-settings-notice", "Invalid JSON: " + e.message, "error");
    }
  });

  $(document).on("click", "#seoauto-sync-from-raw", function () {
    var raw = $("#seoauto-main-json-edit").val();
    try {
      populateMjEditor(JSON.parse(raw));
      notice(
        "#seoauto-settings-notice",
        "Editor synced from raw JSON.",
        "success",
      );
    } catch (e) {
      notice("#seoauto-settings-notice", "Invalid JSON: " + e.message, "error");
    }
  });

  $(document).on("click", "#seoauto-save-master-prompt", function () {
    var $btn = $(this).prop("disabled", true).text("Saving\u2026");
    $("#seoauto-save-prompt-spinner").css("visibility", "visible");
    postAjax(
      "seoauto_save_settings",
      { field: "master_prompt", value: $("#seoauto-master-prompt-edit").val() },
      function (res) {
        $btn.prop("disabled", false).text("Save Master Prompt");
        $("#seoauto-save-prompt-spinner").css("visibility", "hidden");
        notice(
          "#seoauto-settings-notice",
          res.success ? "Master prompt saved." : res.data.message,
          res.success ? "success" : "error",
        );
      },
    );
  });

  $(document).on("click", "#seoauto-save-main-json", function () {
    if (!_mjState.length) {
      notice("#seoauto-settings-notice", "Nothing to save yet.", "error");
      return;
    }
    var raw = JSON.stringify(serializeMj());
    var $btn = $(this).prop("disabled", true).text("Saving\u2026");
    $("#seoauto-save-json-spinner").css("visibility", "visible");
    postAjax(
      "seoauto_save_settings",
      { field: "main_json", value: raw },
      function (res) {
        $btn.prop("disabled", false).text("Save Page Structure");
        $("#seoauto-save-json-spinner").css("visibility", "hidden");
        if (res.success) {
          notice(
            "#seoauto-settings-notice",
            "Page structure saved.",
            "success",
          );
          // Refresh preview after save
          _ppSlugs = computePageSlugs();
          renderPagesPreview(1);
        } else {
          notice("#seoauto-settings-notice", res.data.message, "error");
        }
      },
    );
  });

  // -------------------------------------------------------------------------
  // Reset plugin
  // -------------------------------------------------------------------------

  $(document).on("click", ".seoauto-wizard-cancel-btn", function () {
    if (
      !confirm(
        "This will cancel setup and delete your saved API key for a clean restart. Continue?",
      )
    ) {
      return;
    }

    postAjax("seoauto_reset_plugin", {}, function (res) {
      if (res.success) {
        window.location.href = res.data.redirect;
      }
    });
  });

  $(document).on("click", "#seoauto-reset-btn", function () {
    if (
      !confirm(
        "This will disconnect SEOAuto and reset all local settings. Continue?",
      )
    )
      return;
    postAjax("seoauto_reset_plugin", {}, function (res) {
      if (res.success) {
        window.location.href = res.data.redirect;
      }
    });
  });
})(jQuery);
