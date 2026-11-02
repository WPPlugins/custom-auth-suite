<?php
/**
 * Custom Auth Suite – Access Control
 */

if (!defined('WPINC')) {
    die;
}
/**
 * Return the unique list of protected paths.
 * Source of truth: protected.paths
 * Compatibility: merge with routes.protected_paths when present.
 */
function custausu_get_protected_paths(): array {
    // Source of truth: protected.paths.
    $p = (array) custausu_config('protected.paths', []);

    // Compatibility with legacy keys.
    $a = (array) custausu_config('access.protected_paths', []);
    $b = (array) custausu_config('routes.protected_paths', []); // compat legacy

    $paths = array_merge($p, $a, $b);

    // Normalize strings, trim empty values, remove leading slashes, and de-duplicate.
    $out = [];
    foreach ($paths as $p) {
        if (!is_string($p)) continue;
        $p = trim($p);
        if ($p === '') continue;
        $p = trim($p, '/');
        if ($p === '') continue;
        $out[$p] = true;
    }

    return array_keys($out);
}

/**
 * Typed Protected Paths rules. The legacy prefix contract is evaluated separately.
 * Every comparison is current-blog, site-relative, and segment-boundary aware.
 */
function custausu_is_typed_protected_path(string $path): bool {
    $normalized = '/' . trim((string) wp_parse_url($path, PHP_URL_PATH), '/');
    if ($normalized !== '/') $normalized = rtrim($normalized, '/') . '/';
    $pages = (array) custausu_config('protected.page_ids', []);
    foreach ($pages as $ids) {
        foreach ((array)$ids as $id) {
            if (get_post_type((int)$id) !== 'page') continue;
            $url_path = (string) wp_parse_url((string)get_permalink((int)$id), PHP_URL_PATH);
            $home_path = (string) wp_parse_url(home_url('/'), PHP_URL_PATH);
            $home_prefix = '/' . trim($home_path, '/');
            if ($home_prefix !== '/' && strpos($url_path, $home_prefix . '/') === 0) {
                $url_path = substr($url_path, strlen($home_prefix));
            }
            $exact = '/' . trim($url_path, '/');
            if ($exact !== '/') $exact .= '/';
            if ($normalized === $exact) return true;
        }
    }
    $dirs = (array) custausu_config('protected.directory_paths', []);
    foreach ($dirs as $raw) {
        foreach (preg_split('/\R+/', (string)$raw) as $entry) {
            $dir = '/' . trim((string)$entry, '/') . '/';
            if ($dir === '//' || $dir === '/') continue;
            if ($normalized === $dir || strpos($normalized, $dir) === 0) return true;
        }
    }
    return false;
}

/**
 * Check whether a path is protected using exact or prefix matching.
 * $path may be absolute-style or relative-style, for example /it/page/ or it/page/.
 */
