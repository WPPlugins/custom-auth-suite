<?php
if (!defined('ABSPATH')) {
  exit;
}

/** Background image settings for the four CAS authentication page templates. */
if (!function_exists('custausu_auth_background_route_keys')) {
  function custausu_auth_background_route_keys(): array {
    return ['login', 'register', 'lostpassword', 'lostpassword_confirm'];
  }
}

if (!function_exists('custausu_auth_background_image_id')) {
  function custausu_auth_background_image_id($candidate): int {
    if (!is_int($candidate) && !is_string($candidate)) {
      return 0;
    }

    $raw_id = trim((string) $candidate);
    if (!preg_match('/^[1-9][0-9]*$/D', $raw_id)) {
      return 0;
    }

    $id = absint($raw_id);
    if ($id <= 0) {
      return 0;
    }

    $post = get_post($id);
    if (!$post instanceof WP_Post || $post->post_type !== 'attachment' || $post->post_status === 'trash') {
      return 0;
    }

    if (!wp_attachment_is_image($id)) {
      return 0;
    }

    $allowed_mimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/avif'];
    if (!in_array((string) get_post_mime_type($id), $allowed_mimes, true)) {
      return 0;
    }

    $url = wp_get_attachment_image_url($id, 'full');
    return is_string($url) && $url !== '' ? $id : 0;
  }
}

if (!function_exists('custausu_auth_background_display_defaults')) {
  function custausu_auth_background_display_defaults(): array {
    return ['size' => 'cover', 'position' => 'center center', 'repeat' => 'no-repeat'];
  }
}

if (!function_exists('custausu_auth_background_normalize_display')) {
  function custausu_auth_background_normalize_display($input): array {
    $raw = is_array($input) ? $input : [];
    $allowed = [
      'size' => ['cover', 'contain', 'auto'],
      'position' => ['center center', 'center top', 'center bottom', 'left center',
        'right center', 'left top', 'right top', 'left bottom', 'right bottom'],
      'repeat' => ['no-repeat', 'repeat', 'repeat-x', 'repeat-y'],
    ];
    $normalized = custausu_auth_background_display_defaults();
    foreach ($allowed as $key => $choices) {
      $candidate = $raw[$key] ?? null;
      if (is_string($candidate) && in_array($candidate, $choices, true)) {
        $normalized[$key] = $candidate;
      }
    }
    return $normalized;
  }
}

/** Each Auth page owns its image and display rules. No shared/inheritance schema. */
if (!function_exists('custausu_auth_background_normalize')) {
  function custausu_auth_background_normalize($input): array {
    $input = is_array($input) ? $input : [];
    $rows = isset($input['routes']) && is_array($input['routes']) ? $input['routes'] : [];
    $result = ['version' => 2, 'routes' => []];
    foreach (custausu_auth_background_route_keys() as $route) {
      $row = isset($rows[$route]) && is_array($rows[$route]) ? $rows[$route] : [];
      $result['routes'][$route] = [
        'attachment_id' => custausu_auth_background_image_id($row['attachment_id'] ?? 0),
        'display' => custausu_auth_background_normalize_display($row['display'] ?? []),
      ];
    }
    return $result;
  }
}

if (!function_exists('custausu_auth_background_resolve_image')) {
  function custausu_auth_background_resolve_image(string $route, ?array $settings = null): int {
    if (!in_array($route, custausu_auth_background_route_keys(), true)) {
      return 0;
    }
    if ($settings === null) {
      $saved = get_option('custausu_global_settings', []);
      $settings = is_array($saved) ? ($saved['auth_background'] ?? []) : [];
    }
    $normalized = custausu_auth_background_normalize($settings);
    return (int) $normalized['routes'][$route]['attachment_id'];
  }
}

if (!function_exists('custausu_auth_background_resolve_display')) {
  function custausu_auth_background_resolve_display(string $route, ?array $settings = null): array {
    if (!in_array($route, custausu_auth_background_route_keys(), true)) {
      return custausu_auth_background_display_defaults();
    }
    if ($settings === null) {
      $saved = get_option('custausu_global_settings', []);
      $settings = is_array($saved) ? ($saved['auth_background'] ?? []) : [];
    }
    $normalized = custausu_auth_background_normalize($settings);
    return $normalized['routes'][$route]['display'];
  }
}

