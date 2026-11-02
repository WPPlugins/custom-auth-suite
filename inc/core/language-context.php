<?php
if (!defined('ABSPATH')) {
  exit;
}

/**
 * Language and route namespace helpers.
 */

if (!function_exists('custausu_language_slug_from_locale')) {
  function custausu_language_slug_from_locale($locale): string {
    $locale = strtolower(trim((string)$locale));
    $locale = str_replace('-', '_', $locale);

    $parts = explode('_', $locale, 2);
    $slug = (string)($parts[0] ?? '');

    if (function_exists('sanitize_key')) {
      $slug = sanitize_key($slug);
    } else {
      $slug = preg_replace('/[^a-z0-9_-]/', '', $slug);
      $slug = is_string($slug) ? $slug : '';
    }

    return $slug;
  }
}

if (!function_exists('custausu_wordpress_site_language_slug')) {
  function custausu_wordpress_site_language_slug(): string {
    $locale = function_exists('get_option')
      ? (string)get_option('WPLANG', '')
      : '';

    if ($locale === '') {
      $locale = 'en_US';
    }

    $slug = custausu_language_slug_from_locale($locale);
    return $slug !== '' ? $slug : 'en';
  }
}

if (!function_exists('custausu_route_map_language_keys')) {
  function custausu_route_map_language_keys(array $settings): array {
    $languages = [];

    foreach (['routes_paths', 'routes_page_ids'] as $owner_key) {
      $map = isset($settings[$owner_key]) && is_array($settings[$owner_key])
        ? $settings[$owner_key]
        : [];

      foreach ($map as $raw_language => $route_values) {
        if (!is_array($route_values)) {
          continue;
        }

        $has_meaningful_route_data = false;

        foreach ($route_values as $route_value) {
          if ($owner_key === 'routes_page_ids') {
            if (is_numeric($route_value) && (int)$route_value > 0) {
              $has_meaningful_route_data = true;
              break;
            }

            continue;
          }

          if (is_scalar($route_value) && trim((string)$route_value) !== '') {
            $has_meaningful_route_data = true;
            break;
          }
        }

        if (!$has_meaningful_route_data) {
          continue;
        }

        if (function_exists('sanitize_key')) {
          $language = sanitize_key((string)$raw_language);
        } else {
          $language = preg_replace('/[^a-z0-9_-]/', '', strtolower((string)$raw_language));
          $language = is_string($language) ? $language : '';
        }

        if ($language !== '') {
          $languages[$language] = true;
        }
      }
    }

    return array_keys($languages);
  }
}

if (!function_exists('custausu_route_storage_language')) {
  function custausu_route_storage_language(array $settings, string $preferred = ''): string {
    if (function_exists('sanitize_key')) {
      $preferred = sanitize_key($preferred);
    } else {
      $preferred = preg_replace('/[^a-z0-9_-]/', '', strtolower($preferred));
      $preferred = is_string($preferred) ? $preferred : '';
    }

    if ($preferred === '') {
      $preferred = custausu_wordpress_site_language_slug();
    }

    $stored = isset($settings['routes_default_lang']) && is_scalar($settings['routes_default_lang'])
      ? (string)$settings['routes_default_lang']
      : '';

    if (function_exists('sanitize_key')) {
      $stored = sanitize_key($stored);
    } else {
      $stored = preg_replace('/[^a-z0-9_-]/', '', strtolower($stored));
      $stored = is_string($stored) ? $stored : '';
    }

    $map_languages = custausu_route_map_language_keys($settings);

    if (!$map_languages) {
      return $preferred !== '' ? $preferred : 'en';
    }

    if ($preferred !== '' && in_array($preferred, $map_languages, true)) {
      return $preferred;
    }

    if ($stored !== '' && in_array($stored, $map_languages, true)) {
      return $stored;
    }

    if (count($map_languages) === 1) {
      return (string)reset($map_languages);
    }

    return (string)reset($map_languages);
  }
}

if (!function_exists('custausu_route_language_context')) {
  function custausu_route_language_context(array $settings, string $effective = ''): array {
    $site_language = custausu_wordpress_site_language_slug();

    if (function_exists('sanitize_key')) {
      $effective = sanitize_key($effective);
    } else {
      $effective = preg_replace('/[^a-z0-9_-]/', '', strtolower($effective));
      $effective = is_string($effective) ? $effective : '';
    }

    if ($effective === '') {
      $effective = $site_language;
    }

    $persisted = isset($settings['routes_default_lang']) && is_scalar($settings['routes_default_lang'])
      ? (string)$settings['routes_default_lang']
      : '';

    if (function_exists('sanitize_key')) {
      $persisted = sanitize_key($persisted);
    } else {
      $persisted = preg_replace('/[^a-z0-9_-]/', '', strtolower($persisted));
      $persisted = is_string($persisted) ? $persisted : '';
    }

    $storage = custausu_route_storage_language($settings, $effective);

    return [
      'site_language'             => $site_language,
      'effective_language'        => $effective,
      'persisted_route_namespace' => $persisted,
      'route_storage_language'    => $storage,
      'route_map_languages'       => custausu_route_map_language_keys($settings),
      'stored_vs_site_mismatch'   => ($persisted !== '' && $persisted !== $site_language),
      'legacy_fallback_active'    => ($storage !== '' && $storage !== $site_language),
    ];
  }
}
