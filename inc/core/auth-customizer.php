<?php
if (!defined('ABSPATH')) { exit; }

/**
 * A read-only Auth preview is limited to WordPress Core's authenticated
 * Customizer iframe and its nonce-verified preview requests.
 *
 * The Customizer sends dirty previews using a technical POST (_method=GET).
 * Only that nonce-protected transport is accepted here; a normal Auth form
 * POST is never reclassified as a GET, even for an administrator.
 */
if (!function_exists('custausu_auth_customizer_preview_get')) {
  function custausu_auth_customizer_preview_get(): bool {
    if (!function_exists('is_customize_preview') || !is_customize_preview()
        || !current_user_can('customize') || !current_user_can('edit_theme_options')) {
      return false;
    }

    // Core sets up this manager when the request is a real Customizer preview.
    // A forged query string alone must not authorize an Auth preview.
    global $wp_customize;
    if (!($wp_customize instanceof WP_Customize_Manager)
        || !$wp_customize->is_preview()
        || !$wp_customize->get_messenger_channel()) {
      return false;
    }

    $method = isset($_SERVER['REQUEST_METHOD']) && is_string($_SERVER['REQUEST_METHOD'])
      ? strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))) : '';
    if ($method === 'GET') { return true; }
    if ($method !== 'POST') { return false; }

    // Mirror Core WP_Customize_Manager::setup_theme() nonce authorization.
    // Crucially, verify it *before* reading any POST content. A raw POST or
    // forged _method=GET without the correct theme-scoped token is rejected.
    $theme = $wp_customize->get_stylesheet();
    $preview_action = 'preview-customize_' . $theme;
    $save_action = 'save-customize_' . $theme;
    $nonce_valid = check_ajax_referer($preview_action, 'customize_preview_nonce', false)
      || check_ajax_referer($preview_action, 'nonce', false)
      || check_ajax_referer($save_action, 'nonce', false);
    if (!$nonce_valid) { return false; }

    // Core strips 'customized' from invalid/unprivileged requests. Accept
    // only the normalized technical transport it retains after its checks.
    if (!isset($_POST['_method']) || !is_string($_POST['_method'])
        || strtoupper(sanitize_text_field(wp_unslash($_POST['_method']))) !== 'GET'
        || !isset($_POST['customized']) || !is_string($_POST['customized'])) {
      return false;
    }

    // Never let actual CAS/WordPress authentication submissions enter the
    // read-only preview path, even with a legitimate Customizer nonce.
    foreach (['custausu_register_nonce', 'log', 'pwd', 'wp-submit'] as $auth_key) {
      if (isset($_POST[$auth_key])) { return false; }
    }
    $customized = json_decode(sanitize_textarea_field(wp_unslash($_POST['customized'])), true);
    return is_array($customized);
  }
}

/** One shared form-size preset for the four CAS page templates. */
/** Login introduction is site-scoped AND language-scoped. Free uses WP locale only;
 * commercial editions may use configured page languages when Polylang is enabled.
 * Never derive language from the admin interface locale.
 */