if (!function_exists('custausu_auth_background_frontend_route')) {
  function custausu_auth_background_frontend_route(): string {
    if (!is_singular('page')) {
      return '';
    }
    $page_id = absint(get_queried_object_id());
    if ($page_id <= 0) {
      return '';
    }
    $template = (string) get_page_template_slug($page_id);
    $route = function_exists('custausu_auth_page_route_for_template')
      ? custausu_auth_page_route_for_template($template)
      : '';
    return in_array($route, custausu_auth_background_route_keys(), true) ? $route : '';
  }
}

if (!function_exists('custausu_auth_background_body_class')) {
  function custausu_auth_background_body_class(array $classes): array {
    if (custausu_auth_background_frontend_route() !== '') {
      $classes[] = 'custausu-auth-template';
    }
    return $classes;
  }
}
add_filter('body_class', 'custausu_auth_background_body_class');

if (!function_exists('custausu_auth_background_inline_css')) {
  function custausu_auth_background_inline_css(): string {
    $route = custausu_auth_background_frontend_route();
    if ($route === '') {
      return '';
    }

    $id = custausu_auth_background_resolve_image($route);
    if (!$id) {
      return '';
    }

    $url = wp_get_attachment_image_url($id, 'full');
    if (!is_string($url) || $url === '') {
      return '';
    }

    // Attachment-derived URL, escaped for URL output and CSS string interpolation.
    $url = esc_url_raw($url);
    if ($url === '') {
      return '';
    }
    // Escape for a double-quoted CSS URL rather than using JavaScript/JSON escapes.
    $url = str_replace(['\\', '"', "\r", "\n", '<', '>'], ['\\\\', '\"', '', '', '\\3C ', '\\3E '], $url);
    $quoted = '"' . $url . '"';

    $display = custausu_auth_background_resolve_display($route);
    // Exactly ONE painting surface per rendered shell. Block themes use
    // CAS's direct .wp-site-blocks shell. Kadence is a CLASSIC theme but
    // creates an opaque #wrapper.wp-site-blocks, obscuring body backgrounds.
    // Use that actual wrapper instead of painting both it and body.
    // Other classic themes paint the body only.
    $is_block_shell = function_exists('custausu_auth_template_uses_block_theme_shell')
      && custausu_auth_template_uses_block_theme_shell();
    if ($is_block_shell) {
      $scope = 'body.custausu-auth-template > .wp-site-blocks';
    } elseif (function_exists('get_template') && get_template() === 'kadence') {
      $scope = 'body.custausu-auth-template > #wrapper.wp-site-blocks';
    } else {
      $scope = 'body.custausu-auth-template';
    }
    // Anchor background size/position to the viewport rather than the height
    // of the Login/Register/Recovery form. Longer forms can still scroll.
    // On mobile, use scroll attachment to avoid browser fixed-bg bugs.
    $rule = $scope . '{' .
      'background-image:url(' . $quoted . ') !important;' .
      'background-position:' . $display['position'] . ' !important;' .
      'background-size:' . $display['size'] . ' !important;' .
      'background-repeat:' . $display['repeat'] . ' !important;' .
      'background-attachment:fixed !important;}';
    return $rule . '@media (max-width: 781px){' . $scope .
      '{background-attachment:scroll !important;}}';
  }
}

