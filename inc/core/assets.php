<?php
if (!defined('ABSPATH')) exit;

/**
 * CAS Core Assets
 *
 * Central resolver for runtime visual assets.
 *
 * Rules:
 * - Free package uses internal SVG/data-URI fallbacks, not replaceable files.
 * - Advanced/Premium may use custom URLs from CAS Settings when the
 *   assets_customization feature is available.
 * - Runtime templates should call these helpers instead of reading raw settings.
 */

if (!function_exists('custausu_asset_key_map')) {
  function custausu_asset_key_map(): array {
    return [
      'spinner' => ['fallback' => ''],
      'login_gif' => ['fallback' => 'login_svg'],
      'check_gif' => ['fallback' => 'check_svg'],
      'email_logo' => ['fallback' => ''],
    ];
  }
}

if (!function_exists('custausu_asset_sanitize_key')) {
  function custausu_asset_sanitize_key(string $asset): string {
    $asset = sanitize_key($asset);
    $map = custausu_asset_key_map();

    return isset($map[$asset]) ? $asset : '';
  }
}

if (!function_exists('custausu_asset_customization_available')) {
  function custausu_asset_customization_available(): bool {
    return false;
  }
}

if (!function_exists('custausu_asset_svg_data_uri')) {
  function custausu_asset_svg_data_uri(string $svg): string {
    $svg = trim($svg);
    if ($svg === '') return '';

    return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
  }
}


if (!function_exists('custausu_asset_enqueued_stylesheet_link_html')) {
  function custausu_asset_enqueued_stylesheet_link_html(string $handle, string $relative_path): string {
    $handle = sanitize_key($handle);
    $relative_path = ltrim(str_replace('\\', '/', $relative_path), '/');

    if ($handle === '' || $relative_path === '' || str_contains($relative_path, '..')) {
      return '';
    }

    $path = CUSTAUSU_PLUGIN_DIR . $relative_path;

    if (!is_readable($path)) {
      return '';
    }

    wp_register_style(
      $handle,
      CUSTAUSU_PLUGIN_URL . $relative_path,
      [],
      (string) filemtime($path)
    );

    wp_enqueue_style($handle);

    ob_start();
    wp_print_styles($handle);
    return trim((string) ob_get_clean());
  }
}