if (!function_exists('custausu_auth_login_intro_lang_key')) {
  function custausu_auth_login_intro_lang_key($language): string {
    if (!is_string($language)) { return ''; }
    $language = strtolower(str_replace('_', '-', trim($language)));
    if (!preg_match('/^[a-z]{2,3}(?:-[a-z0-9]{2,8})?$/D', $language)) { return ''; }
    return explode('-', $language)[0];
  }
}
if (!function_exists('custausu_auth_login_intro_default_lang')) {
  function custausu_auth_login_intro_default_lang(): string {
    $language = '';
    if (function_exists('custausu_pll_enabled') && custausu_pll_enabled()
        && function_exists('pll_default_language')) {
      $language = (string) pll_default_language('slug');
    }
    if ($language === '' && function_exists('get_option')) {
      $language = (string) get_option('WPLANG', '');
    }
    if ($language === '') { $language = function_exists('get_locale') ? (string) get_locale() : 'en_US'; }
    return custausu_auth_login_intro_lang_key($language) ?: 'en';
  }
}
if (!function_exists('custausu_auth_login_intro_languages')) {
  function custausu_auth_login_intro_languages(): array {
    $default = custausu_auth_login_intro_default_lang();
    $langs = [$default];
    // No Polylang dependency or multiple-language runtime for the Free edition.
    if (function_exists('custausu_pll_enabled') && custausu_pll_enabled()) {
      if (function_exists('pll_languages_list')) {
        foreach ((array) pll_languages_list(['fields' => 'slug']) as $raw) {
          $key = custausu_auth_login_intro_lang_key($raw);
          if ($key !== '') { $langs[] = $key; }
        }
      }
      if (function_exists('custausu_auth_customizer_preview_pages')) {
        foreach (custausu_auth_customizer_preview_pages() as $page) {
          if (($page['route'] ?? '') !== 'login') { continue; }
          $key = custausu_auth_login_intro_lang_key($page['lang'] ?? '');
          if ($key !== '') { $langs[] = $key; }
        }
      }
    }
    return array_slice(array_values(array_unique($langs)), 0, 12);
  }
}
if (!function_exists('custausu_auth_login_intro_resolved_lang')) {
  function custausu_auth_login_intro_resolved_lang(): string {
    $default = custausu_auth_login_intro_default_lang();
    if (!(function_exists('custausu_pll_enabled') && custausu_pll_enabled())) { return $default; }
    $post_id = function_exists('get_queried_object_id') ? absint(get_queried_object_id()) : 0;
    if ($post_id > 0 && function_exists('custausu_auth_page_stored_language')) {
      $lang = custausu_auth_login_intro_lang_key(custausu_auth_page_stored_language($post_id));
      if ($lang !== '') { return $lang; }
    }
    if (function_exists('custausu_auth_pages_frontend_route_lang')) {
      $lang = custausu_auth_login_intro_lang_key(custausu_auth_pages_frontend_route_lang());
      if ($lang !== '') { return $lang; }
    }
    return $default;
  }
}
if (!function_exists('custausu_auth_login_intro_clean_map')) {
  function custausu_auth_login_intro_clean_map($values): array {
    if (!is_array($values)) { return []; }
    $out = [];
    foreach ($values as $raw_lang => $value) {
      $lang = custausu_auth_login_intro_lang_key($raw_lang);
      if ($lang === '' || !is_string($value) || count($out) >= 12) { continue; }
      $out[$lang] = custausu_auth_login_intro_sanitize($value);
    }
    return $out;
  }
}
if (!function_exists('custausu_auth_login_intro_for_lang')) {
  function custausu_auth_login_intro_for_lang($settings, string $lang = ''): string {
    if (!is_array($settings)) { return ''; }
    $lang = custausu_auth_login_intro_lang_key($lang) ?: custausu_auth_login_intro_default_lang();
    $map = $settings['auth_login_intro_i18n'] ?? [];
    // An explicitly blank language entry selects the translated gettext default.
    if (is_array($map) && array_key_exists($lang, $map)) {
      return custausu_auth_login_intro_sanitize($map[$lang]);
    }
    // A legacy scalar introduction belongs only to the default site language.
    // Never expose it as content for another language.
    if ($lang === custausu_auth_login_intro_default_lang()) {
      return custausu_auth_login_intro_sanitize($settings['auth_login_intro'] ?? '');
    }
    return '';
  }
}

/** ON by default for all existing sites; only an explicit 0 disables the effect. */
if (!function_exists('custausu_auth_form_effect_sanitize')) {
  function custausu_auth_form_effect_sanitize($value): int {
    return in_array($value, [0, '0', false, 'false', ''], true) ? 0 : 1;
  }
}

if (!function_exists('custausu_auth_form_size_sanitize')) {
  function custausu_auth_form_size_sanitize($value): string {
    return is_string($value) && in_array($value, ['small', 'medium', 'big'], true) ? $value : 'medium';
  }
}

/**
 * Published CAS template pages from the *current blog*, including translated
 * siblings. Never use the ambiguous single-ID finder with an empty language:
 * it intentionally returns 0 when more than one language has that template.
 */