/** CSS emitted even without an image: form size is site-scoped. */
if (!function_exists('custausu_auth_form_size_css')) {
  function custausu_auth_form_size_css(): string {
    $option = get_option('custausu_global_settings', []);
    $option = is_array($option) ? $option : [];
    $size = function_exists('custausu_auth_form_size_sanitize')
      ? custausu_auth_form_size_sanitize($option['auth_form_size'] ?? 'medium') : 'medium';
    $presets = [
      'small' => [400, 20, 10, 10, 14, 36],
      'medium' => [460, 26, 13, 14, 16, 48],
      'big' => [520, 32, 16, 17, 18, 60],
    ];
    [$width, $pad, $inputpad, $gap, $font, $margin] = $presets[$size];
    $theme = isset($option['auth_theme']) && is_array($option['auth_theme']) ? $option['auth_theme'] : [];
    $body_font = isset($theme['body_font_size']) && is_numeric($theme['body_font_size'])
      ? max(10, min(96, (int) $theme['body_font_size'])) : $font;
    $button_font = isset($theme['button_font_size']) && is_numeric($theme['button_font_size'])
      ? max(10, min(96, (int) $theme['button_font_size'])) : $font;
    $scope = 'body.custausu-auth-template';
    $boxes = $scope . ' .login-container,' . $scope . ' .register-container,' .
      $scope . ' .lostpassword-container,' . $scope . ' .reset-confirm-wrapper';
    $inputs = $scope . ' .login-container input:not([type="checkbox"]),' .
      $scope . ' .register-container input:not([type="checkbox"]),' .
      $scope . ' .lostpassword-container input:not([type="checkbox"])';
    $buttons = $scope . ' .login-container button,' . $scope . ' .register-container button,' .
      $scope . ' .lostpassword-container button';
    return $boxes . '{box-sizing:border-box!important;width:min(calc(100% - 32px),' . $width . 'px)!important;max-width:' . $width . 'px!important;padding:' . $pad . 'px!important;margin-block:' . $margin . 'px!important;}' .
      $inputs . '{box-sizing:border-box!important;padding:' . $inputpad . 'px!important;margin-bottom:' . $gap . 'px!important;min-height:44px;font-size:' . $body_font . 'px;}' .
      $buttons . '{padding:' . $inputpad . 'px!important;min-height:44px;font-size:' . $button_font . 'px;}' .
      '@media(max-width:600px){' . $boxes . '{width:calc(100% - 24px)!important;padding:min(5vw,' . $pad . 'px)!important;}}';
  }
}

/** Two independent, site-scoped visual effects; disabled only by explicit 0. */
if (!function_exists('custausu_auth_form_effect_enabled')) {
  function custausu_auth_form_effect_enabled(string $key): bool {
    if (!in_array($key, ['auth_form_animation_enabled', 'auth_form_shadow_enabled'], true)) {
      return true;
    }
    $options = get_option('custausu_global_settings', []);
    $options = is_array($options) ? $options : [];
    if (!array_key_exists($key, $options)) { return true; }
    return !in_array($options[$key], [0, '0', false, 'false', ''], true);
  }
}

if (!function_exists('custausu_auth_form_effects_css')) {
  function custausu_auth_form_effects_css(bool $native_reset = false): string {
    $css = '';
    if (!$native_reset && !custausu_auth_form_effect_enabled('auth_form_animation_enabled')) {
      $css .= 'body.custausu-auth-template .custom-auth-anim{animation:none!important;}';
    }
    if (!custausu_auth_form_effect_enabled('auth_form_shadow_enabled')) {
      if ($native_reset) {
        // Native reset UI: only actual form boxes, not Core notices/messages.
        $css .= 'body.login.custausu-native-reset-skin #loginform,'
          . 'body.login.custausu-native-reset-skin #lostpasswordform,'
          . 'body.login.custausu-native-reset-skin #resetpassform{box-shadow:none!important;}';
      } else {
        $css .= 'body.custausu-auth-template .login-container,'
          . 'body.custausu-auth-template .register-container,'
          . 'body.custausu-auth-template .lostpassword-container,'
          . 'body.custausu-auth-template .reset-confirm-wrapper{box-shadow:none!important;}';
      }
    }
    return $css;
  }
}

/** Separate native-login stylesheet handle, scoped to the CAS native reset skin. */
if (!function_exists('custausu_auth_form_effects_native_enqueue')) {
  function custausu_auth_form_effects_native_enqueue(): void {
    $css = custausu_auth_form_effects_css(true);
    if ($css === '') { return; }
    wp_register_style('custausu-auth-form-effects-native', false, [], CUSTAUSU_VERSION);
    wp_enqueue_style('custausu-auth-form-effects-native');
    wp_add_inline_style('custausu-auth-form-effects-native', $css);
  }
}
add_action('login_enqueue_scripts', 'custausu_auth_form_effects_native_enqueue', 50);

if (!function_exists('custausu_auth_background_enqueue')) {
  function custausu_auth_background_enqueue(): void {
    if (custausu_auth_background_frontend_route() === '') { return; }
    $css = custausu_auth_background_inline_css() . custausu_auth_form_size_css() . custausu_auth_form_effects_css();

    // An inline-only handle avoids coupling backgrounds to a theme or template asset.
    wp_register_style('custausu-auth-background', false, [], CUSTAUSU_VERSION);
    wp_enqueue_style('custausu-auth-background');
    wp_add_inline_style('custausu-auth-background', $css);
  }
}
add_action('wp_enqueue_scripts', 'custausu_auth_background_enqueue', 20);
