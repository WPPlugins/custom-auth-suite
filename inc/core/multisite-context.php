<?php
/**
 * Package-common WordPress Multisite diagnostics context.
 *
 * This owner is deliberately read-only and edition-neutral. It describes the
 * current WordPress site/network scope for Health Check, Doctor/cache guidance
 * and support reports. Detecting network activation does not imply that CAS
 * Network Activate lifecycle support is certified.
 */

if (!defined('ABSPATH')) {
  exit;
}

if (!function_exists('custausu_multisite_url_path_prefix')) {
  function custausu_multisite_url_path_prefix(string $url): string {
    $path = (string) wp_parse_url($url, PHP_URL_PATH);
    $path = '/' . trim($path, '/');

    if ($path === '/') {
      return '/';
    }

    return rtrim($path, '/') . '/';
  }
}

if (!function_exists('custausu_multisite_current_path_prefix')) {
  function custausu_multisite_current_path_prefix(): string {
    return custausu_multisite_url_path_prefix(home_url('/'));
  }
}

if (!function_exists('custausu_multisite_scope_current_site_path')) {
  function custausu_multisite_scope_current_site_path(string $value): string {
    $value = trim($value);

    if ($value === '') {
      return '';
    }

    $parts = wp_parse_url($value);

    if (!is_array($parts)) {
      return $value;
    }

    $current_host = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
    $value_host = strtolower((string) ($parts['host'] ?? ''));

    // An explicitly different host is not silently rewritten into this site.
    if ($value_host !== '' && $current_host !== '' && $value_host !== $current_host) {
      return $value;
    }

    $path = (string) ($parts['path'] ?? '');
    $query = (string) ($parts['query'] ?? '');

    if ($path === '') {
      $path = '/';
    }

    $path = '/' . ltrim($path, '/');
    $prefix = custausu_multisite_current_path_prefix();

    if ($prefix !== '/') {
      $prefix_without_trailing_slash = rtrim($prefix, '/');
      $already_scoped = (
        $path === $prefix_without_trailing_slash
        || strpos($path, $prefix) === 0
      );

      if (!$already_scoped) {
        $path = $prefix_without_trailing_slash . '/' . ltrim($path, '/');
      }
    }

    if ($query !== '') {
      return $path . '?' . $query;
    }

    return $path;
  }
}

if (!function_exists('custausu_multisite_plugin_file')) {
  function custausu_multisite_plugin_file(): string {
    if (defined('CUSTAUSU_PLUGIN_FILE') && function_exists('plugin_basename')) {
      return (string) plugin_basename(CUSTAUSU_PLUGIN_FILE);
    }

    if (defined('CUSTAUSU_PLUGIN_DIR')) {
      $dir = basename(rtrim((string) CUSTAUSU_PLUGIN_DIR, '/\\'));

      if ($dir !== '') {
        return $dir . '/custom-auth-suite.php';
      }
    }

    return 'custom-auth-suite/custom-auth-suite.php';
  }
}

if (!function_exists('custausu_multisite_activation_mode')) {
  function custausu_multisite_activation_mode(): string {
    if (!is_multisite()) {
      return 'single-site';
    }

    $plugin_file = custausu_multisite_plugin_file();
    $network_active = (array) get_site_option('active_sitewide_plugins', []);

    if ($plugin_file !== '' && isset($network_active[$plugin_file])) {
      return 'network';
    }

    $site_active = array_values(array_map(
      'strval',
      (array) get_option('active_plugins', [])
    ));

    if ($plugin_file !== '' && in_array($plugin_file, $site_active, true)) {
      return 'site';
    }

    return 'inactive';
  }
}


if (!function_exists('custausu_multisite_network_instance_id_option_name')) {
  function custausu_multisite_network_instance_id_option_name(): string {
    return 'custausu_license_network_instance_id';
  }
}