if (!function_exists('custausu_auth_customizer_preview_pages')) {
  function custausu_auth_customizer_preview_pages(): array {
    $pages = [];
    $labels = [
      'login' => __('Login', 'custom-auth-suite'),
      'register' => __('Registration', 'custom-auth-suite'),
      'lostpassword' => __('Password recovery', 'custom-auth-suite'),
      'lostpassword_confirm' => __('Password recovery confirmation', 'custom-auth-suite'),
    ];
    if (!function_exists('custausu_auth_page_template_candidate_ids')) { return []; }
    $site_host = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
    $site_port = wp_parse_url(home_url('/'), PHP_URL_PORT);
    foreach ($labels as $route => $label) {
      $found = [];
      foreach (custausu_auth_page_template_candidate_ids($route) as $raw_id) {
        $id = absint($raw_id);
        if ($id < 1 || get_post_status($id) !== 'publish') { continue; }
        $url = get_permalink($id);
        if (!is_string($url) || $url === '') { continue; }
        $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
        $port = wp_parse_url($url, PHP_URL_PORT);
        if (!$site_host || $host !== $site_host || $port !== $site_port) { continue; }
        if (!wp_validate_redirect($url, false)) { continue; }
        $lang = function_exists('custausu_auth_page_stored_language')
          ? sanitize_key((string) custausu_auth_page_stored_language($id)) : '';
        $found[] = ['id' => $id, 'route' => $route, 'lang' => $lang,
          'label' => $label, 'url' => $url];
      }
      // Prefer the site's default language, but offer every published variant.
      $preferred_lang = function_exists('pll_default_language')
        ? (string) pll_default_language('slug') : '';
      if ($preferred_lang === '') { $preferred_lang = substr((string) get_locale(), 0, 2); }
      usort($found, static function ($a, $b) use ($preferred_lang) {
        $ap = $a['lang'] === $preferred_lang ? 0 : 1;
        $bp = $b['lang'] === $preferred_lang ? 0 : 1;
        return $ap === $bp ? $a['id'] <=> $b['id'] : $ap <=> $bp;
      });
      foreach ($found as $page) {
        if (count($found) > 1) {
          $suffix = $page['lang'] !== '' ? strtoupper($page['lang']) : '#' . $page['id'];
          $page['label'] .= ' (' . $suffix . ')';
        }
        $pages[$route . ':' . $page['id']] = $page;
      }
    }
    return $pages;
  }
}

if (!function_exists('custausu_auth_customizer_link')) {
  function custausu_auth_customizer_link(): string {
    if (!current_user_can('edit_theme_options')) { return ''; }
    $pages = custausu_auth_customizer_preview_pages();
    if (!$pages) { return ''; }
    $first = reset($pages);
    return add_query_arg(['url' => $first['url'], 'autofocus' => ['panel' => 'custausu_auth_customizer']], admin_url('customize.php'));
  }
}

/**
 * A Core Customizer control with NO settings: selecting a preview page is a
 * navigation action, never a persisted CAS or theme option. No sidebar DOM
 * reparenting, absolute positioning or overriding Core panel markup.
 */
if (!function_exists('custausu_auth_customizer_register_preview_control_type')) {
  function custausu_auth_customizer_register_preview_control_type(): void {
    if (!class_exists('WP_Customize_Control') || class_exists('CUSTAUSU_Auth_Preview_Nav_Control')) { return; }
    class CUSTAUSU_Auth_Preview_Nav_Control extends WP_Customize_Control {
      public $type = 'custausu_auth_preview_nav';
      public function render_content(): void {
        $pages = function_exists('custausu_auth_customizer_preview_pages')
          ? custausu_auth_customizer_preview_pages() : [];
        echo '<label class="custausu-auth-preview-nav">';
        echo '<span class="customize-control-title">' . esc_html(__('CAS Auth Page preview', 'custom-auth-suite')) . '</span>';
        if (!$pages) {
          echo '<span class="description customize-control-description">'
            . esc_html(__('Preview the actual CAS Auth Pages before publishing changes.', 'custom-auth-suite')) . '</span>';
        } else {
          echo '<select class="widefat custausu-auth-preview-nav-select" aria-label="'
            . esc_attr(__('CAS Auth Page preview', 'custom-auth-suite')) . '">';
          foreach ($pages as $page) {
            echo '<option value="' . esc_url($page['url']) . '">'
              . esc_html($page['label']) . '</option>';
          }
          echo '</select>';
        }
        echo '</label>';
      }
    }
  }
}