if (!function_exists('custausu_asset_fallback_svg')) {
  function custausu_asset_fallback_svg(string $fallback): string {
    $fallback = sanitize_key($fallback);

    if ($fallback === 'check_svg') {
      return '<svg xmlns="http://www.w3.org/2000/svg" width="96" height="96" viewBox="0 0 96 96" role="img" aria-hidden="true">
        <circle cx="48" cy="48" r="42" fill="#e8f7ef"/>
        <circle cx="48" cy="48" r="34" fill="#2ea44f"/>
        <path d="M32 49.5l10.5 10.5L65 37.5" fill="none" stroke="#ffffff" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>';
    }

    if ($fallback === 'login_svg') {
      return '<svg version="1.1" id="Livello_2_1_" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px"
 y="0px" viewBox="0 0 117.1 126.9" enable-background="new 0 0 117.1 126.9" xml:space="preserve">
<path fill="#FFFFFF" stroke="#64328A" stroke-width="2" stroke-miterlimit="10" d="M93,76.2c-3.5-14.9-36.2-56.1-36.2-56.1S23.5,61.3,20.7,76.2c-4,21.4,10.3,32.1,36,32.1S97.9,97.4,93,76.2z"/>
<path fill="#64328A" d="M63.5,62.7c0.1-1.9-0.4-3.8-1.4-5.5c-1.1-1.8-2.9-3.1-5-3.5c-2.4-0.5-5,0.2-6.9,1.8c-2.5,2.1-4.2,4.9-5,8
c-0.2,0.7-0.2,1.4,0.2,2.1c0.1,0.3,0.4,0.4,0.7,0.4c0.2,0,0.3-0.2,0.3-0.3c0.1-0.2,0.2-0.4,0.3-0.6c0.5-1.2,1-2.4,1.5-3.6
c0.8-2,2.2-3.6,4-4.8c2.6-1.8,6.2-1.2,8,1.4c0.2,0.2,0.3,0.5,0.4,0.7c0.9,1.7,1.1,3.7,0.6,5.6c-0.5,2-1.3,3.9-2.3,5.7
c-2.2,3.9-5.5,7.1-9.5,9.1c-2.3,1.2-4.7,2.2-7.1,3.4c-3.4,1.6-6.4,4.1-8.7,7.1c-1.2,1.5-2.1,3.2-2.6,5.1c-0.2,0.6-0.2,1.3,0,1.9
c0.1,0.2,0.3,0.4,0.5,0.5c0.3,0.1,0.4-0.2,0.5-0.4l0.5-1.2c2.4-5.2,6.5-9.4,11.7-11.7c1.6-0.8,3.2-1.5,4.9-2.2
c2.7-1.2,5.1-2.9,7.2-4.9c2.4-2.4,4.4-5.3,5.7-8.5C62.9,66.5,63.4,64.6,63.5,62.7z M61.7,79.8c-0.6,0-1,0.1-1.4,0.1
c-1.9,0.2-3.8,0.8-5.5,1.7c-2.3,1.1-4.5,2.2-6.8,3.4c-2.6,1.2-5,2.8-7.2,4.7c-3.1,2.7-5.5,6.2-6.8,10.1c-0.2,0.4-0.1,0.9,0.3,1.1
c0,0,0,0,0.1,0c0.2,0.1,0.4,0.2,0.5,0.3c0.5,0.2,0.7,0.1,0.8-0.4c0.6-1.8,1.4-3.5,2.5-5.1c2-3,4.6-5.4,7.7-7.2
c3.3-2,6.8-3.6,10.2-5.2c3.7-1.8,8-1.8,11.8-0.1c3.8,1.7,7.1,4.3,9.5,7.6c1.4,1.8,2.6,3.8,3.6,5.8c0.1,0.3,0.3,0.6,0.7,0.5
s0.5-0.4,0.5-0.7c0.2-0.6,0.1-1.3-0.2-1.9c-0.8-1.9-1.9-3.7-3.3-5.3c-2.9-3.8-6.9-6.7-11.4-8.4C65.5,80.1,63.6,79.8,61.7,79.8z
 M58.6,62.4c0-0.2,0-0.5-0.1-0.8c-0.2-1.5-1.4-2.7-2.9-3c-1.4-0.2-2.8,0.3-3.7,1.5c-0.8,0.9-1.3,1.9-1.7,3c-0.6,1.8-1.4,3.5-2.5,5.1
c-0.6,0.8-0.6,0.9,0,1.7c0.1,0.1,0.1,0.2,0.2,0.2c0.4,0.5,0.6,0.5,1,0c1.2-1.5,2.1-3.2,2.8-5c0.4-1,0.8-2,1.3-2.9
c0.3-0.6,0.7-1,1.3-1.3c0.7-0.4,1.5-0.2,1.9,0.5c0.1,0.1,0.1,0.3,0.2,0.5c0.1,0.2,0.1,0.5,0.1,0.7c0,1.1-0.3,2.2-0.8,3.2
c-2.3,5.2-6.7,9.2-12,11c-2.6,0.8-5.1,2.1-7.3,3.7c-1.8,1.3-3.2,2.9-4.3,4.8c-0.3,0.5-0.5,1.1-0.6,1.6c0,0.2,0,0.4,0.2,0.5
c0.2,0,0.4,0,0.6-0.1c0.1,0,0.2-0.2,0.3-0.3l1.7-1.9c2.6-2.9,5.9-5,9.6-6.2c2-0.6,3.8-1.5,5.6-2.6c3.5-2.3,6.3-5.5,8.1-9.3
C58.1,65.6,58.6,64,58.6,62.4z M61.6,84.8c-1.7,0.1-3.3,0.5-4.8,1.3c-3,1.4-5.9,2.9-8.7,4.7c-2.4,1.5-4.6,3.3-6.4,5.5
c-1.3,1.7-2.4,3.6-3.1,5.6c-0.2,0.5-0.1,0.8,0.5,0.9c0.2,0.1,0.5,0.1,0.7,0.2c0.4,0.1,0.6,0,0.8-0.4c0.4-0.8,0.7-1.7,1.1-2.5
c1.7-3,4.1-5.4,7-7.2c2.8-1.8,5.7-3.3,8.7-4.7c1.4-0.7,2.8-1.1,4.3-1.2c2.6-0.1,5.1,0.7,7.1,2.3c2.6,2.1,4.8,4.6,6.3,7.6
c0.7,1.3,1.3,2.8,2,4.1c0.2,0.5,0.5,0.6,0.9,0.4c0.2-0.1,0.4-0.2,0.6-0.4c0.3-0.2,0.5-0.6,0.3-1l0,0c-0.9-2.2-2-4.4-3.4-6.3
c-1.5-2.3-3.4-4.3-5.5-6C67.6,85.7,64.7,84.8,61.6,84.8z M62.3,90c-1.4,0-2.8,0.4-4,1c-2.3,1.1-4.5,2.4-6.7,3.7
c-2.3,1.4-4.3,3.2-6,5.3c-0.7,1-1.4,2-2,3.1c-0.2,0.4-0.1,0.7,0.4,0.8c0.3,0.1,0.5,0.1,0.8,0.1c0.4,0.1,0.7-0.1,0.9-0.4
c1.1-2,2.6-3.8,4.4-5.2c2.5-1.9,5.2-3.6,8-5c0.9-0.5,1.9-0.9,2.8-1.1c2.9-0.8,5.9,0.9,6.6,3.8c0.1,0.5,0.2,1,0.2,1.4
c0,1.4-0.4,2.7-1.1,3.9c-0.5,0.8-1.1,1.6-1.7,2.4c-0.1,0.1-0.1,0.3-0.1,0.5c0,0.1,0.3,0.2,0.4,0.2c0.5,0,0.9-0.1,1.4-0.1
c0.4-0.1,0.8-0.3,1-0.7c0.3-0.6,0.7-1.1,1-1.7c0.9-1.7,1.3-3.7,1-5.7C69.1,92.7,66,90.1,62.3,90L62.3,90z M55.9,48.5
c-0.3,0-0.6,0-0.9,0c-2.3,0.2-4.6,1-6.5,2.4c-2.1,1.3-3.8,3.1-5,5.3c-0.5,0.8-0.6,1.7-0.4,2.5c0.1,0.2,0.2,0.4,0.4,0.5
c0.1,0,0.4-0.1,0.5-0.2s0.1-0.1,0.2-0.2c0.5-0.8,1.1-1.6,1.7-2.4c1.7-2.5,4.2-4.3,7-5.3c2.4-0.9,5.2-0.6,7.4,0.7
c1.9,1.2,3.5,2.9,4.4,4.9c0.8,1.6,1.4,3.3,2.2,5c0.4,0.8,0.8,1.5,1.2,2.3c0.2,0.3,0.5,0.4,0.7,0c0.4-0.8,0.5-1.7,0.2-2.5
c-0.4-1-0.8-2-1.2-3c-0.8-2.1-1.8-4-3.2-5.8C62.5,50,59.3,48.5,55.9,48.5z M60.9,75.8c-0.1,0.5,0.3,1,0.9,1.1
c0.8,0.1,1.7,0.2,2.5,0.4c3.2,0.6,6.2,1.7,9,3.3c2.9,1.8,5.5,4,7.6,6.7c0.1,0.2,0.3,0.4,0.5,0.6c0.1,0.1,0.3,0.1,0.5,0.1
c0.1,0,0.1-0.2,0.1-0.4c0-0.3-0.1-0.6-0.2-0.9c-0.6-1.6-1.6-3.1-2.9-4.3c-2.2-2.1-4.8-3.8-7.7-5c-2.1-0.9-4.4-1.6-6.7-2
c-0.8-0.2-1-0.5-0.6-1.3c0.4-0.8,0.8-1.5,1.2-2.3c0.6-1.2,1.2-2.3,1.8-3.5c0.1-0.3,0.1-0.6,0-0.8c-0.2-0.4-0.4-0.9-0.6-1.3
c-0.1-0.3-0.4-0.4-0.6-0.3c-0.2,0.1-0.3,0.2-0.3,0.4c-0.5,1.6-1.2,3.2-2.1,4.6c-0.7,1.3-1.4,2.5-2,3.8C61.1,75,61,75.4,60.9,75.8
L60.9,75.8z M56.3,43.8c-0.4,0-0.8,0-1.2,0c-2,0.2-3.9,0.7-5.7,1.6c-1.6,0.7-3,1.7-4.2,3c-0.5,0.5-0.8,1-1,1.7
c-0.1,0.3-0.1,0.5,0.1,0.7c0.2,0.2,0.5,0.2,0.8,0s0.5-0.4,0.8-0.6c1.4-1.1,2.9-2.1,4.5-2.9c2.5-1.2,5.2-1.6,8-1.2
c2.2,0.4,4.2,1.3,5.9,2.8c1.4,1.3,2.7,2.8,3.6,4.5c0.5,0.8,0.9,1.7,1.4,2.5c0.1,0.2,0.3,0.3,0.5,0.3s0.3-0.3,0.4-0.5
c0.1-0.3,0.1-0.5,0-0.8c-0.1-0.7-0.3-1.3-0.5-2c-0.7-1.8-1.8-3.4-3.2-4.8C63.6,45.4,60,43.8,56.3,43.8L56.3,43.8z M57.6,104.8
c0.6,0,1.2-0.1,1.8-0.4c1.4-0.8,2.7-1.9,3.8-3c0.7-0.7,1.2-1.5,1.6-2.4c0.5-1.4-0.2-2.9-1.5-3.4c-0.3-0.1-0.5-0.2-0.8-0.2
c-0.8-0.1-1.6,0.1-2.2,0.4c-1.1,0.6-2.2,1.1-3.2,1.8c-2.1,1.2-4.1,2.6-5.8,4.3c-0.6,0.6-1.2,1.3-1.7,2c-0.3,0.3-0.1,0.6,0.3,0.7
s0.7,0,1,0.1c0.4,0,0.7-0.2,1-0.4c0.4-0.5,0.9-1,1.4-1.4c2.2-1.9,4.6-3.5,7.2-4.8c0.4-0.2,0.8-0.4,1.2-0.5c0.3-0.2,0.8-0.1,1,0.2
c0.2,0.3,0.2,0.7,0,1c-0.4,0.5-0.8,1-1.3,1.5c-1.2,1-2.4,1.9-3.6,2.8c-0.4,0.3-0.9,0.7-1.2,1s-0.2,0.6,0.2,0.7
C57.1,104.7,57.3,104.8,57.6,104.8z M56.5,39.1c-1.8,0-3.7,0.3-5.4,1c-1.2,0.4-2.3,1.1-3.2,2c-0.4,0.4-0.5,0.8-0.3,1.1
s0.5,0.3,1,0.1c1.2-0.5,2.4-1,3.6-1.3c3-1,6.3-0.9,9.3,0.2c1.8,0.7,3.5,1.7,5,3c0.2,0.2,0.4,0.3,0.6,0.5c0.2,0.1,0.5,0.2,0.6,0
c0.1-0.2,0.2-0.4,0.1-0.6c-0.1-0.2-0.2-0.5-0.3-0.7c-0.6-0.9-1.3-1.6-2.1-2.2C62.8,40.2,59.7,39.1,56.5,39.1z M74.4,102.5
c-0.2-1.1-0.4-2.1-0.7-3c-0.1-0.4-0.3-0.8-0.6-1.1c-0.2-0.3-0.5-0.3-0.8-0.2c-0.1,0.1-0.2,0.2-0.2,0.4C72,98.9,72,99.2,72,99.5
c0,1.2-0.1,2.4-0.3,3.5c-0.1,0.4,0.1,0.6,0.5,0.5c0.6-0.1,1.1-0.3,1.7-0.5C74.1,103,74.2,102.7,74.4,102.5z"/>
</svg>';
    }

    return '';
  }
}