if (!function_exists('custausu_multisite_network_instance_id')) {
  function custausu_multisite_network_instance_id(): string {
    if (!function_exists('is_multisite') || !is_multisite()) {
      return '';
    }

    $key = custausu_multisite_network_instance_id_option_name();

    $id = get_site_option($key, '');
    $id = is_string($id) ? trim($id) : '';

    if ($id !== '' && preg_match('/^[a-f0-9-]{20,80}$/i', $id)) {
      return $id;
    }

    $generated = function_exists('wp_generate_uuid4')
      ? wp_generate_uuid4()
      : bin2hex(random_bytes(16));

    if (add_site_option($key, $generated)) {
      return $generated;
    }

    $id = get_site_option($key, '');
    $id = is_string($id) ? trim($id) : '';

    if ($id !== '' && preg_match('/^[a-f0-9-]{20,80}$/i', $id)) {
      return $id;
    }

    update_site_option($key, $generated);

    return $generated;
  }
}

if (!function_exists('custausu_multisite_context')) {
  function custausu_multisite_context(): array {
    global $wpdb;

    $enabled = is_multisite();
    $blog_id = function_exists('get_current_blog_id')
      ? (int) get_current_blog_id()
      : 1;

    $network_id = ($enabled && function_exists('get_current_network_id'))
      ? (int) get_current_network_id()
      : 0;

    $main_site_id = ($enabled && function_exists('get_main_site_id'))
      ? (int) get_main_site_id($network_id)
      : $blog_id;

    $is_main = $enabled
      ? (function_exists('is_main_site')
          ? (bool) is_main_site($blog_id, $network_id)
          : $blog_id === $main_site_id)
      : true;

    $current_home_url = home_url('/');
    $current_site_url = site_url('/');
    $network_home_url = ($enabled && function_exists('network_home_url'))
      ? network_home_url('/')
      : $current_home_url;

    $current_host = strtolower((string) wp_parse_url($current_home_url, PHP_URL_HOST));
    $network_host = strtolower((string) wp_parse_url($network_home_url, PHP_URL_HOST));

    $current_path = custausu_multisite_url_path_prefix($current_home_url);
    $network_path = custausu_multisite_url_path_prefix($network_home_url);

    $topology = 'single-site';

    if ($enabled) {
      $topology = (defined('SUBDOMAIN_INSTALL') && SUBDOMAIN_INSTALL)
        ? 'domain-based/subdomain'
        : 'path-based/subdirectory';
    }

    $route_namespace = '';
    $route_settings = get_option('custausu_global_settings', []);
    $route_settings = is_array($route_settings) ? $route_settings : [];

    if (function_exists('custausu_route_storage_language')) {
      $route_namespace = sanitize_key((string) custausu_route_storage_language(
        $route_settings,
        ''
      ));
    }

    if ($route_namespace === '') {
      $route_namespace = sanitize_key((string) ($route_settings['routes_default_lang'] ?? ''));
    }

    $table_prefix = isset($wpdb->prefix) ? (string) $wpdb->prefix : '';
    $base_prefix = isset($wpdb->base_prefix) ? (string) $wpdb->base_prefix : '';

    if (!$enabled) {
      $prefix_scope_status = 'single-site';
    } elseif ($is_main) {
      $prefix_scope_status = ($table_prefix === $base_prefix)
        ? 'main-site'
        : 'unexpected-main-prefix';
    } else {
      $prefix_scope_status = ($table_prefix !== '' && $table_prefix !== $base_prefix)
        ? 'current-blog'
        : 'unexpected-base-prefix';
    }

    $mapped_domain_advisory = 'none';

    if (
      $enabled
      && $topology === 'path-based/subdirectory'
      && $current_host !== ''
      && $network_host !== ''
      && $current_host !== $network_host
    ) {
      $mapped_domain_advisory = 'possible-domain-mapping';
    }

    return [
      'enabled' => $enabled,
      'topology' => $topology,
      'blog_id' => $blog_id,
      'network_id' => $network_id,
      'main_site_id' => $main_site_id,
      'is_main_site' => $is_main,
      'current_home_url' => $current_home_url,
      'current_site_url' => $current_site_url,
      'current_host' => $current_host,
      'current_path' => $current_path,
      'network_home_url' => $network_home_url,
      'network_host' => $network_host,
      'network_path' => $network_path,
      'activation_mode' => custausu_multisite_activation_mode(),
      'table_prefix' => $table_prefix,
      'base_prefix' => $base_prefix,
      'prefix_scope_status' => $prefix_scope_status,
      'mapped_domain_advisory' => $mapped_domain_advisory,
      'route_namespace' => $route_namespace,
      'locale' => function_exists('get_locale') ? (string) get_locale() : '',
    ];
  }
}