/** Register navigation controls in each CAS section using only Core APIs. */
if (!function_exists('custausu_auth_customizer_add_preview_navigation')) {
  function custausu_auth_customizer_add_preview_navigation($manager): void {
    if (!($manager instanceof WP_Customize_Manager) || !current_user_can('edit_theme_options')) { return; }
    custausu_auth_customizer_register_preview_control_type();
    if (!class_exists('CUSTAUSU_Auth_Preview_Nav_Control')) { return; }
    $panel = $manager->get_panel('custausu_auth_customizer');
    if (!$panel) { return; }
    $manager->add_section('custausu_auth_preview_section', [
      'title' => __('CAS Auth Page preview', 'custom-auth-suite'),
      'panel' => 'custausu_auth_customizer',
      'priority' => 1,
      'capability' => 'edit_theme_options',
    ]);
    $sections = [
      'custausu_auth_preview_section',
      'custausu_auth_form_section',
      'custausu_auth_intro_section',
      'custausu_auth_palette_section',
      'custausu_auth_typography_section',
      'custausu_auth_background_section',
      'custausu_auth_gif_section',
    ];
    foreach ($sections as $section_id) {
      if (!$manager->get_section($section_id)) { continue; }
      $manager->add_control(new CUSTAUSU_Auth_Preview_Nav_Control(
        $manager, 'custausu_auth_nav_' . $section_id, [
          'section' => $section_id,
          'priority' => -100,
          'settings' => [], // absolutely no persistent Customizer setting
          'capability' => 'edit_theme_options',
        ]
      ));
    }
  }
}
// Priority 40: commercial Login GIF is registered at priority 30.
add_action('customize_register', 'custausu_auth_customizer_add_preview_navigation', 40);