if (!function_exists('custausu_asset_fallback_url')) {
  function custausu_asset_fallback_url(string $asset): string {
    $asset = custausu_asset_sanitize_key($asset);
    if ($asset === '') return '';

    $map = custausu_asset_key_map();
    $fallback = (string)($map[$asset]['fallback'] ?? '');

    if ($fallback === '') {
      return '';
    }

    $svg = custausu_asset_fallback_svg($fallback);
    if ($svg === '') {
      return '';
    }

    return custausu_asset_svg_data_uri($svg);
  }
}

if (!function_exists('custausu_asset_custom_url')) {
  function custausu_asset_custom_url(string $asset): string {
    unset($asset);
    return '';
  }
}

if (!function_exists('custausu_asset_url')) {
  function custausu_asset_url(string $asset): string {
    $asset = custausu_asset_sanitize_key($asset);
    if ($asset === '') return '';

    $custom = custausu_asset_custom_url($asset);
    if ($custom !== '') {
      return $custom;
    }

    return custausu_asset_fallback_url($asset);
  }
}

if (!function_exists('custausu_asset_enabled')) {
  function custausu_asset_enabled(string $asset): bool {
    return custausu_asset_sanitize_key($asset) !== '';
  }
}

if (!function_exists('custausu_asset_should_render')) {
  function custausu_asset_should_render(string $asset): bool {
    $asset = custausu_asset_sanitize_key($asset);
    if ($asset === '') return false;

    if (!custausu_asset_enabled($asset)) {
      return false;
    }

    return custausu_asset_url($asset) !== '';
  }
}

