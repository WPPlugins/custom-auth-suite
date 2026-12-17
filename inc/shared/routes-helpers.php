<?php
if (!defined('ABSPATH')) exit;

if (!function_exists('custausu_default_route_language')) {
  function custausu_default_route_language(): string {
    $settings = get_option('custausu_global_settings', []);
    $settings = is_array($settings) ? $settings : [];

    $site_lang = function_exists('custausu_wordpress_site_language_slug')
      ? custausu_wordpress_site_language_slug()
      : 'en';

    return function_exists('custausu_route_storage_language')
      ? custausu_route_storage_language($settings, $site_lang)
      : $site_lang;
  }
}

if (!function_exists('custausu_route_url')) {
  function custausu_route_url(string $key, ?string $lang = null): string {
    unset($lang);
    $lang = custausu_default_route_language();

    $pid = (int) (function_exists('custausu_config') ? custausu_config("routes.page_ids.$lang.$key", 0) : 0);
    if ($pid > 0) {
      $url = get_permalink($pid);
      if (is_string($url) && $url !== '') {
        return $url;
      }
    }

    $path = (string) (function_exists('custausu_config') ? custausu_config("routes.paths.$lang.$key", '') : '');
    if ($path !== '') {
      return home_url($path);
    }

    return home_url('/');
  }
}

if (!function_exists('custausu_login_url_for_lang')) {
  /**
   * Resolve the CAS login page for the active Free language context.
   */
  function custausu_login_url_for_lang(?string $lang = null): string {
    if (
      function_exists('custausu_safe_mode_is_enabled')
      && custausu_safe_mode_is_enabled()
    ) {
      return wp_login_url();
    }

    unset($lang);
    $lang = custausu_default_route_language();

    $page_id = function_exists('custausu_config')
      ? (int) custausu_config("routes.page_ids.{$lang}.login", 0)
      : 0;

    if ($page_id > 0 && get_post_status($page_id) === 'publish') {
      $permalink = get_permalink($page_id);

      if (is_string($permalink) && $permalink !== '') {
        return $permalink;
      }
    }

    $path = function_exists('custausu_config')
      ? trim((string) custausu_config("routes.paths.{$lang}.login", ''))
      : '';

    if ($path !== '') {
      return home_url('/' . trim($path, '/') . '/');
    }

    return wp_login_url();
  }
}

if (!function_exists('custausu_login_url_with_redirect')) {
  /** Attach a post-login destination without double encoding. */
  function custausu_login_url_with_redirect(
    string $redirect_to,
    ?string $lang = null
  ): string {
    $redirect_to = esc_url_raw(trim($redirect_to));
    $login_url = custausu_login_url_for_lang($lang);

    if ($redirect_to === '') {
      return $login_url;
    }

    $native_path = (string) wp_parse_url(
      wp_login_url(),
      PHP_URL_PATH
    );

    $resolved_path = (string) wp_parse_url(
      $login_url,
      PHP_URL_PATH
    );

    if (
      $native_path !== ''
      && $resolved_path !== ''
      && rtrim($native_path, '/') === rtrim($resolved_path, '/')
    ) {
      return wp_login_url($redirect_to);
    }

    return (string) add_query_arg(
      'redirect_to',
      $redirect_to,
      $login_url
    );
  }
}

if (!function_exists('custausu_profile_login_url')) {
  /** Route profile calls-to-action through the CAS login skin. */
  function custausu_profile_login_url(
    ?string $lang = null
  ): string {
    return custausu_login_url_with_redirect(
      admin_url('profile.php'),
      $lang
    );
  }
}



// Shared redirect helper: independent of commercial language routing.
function custausu_redirect_to_normalize(string $redirect_to, string $lang, string $context = ''): string {
    $redirect_to = trim($redirect_to);
    if ($redirect_to === '') return '';

    // Site-specific override hook; default behavior is unchanged.
    $out = apply_filters('custausu_redirect_to_normalize', $redirect_to, $lang, $context);

    return is_string($out) ? $out : $redirect_to;
}


// Shared redirect helper: independent of commercial language routing.
function custausu_url_with_redirect_to(string $base_url, string $redirect_to = ''): string {
    $base_url = trim($base_url);
    if ($base_url === '' || $redirect_to === '') return $base_url;

    // Use rawurlencode to keep visible encoded separators such as %2F and %3A.
    $sep = (strpos($base_url, '?') === false) ? '?' : '&';
    return $base_url . $sep . 'redirect_to=' . rawurlencode($redirect_to);
}