if (!function_exists('custausu_auth_customizer_register')) {
  function custausu_auth_customizer_register($manager): void {
    if (!($manager instanceof WP_Customize_Manager) || !current_user_can('edit_theme_options')) { return; }
    $manager->add_panel('custausu_auth_customizer', [
      'title' => __('CAS Auth Customizer', 'custom-auth-suite'),
      'description' => __('Preview the actual CAS Auth Pages before publishing changes.', 'custom-auth-suite'),
      'priority' => 155,
      'capability' => 'edit_theme_options',
    ]);
    $manager->add_section('custausu_auth_form_section', [
      'title' => __('Form size', 'custom-auth-suite'),
      'panel' => 'custausu_auth_customizer',
      'priority' => 10,
    ]);
    $manager->add_setting('custausu_global_settings[auth_form_size]', [
      'type' => 'option', 'default' => 'medium',
      'sanitize_callback' => 'custausu_auth_form_size_sanitize',
      'transport' => 'refresh',
      'capability' => 'edit_theme_options',
    ]);
    $manager->add_control('custausu_global_settings[auth_form_size]', [
      'section' => 'custausu_auth_form_section',
      'label' => __('Form size', 'custom-auth-suite'),
      'type' => 'select',
      'choices' => [
        'small' => __('Small', 'custom-auth-suite'),
        'medium' => __('Medium', 'custom-auth-suite'),
        'big' => __('Big', 'custom-auth-suite'),
      ],
    ]);
    // Site-scoped effects, intentionally shared across languages; Core refresh
    // transport previews the unsaved option value in real Auth page templates.
    foreach ([
      'auth_form_animation_enabled' => __('Enable Auth form movement animation', 'custom-auth-suite'),
      'auth_form_shadow_enabled' => __('Enable Auth form box shadow', 'custom-auth-suite'),
    ] as $key => $label) {
      $id = 'custausu_global_settings[' . $key . ']';
      $manager->add_setting($id, [
        'type' => 'option', 'default' => 1,
        'sanitize_callback' => 'custausu_auth_form_effect_sanitize',
        'transport' => 'refresh', 'capability' => 'edit_theme_options',
      ]);
      $manager->add_control($id, [
        'section' => 'custausu_auth_form_section',
        'label' => $label, 'type' => 'checkbox',
      ]);
    }
    $manager->add_section('custausu_auth_intro_section', [
      'title' => __('Login introduction', 'custom-auth-suite'),
      'panel' => 'custausu_auth_customizer', 'priority' => 15,
    ]);
    foreach (custausu_auth_login_intro_languages() as $lang) {
      $key = 'custausu_global_settings[auth_login_intro_i18n][' . $lang . ']';
      $manager->add_setting($key, [
        'type' => 'option', 'default' => '',
        'sanitize_callback' => 'custausu_auth_login_intro_sanitize',
        'transport' => 'refresh', 'capability' => 'edit_theme_options',
      ]);
      $manager->add_control($key, [
        'section' => 'custausu_auth_intro_section',
        'label' => __('Login introduction', 'custom-auth-suite') . ' (' . strtoupper($lang) . ')',
        'description' => __('Custom text displayed below the Login title. Leave blank for the translated default.', 'custom-auth-suite'),
        'type' => 'textarea', 'input_attrs' => ['maxlength' => 800],
      ]);
    }
    $manager->add_section('custausu_auth_palette_section', [
      'title' => __('Colors and opacity', 'custom-auth-suite'),
      'panel' => 'custausu_auth_customizer', 'priority' => 20,
    ]);
    $colors = [
      'page_bg' => __('Page background', 'custom-auth-suite'),
      'box_bg' => __('Auth box background', 'custom-auth-suite'),
      'box_border' => __('Auth box border', 'custom-auth-suite'),
      'title_color' => __('Title color', 'custom-auth-suite'),
      'text_color' => __('Text color', 'custom-auth-suite'),
      'link_color' => __('Link color', 'custom-auth-suite'),
      'button_bg' => __('Button background', 'custom-auth-suite'),
      'button_text' => __('Button text', 'custom-auth-suite'),
      'input_border' => __('Input border', 'custom-auth-suite'),
    ];
    foreach ($colors as $key => $label) {
      $color_id = 'custausu_global_settings[auth_theme][' . $key . ']';
      $manager->add_setting($color_id, [
        'type' => 'option', 'default' => '',
        'sanitize_callback' => 'custausu_auth_customizer_sanitize_color',
        'transport' => 'refresh', 'capability' => 'edit_theme_options',
      ]);
      $manager->add_control(new WP_Customize_Color_Control($manager, $color_id, [
        'label' => $label, 'section' => 'custausu_auth_palette_section',
      ]));
      $alpha_id = 'custausu_global_settings[auth_theme_alpha][' . $key . ']';
      $manager->add_setting($alpha_id, [
        'type' => 'option', 'default' => 100,
        'sanitize_callback' => 'custausu_auth_customizer_sanitize_alpha',
        'transport' => 'refresh', 'capability' => 'edit_theme_options',
      ]);
      $manager->add_control($alpha_id, [
        'section' => 'custausu_auth_palette_section',
        'label' => sprintf( /* translators: %s: color setting name */ __('%s opacity', 'custom-auth-suite'), $label),
        'type' => 'range', 'input_attrs' => ['min' => 0, 'max' => 100, 'step' => 1],
      ]);
    }
    $manager->add_section('custausu_auth_typography_section', [
      'title' => __('Typography', 'custom-auth-suite'),
      'panel' => 'custausu_auth_customizer', 'priority' => 25,
    ]);
    $typography = [
      'title_font_size' => __('Title font size', 'custom-auth-suite'),
      'field_label_font_size' => __('Field label font size', 'custom-auth-suite'),
      'body_font_size' => __('Body font size', 'custom-auth-suite'),
      'button_font_size' => __('Button font size', 'custom-auth-suite'),
    ];
    foreach ($typography as $key => $label) {
      $id = 'custausu_global_settings[auth_theme][' . $key . ']';
      $manager->add_setting($id, [
        'type' => 'option', 'default' => '',
        'sanitize_callback' => 'custausu_auth_customizer_sanitize_font',
        'transport' => 'refresh', 'capability' => 'edit_theme_options',
      ]);
      $manager->add_control($id, [
        'section' => 'custausu_auth_typography_section',
        'label' => $label, 'type' => 'number',
        'description' => __('Leave empty to use the CAS default.', 'custom-auth-suite'),
        'input_attrs' => ['min' => 10, 'max' => 96, 'step' => 1],
      ]);
    }
    $manager->add_section('custausu_auth_background_section', [
      'title' => __('Background images', 'custom-auth-suite'),
      'panel' => 'custausu_auth_customizer', 'priority' => 30,
    ]);
    $pages = [
      'login' => __('Login', 'custom-auth-suite'),
      'register' => __('Registration', 'custom-auth-suite'),
      'lostpassword' => __('Password recovery', 'custom-auth-suite'),
      'lostpassword_confirm' => __('Password recovery confirmation', 'custom-auth-suite'),
    ];
    $display = [
      'size' => [
        'cover' => __('Cover', 'custom-auth-suite'),
        'contain' => __('Contain (whole image)', 'custom-auth-suite'),
        'auto' => __('Original size', 'custom-auth-suite'),
      ],
      'position' => [
        'center center' => __('Center', 'custom-auth-suite'),
        'center top' => __('Top center', 'custom-auth-suite'),
        'center bottom' => __('Bottom center', 'custom-auth-suite'),
        'left center' => __('Center left', 'custom-auth-suite'),
        'right center' => __('Center right', 'custom-auth-suite'),
        'left top' => __('Top left', 'custom-auth-suite'),
        'right top' => __('Top right', 'custom-auth-suite'),
        'left bottom' => __('Bottom left', 'custom-auth-suite'),
        'right bottom' => __('Bottom right', 'custom-auth-suite'),
      ],
      'repeat' => [
        'no-repeat' => __('Do not repeat', 'custom-auth-suite'),
        'repeat' => __('Repeat image', 'custom-auth-suite'),
        'repeat-x' => __('Repeat horizontally', 'custom-auth-suite'),
        'repeat-y' => __('Repeat vertically', 'custom-auth-suite'),
      ],
    ];
    foreach ($pages as $route => $label) {
      $base = 'custausu_global_settings[auth_background][routes][' . $route . ']';
      $id = $base . '[attachment_id]';
      $manager->add_setting($id, [
        'type' => 'option', 'default' => 0,
        'sanitize_callback' => 'custausu_auth_customizer_sanitize_attachment',
        'transport' => 'refresh', 'capability' => 'edit_theme_options',
      ]);
      $manager->add_control(new WP_Customize_Media_Control($manager, $id, [
        'section' => 'custausu_auth_background_section',
        'label' => $label, 'mime_type' => 'image',
      ]));
      foreach ($display as $field => $options) {
        $id = $base . '[display][' . $field . ']';
        $manager->add_setting($id, [
          'type' => 'option',
          'default' => custausu_auth_background_display_defaults()[$field],
          'sanitize_callback' => static function ($value) use ($options, $field) {
            $def = custausu_auth_background_display_defaults();
            return is_string($value) && array_key_exists($value, $options) ? $value : $def[$field];
          },
          'transport' => 'refresh', 'capability' => 'edit_theme_options',
        ]);
        $names = ['size' => __('Image size', 'custom-auth-suite'),
                  'position' => __('Image position', 'custom-auth-suite'),
                  'repeat' => __('Image repetition', 'custom-auth-suite')];
        $manager->add_control($id, [
          'section' => 'custausu_auth_background_section',
          'label' => $label . ' — ' . $names[$field],
          'type' => 'select', 'choices' => $options,
        ]);
      }
    }
  }
}
add_action('customize_register', 'custausu_auth_customizer_register', 20);