if (!function_exists('custausu_asset_img_html')) {
  function custausu_asset_img_html(string $asset, array $attrs = []): string {
    if (!custausu_asset_should_render($asset)) {
      return '';
    }

    $src = custausu_asset_url($asset);
    if ($src === '') return '';

    $default_attrs = [
      'src'      => $src,
      'alt'      => '',
      'loading'  => 'lazy',
      'decoding' => 'async',
    ];

    $attrs = array_merge($default_attrs, $attrs);

    $html_attrs = [];

    foreach ($attrs as $name => $value) {
      $name = sanitize_key((string)$name);
      if ($name === '') continue;

      if ($value === null || $value === false) continue;

      if ($value === true) {
        $html_attrs[] = esc_attr($name);
        continue;
      }

      $html_attrs[] = esc_attr($name) . '="' . esc_attr((string)$value) . '"';
    }

    return '<img ' . implode(' ', $html_attrs) . '>';
  }
}

if (!function_exists('custausu_assets_debug_info')) {
  function custausu_assets_debug_info(): array {
    $out = [
      'customization_available' => false,
      'assets' => [],
    ];

    foreach (array_keys(custausu_asset_key_map()) as $asset) {
      $out['assets'][$asset] = [
        'enabled' => custausu_asset_enabled($asset),
        'custom_url' => '',
        'fallback_url' => custausu_asset_fallback_url($asset),
        'resolved_url' => custausu_asset_url($asset),
      ];
    }

    return $out;
  }
}