function custausu_is_protected_path(string $path, string $lang = ''): bool {
    $path_norm = '/' . ltrim($path, '/');
    $path_trim = rtrim($path_norm, '/');

    $protected = custausu_get_protected_paths();
    foreach ($protected as $p) {
        $p_norm = '/' . ltrim($p, '/');
        $p_trim = rtrim($p_norm, '/');
        if ($p_trim === '') continue;

        if ($path_trim === $p_trim) return true;
        if (strpos($path_trim, $p_trim . '/') === 0) return true;
    }

    return custausu_is_typed_protected_path($path);
}
add_action('template_redirect', function () {

    /* ========= GUARD ========= */

    if (
        is_admin() ||
        wp_doing_ajax() ||
        wp_doing_cron()
    ) {
        return;
    }

    // Exclude auth templates (login/register/lostpassword)
    if (function_exists('custausu_is_auth_template') && custausu_is_auth_template()) {
        return;
    }

        $request_uri = isset($_SERVER['REQUEST_URI'])
            ? esc_url_raw((string) wp_unslash($_SERVER['REQUEST_URI']))
            : '';
    if ($request_uri === '') return;

    // Plain request path without query string.
    $path = (string) wp_parse_url($request_uri, PHP_URL_PATH);
    $path = $path !== '' ? $path : '/';

    /*
     * Protected paths are stored site-relative.
     *
     * On a Multisite subdirectory site, REQUEST_URI includes the current
     * site's network prefix (for example /site2/private/), while the
     * configured protected path is relative to that site's home URL
     * (/private/). Remove only the current site's home-path prefix before
     * matching.
     *
     * Root installations and subdomain Multisite naturally have no
     * non-root home-path prefix, so their behavior remains unchanged.
     */
    $site_home_path = (string) wp_parse_url(home_url('/'), PHP_URL_PATH);
    $site_home_path = '/' . trim($site_home_path, '/');

    if ($site_home_path === '/') {
        $site_home_path = '';
    }

    $site_path = $path;

    if ($site_home_path !== '') {
        if ($site_path === $site_home_path) {
            $site_path = '/';
        } elseif (strpos($site_path, $site_home_path . '/') === 0) {
            $site_path = substr($site_path, strlen($site_home_path));
        }
    }

    if ($site_path === '' || $site_path[0] !== '/') {
        $site_path = '/' . ltrim($site_path, '/');
    }

    $uri = trim($site_path, '/');

    /*
     * Rebuild redirect_to from the site-relative request URI.
     * Re-wrapping the original network-visible REQUEST_URI with home_url()
     * would duplicate the subdirectory prefix on a subsite.
     */
    $site_request_uri = $site_path;

    $request_query = (string) wp_parse_url($request_uri, PHP_URL_QUERY);

    if ($request_query !== '') {
        $site_request_uri .= '?' . $request_query;
    }

    $protected = function_exists('custausu_get_protected_paths') ? custausu_get_protected_paths() : [];
    $typed_match = custausu_is_typed_protected_path($site_path);
    if (empty($protected) && !$typed_match) return;

    // Match against the normalized list using exact or prefix matching.
    $matched_root = '';
    foreach ($protected as $p) {
        $pp = trim((string)$p, '/');
        if ($pp === '') continue;

        if ($uri === $pp || strpos($uri, $pp . '/') === 0) {
            $matched_root = $pp;
            break;
        }
    }

    if ($matched_root === '' && $typed_match) $matched_root = 'typed';
    if ($matched_root === '') return;

    /*
     * WordPress Multisite authentication is network-wide, while
     * membership remains site-scoped. A shared authentication cookie
     * must not grant access to a protected path on another site.
     *
     * This gate intentionally runs only after the requested path has
     * matched a configured protected path, so unrelated frontend
     * requests remain unaffected.
     */
    if (is_user_logged_in()) {
        if (
            is_multisite()
            && !is_user_member_of_blog(
                get_current_user_id(),
                get_current_blog_id()
            )
        ) {
            if (function_exists('custausu_log')) {
                custausu_log(
                    'redirect',
                    'protected path denied for non-member network user',
                    [
                        'user_id' => get_current_user_id(),
                        'blog_id' => get_current_blog_id(),
                        'path'    => $path,
                    ],
                    'warn'
                );
            }

            wp_die(
                esc_html__(
                    'Permission denied',
                    'custom-auth-suite'
                ),
                esc_html__(
                    'Permission denied',
                    'custom-auth-suite'
                ),
                [
                    'response' => 403,
                ]
            );
        }

        return;
    }

    if (function_exists('custausu_log')) {
        custausu_log('redirect', 'protected path matched', [
            'request_uri'  => $request_uri,
            'path'         => $path,
            'uri'          => $uri,
            'matched_root' => $matched_root,
        ], 'info');
    }

    if (function_exists('custausu_safe_mode_is_enabled') && custausu_safe_mode_is_enabled()) {
        $redirect_to_target = home_url($site_request_uri);
        $dest = wp_login_url($redirect_to_target);

        if (function_exists('custausu_log')) {
            custausu_log('redirect', 'safe mode protected path fallback to wp-login.php', [
                'matched_root'       => $matched_root,
                'redirect_to_target' => $redirect_to_target,
                'dest'               => $dest,
                'source'             => function_exists('custausu_safe_mode_source') ? custausu_safe_mode_source() : 'unknown',
            ], 'warn');
        }

        wp_safe_redirect($dest);
        exit;
    }

    /* ========= LANGUAGE DETECTION ========= */
    $default = strtolower(trim((string) custausu_config('routes.policy.default_lang', 'en')));
    if ($default === '') $default = 'en';

    $lang = $default;

    // Prefer detection from the requested path prefix when available.
    if (function_exists('custausu_lang_from_path')) {
        $det = (string) custausu_lang_from_path($path);
        $det = strtolower(trim($det));
        if ($det !== '') $lang = $det;
    }

    if (function_exists('custausu_log')) {
        custausu_log('redirect', 'protected path language detected', [
            'path' => $path,
            'lang' => $lang,
        ], 'debug');
    }

    /* ========= LOGIN PAGE ========= */
    $login_url = function_exists('custausu_login_url_for_lang')
        ? custausu_login_url_for_lang($lang)
        : (
            function_exists('custausu_route_url')
              ? (string) custausu_route_url('login', $lang)
              : wp_login_url()
          );

    if (function_exists('custausu_log')) {
        custausu_log('redirect', 'login url resolved for protected path', [
            'lang'      => $lang,
            'login_url' => $login_url,
        ], 'debug');
    }

    /* ========= REDIRECT ========= */
    $redirect_to_target = home_url($site_request_uri);

    $dest = function_exists('custausu_login_url_with_redirect')
        ? custausu_login_url_with_redirect(
            $redirect_to_target,
            $lang
          )
        : (
            function_exists('custausu_url_with_redirect_to')
              ? custausu_url_with_redirect_to(
                  $login_url,
                  $redirect_to_target
                )
              : add_query_arg(
                  'redirect_to',
                  $redirect_to_target,
                  $login_url
                )
          );

    if (function_exists('custausu_log')) {
        custausu_log('redirect', 'redirect to login prepared', [
            'matched_root'       => $matched_root,
            'login_url'          => $login_url,
            'redirect_to_target' => $redirect_to_target,
            'dest'               => $dest,
        ], 'info');
    }

    wp_safe_redirect($dest);
    exit;

});