/** Plain-text Login introduction; no HTML, script or executable markup. */
if (!function_exists('custausu_auth_login_intro_sanitize')) {
  function custausu_auth_login_intro_sanitize($value): string {
    if (!is_string($value)) { return ''; }
    $clean = trim(sanitize_textarea_field($value));
    if (strlen($clean) > 800) {
      $clean = function_exists('mb_strcut')
        ? mb_strcut($clean, 0, 800, 'UTF-8')
        : substr($clean, 0, 800);
    }
    return $clean;
  }
}

if (!function_exists('custausu_auth_customizer_sanitize_color')) {
  function custausu_auth_customizer_sanitize_color($value): string {
    if (!is_string($value) || trim($value) === '') { return ''; }
    $hex = sanitize_hex_color($value);
    return is_string($hex) ? $hex : '';
  }
}
if (!function_exists('custausu_auth_customizer_sanitize_alpha')) {
  function custausu_auth_customizer_sanitize_alpha($value): int {
    if (!is_scalar($value) || !preg_match('/^(100|[0-9]{1,2})$/D', (string) $value)) { return 100; }
    return (int) $value;
  }
}
if (!function_exists('custausu_auth_customizer_sanitize_font')) {
  function custausu_auth_customizer_sanitize_font($value): string {
    if (!is_scalar($value) || trim((string) $value) === '') { return ''; }
    if (!preg_match('/^[0-9]{1,2}$/D', (string) $value)) { return ''; }
    $px = (int) $value;
    return $px >= 10 && $px <= 96 ? (string) $px : '';
  }
}
if (!function_exists('custausu_auth_customizer_sanitize_attachment')) {
  function custausu_auth_customizer_sanitize_attachment($value): int {
    if (!current_user_can('upload_files')) { return 0; }
    return function_exists('custausu_auth_background_image_id')
      ? custausu_auth_background_image_id($value) : 0;
  }
}

/** Switch the real CAS page in the native Customizer preview iframe. */
if (!function_exists('custausu_auth_customizer_controls')) {
  function custausu_auth_customizer_controls(): void {
    if (!current_user_can('edit_theme_options')) { return; }
    $pages = custausu_auth_customizer_preview_pages();
    $list = [];
    foreach ($pages as $page) {
      $list[] = ['route' => $page['route'], 'label' => $page['label'],
        'lang' => custausu_auth_login_intro_lang_key($page['lang'] ?? '') ?: custausu_auth_login_intro_default_lang(),
        'url' => esc_url_raw($page['url'])];
    }
    wp_register_script('custausu-auth-customizer-controls', false, ['customize-controls'], CUSTAUSU_VERSION, true);
    wp_enqueue_script('custausu-auth-customizer-controls');
    wp_add_inline_script('custausu-auth-customizer-controls',
      'window.custausuAuthPreviewPages = ' . wp_json_encode($list)
      . ';window.custausuAuthIntroLanguages = ' . wp_json_encode(custausu_auth_login_intro_languages())
      . ';window.custausuAuthIntroDefaultLang = ' . wp_json_encode(custausu_auth_login_intro_default_lang())
      . ';', 'before');
    // Navigation controls are native, unbound WP_Customize_Control instances.
    // Never insert/move/resize the Core sidebar, panel or section elements.
    $js = <<<'JS'
(function(){
  'use strict';
  if (!window.wp || !wp.customize || typeof wp.customize.bind !== 'function') { return; }
  var api = wp.customize;
  api.bind('ready', function(){
    var entries = Array.isArray(window.custausuAuthPreviewPages)
      ? window.custausuAuthPreviewPages : [];
    if (!entries.length || !api.previewer || !api.previewer.previewUrl) { return; }
    var selectedUrl = '';
    var recoveryUsed = false;
    var sectionIds = [
      'custausu_auth_preview_section', 'custausu_auth_form_section',
      'custausu_auth_intro_section', 'custausu_auth_palette_section',
      'custausu_auth_typography_section', 'custausu_auth_background_section',
      'custausu_auth_gif_section'
    ];
    function knownUrl(url) {
      return entries.some(function(entry){ return entry.url === url; });
    }
    function syncIntroLanguage(url) {
      var entry = entries.find(function(p){ return p.url === url; });
      if (!entry) { return; }
      var lang = entry.lang || '';
      // Toggle only CAS-owned controls. Never move or resize Core panels.
      var match = lang || (window.custausuAuthIntroDefaultLang || 'en');
      (window.custausuAuthIntroLanguages || []).forEach(function(code){
        var id = 'custausu_global_settings[auth_login_intro_i18n][' + code + ']';
        api.control(id, function(control) {
          if (control.container && typeof control.container.toggle === 'function') {
            control.container.toggle(code === match);
          }
        });
      });
    }
    function syncSelects(url) {
      if (!url) { return; }
      var nodes = document.querySelectorAll('.custausu-auth-preview-nav-select');
      for (var i=0; i<nodes.length; i++) { nodes[i].value = url; }
      syncIntroLanguage(url);
    }
    function currentActive() {
      var panel = api.panel('custausu_auth_customizer');
      if (panel && panel.expanded()) { return true; }
      return sectionIds.some(function(id){
        var section = api.section(id);
        return !!(section && section.expanded());
      });
    }
    function navigate(url) {
      if (!knownUrl(url)) { return; }
      selectedUrl = url;
      recoveryUsed = false;
      syncSelects(url);
      if (api.previewer.previewUrl.get() !== url) {
        api.previewer.previewUrl.set(url);
      }
    }
    function ensurePreview() {
      if (!currentActive()) { return; }
      var current = api.previewer.previewUrl.get();
      if (!selectedUrl) { selectedUrl = knownUrl(current) ? current : entries[0].url; }
      syncSelects(selectedUrl);
      if (current !== selectedUrl) { navigate(selectedUrl); }
    }
    document.addEventListener('change', function(event){
      var target = event.target;
      if (!target || !target.matches || !target.matches('.custausu-auth-preview-nav-select')) { return; }
      navigate(target.value);
    });
    api.panel('custausu_auth_customizer', function(panel){
      panel.expanded.bind(function(expanded){
        if (expanded) { ensurePreview(); }
      });
      sectionIds.forEach(function(id) {
        api.section(id, function(section) {
          section.expanded.bind(function(expanded) {
            if (expanded) { ensurePreview(); }
          });
        });
      });
      ensurePreview();
      api.bind('change', function(){ recoveryUsed = false; });
      api.previewer.bind('ready', function(data){
        if (!currentActive() || !selectedUrl) { return; }
        var actual = data && data.currentUrl ? data.currentUrl : api.previewer.previewUrl.get();
        if (actual === selectedUrl) {
          recoveryUsed = false;
          syncSelects(selectedUrl);
          return;
        }
        if (knownUrl(actual)) {
          selectedUrl = actual;
          recoveryUsed = false;
          syncSelects(actual);
          return;
        }
        if (!recoveryUsed) {
          recoveryUsed = true;
          syncSelects(selectedUrl);
          if (api.previewer.previewUrl.get() !== selectedUrl) {
            api.previewer.previewUrl.set(selectedUrl);
          }
        }
      });
    });
  });
})();
JS;
    wp_add_inline_script('custausu-auth-customizer-controls', $js);
  }
}
add_action('customize_controls_enqueue_scripts', 'custausu_auth_customizer_controls');

/** Never submit authentication forms from a Customizer preview iframe. */
if (!function_exists('custausu_auth_customizer_preview_safety')) {
  function custausu_auth_customizer_preview_safety(): void {
    if (!custausu_auth_customizer_preview_get()) { return; }
    wp_register_script('custausu-auth-customizer-preview', false, [], CUSTAUSU_VERSION, true);
    wp_enqueue_script('custausu-auth-customizer-preview');
    wp_add_inline_script('custausu-auth-customizer-preview', <<<'JS'
document.addEventListener('submit', function(event) {
  var form = event.target;
  if (form && form.closest && form.closest('.login-container,.register-container,.lostpassword-container,.reset-confirm-wrapper')) {
    event.preventDefault();
    event.stopImmediatePropagation();
  }
}, true);
JS);
  }
}
add_action('wp_enqueue_scripts', 'custausu_auth_customizer_preview_safety', 30);
