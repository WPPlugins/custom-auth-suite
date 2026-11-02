<?php
/**
 * Local i18n helper (delegates to translations.php / custausu_t()).
 * Keeps this file clean and scalable (EN/IT/FR/TR/SV...).
 */

if (!defined('ABSPATH')) {
  exit;
}

if (!function_exists('custausu__t')) {
  function custausu__t(string $s): string {
    return function_exists('custausu_t') ? (string) custausu_t($s) : $s;
  }
}

if (!function_exists('custausu__t_safe')) {
  function custausu__t_safe(string $s): string {
    if (function_exists('custausu__t')) return (string) custausu__t($s);
    if (function_exists('custausu_t'))  return (string) custausu_t($s);
    return $s;
  }
}

function custausu_home_url_for_lang(string $lang): string {
    unset($lang);
    $lang = function_exists('custausu_current_lang')
      ? (string) custausu_current_lang()
      : (string) custausu_config('routes.policy.default_lang', 'en');

    if (function_exists('custausu_config')) {
        $path = trim((string) custausu_config("routes.paths.$lang.home", ''));
        if ($path !== '') return home_url($path);
    }

    return home_url('/');
}

function custausu_user_lang(int $user_id, string $fallback = 'en'): string {
    $default = function_exists('custausu_current_lang')
      ? sanitize_key((string) custausu_current_lang())
      : sanitize_key((string) custausu_config('routes.policy.default_lang', 'en'));
    if (!in_array($default, ['en', 'it'], true)) $default = 'en';

    $stored = sanitize_key(strtolower(trim((string) get_user_meta($user_id, 'user_lang', true))));
    if ($stored === $default) return $stored;

    $fallback = sanitize_key(strtolower(trim($fallback)));
    return $fallback === $default ? $fallback : $default;
}

if (!function_exists('custausu_popup_lang_context')) {
  /**
   * Return the active page and user language context for popup payloads.
   *
   * @return array{current_lang:string,user_lang:string}
   */
  function custausu_popup_lang_context(): array {
  $current = function_exists('custausu_js_lang')
    ? strtolower(trim((string) custausu_js_lang()))
    : strtolower(trim((string) custausu_config('routes.policy.default_lang', 'en')));

  if ($current === '') $current = 'en';

  $user = '';
  if (is_user_logged_in()) {
    $user = custausu_user_lang((int) get_current_user_id(), $current);
  }

  return [
    'current_lang' => $current,
    'user_lang'    => $user,
  ];
  }
}

if (!function_exists('custausu_popup_js_cfg')) {
  function custausu_popup_js_cfg(string $current_lang, string $user_lang = ''): array {
    $i18n_enabled = function_exists('custausu_i18n_enabled')
      ? (bool) custausu_i18n_enabled()
      : false;

    $locale_switched = false;

    if (
      $i18n_enabled
      && function_exists('switch_to_locale')
      && function_exists('restore_previous_locale')
    ) {
      $runtime_lang = strtolower(trim($user_lang !== '' ? $user_lang : $current_lang));
      $runtime_lang = str_replace('-', '_', $runtime_lang);

      $target_locale = '';

      if ($runtime_lang === 'it' || strpos($runtime_lang, 'it_') === 0) {
        $target_locale = 'it_IT';
      } elseif ($runtime_lang === 'en' || strpos($runtime_lang, 'en_') === 0) {
        $target_locale = 'en_US';
      }

      if ($target_locale !== '') {
        $locale_switched = (bool) switch_to_locale($target_locale);
      }
    }

    $i18n = [
      'emailVerified' => wp_kses_post(
        __('✅ Thanks! Your email is now verified', 'custom-auth-suite')
      ),
      'registrationDone' => wp_kses_post(
        __('✅ Registration successful!<br />Check your inbox to confirm your account.', 'custom-auth-suite')
      ),
      'emailInvalid' => wp_kses_post(
        __('⚠️ This verification link is no longer valid.<br />Request a new link or use the link in the most recent confirmation email.', 'custom-auth-suite')
      ),
      'emailExpired' => wp_kses_post(
        __('⚠️ This verification link has expired.<br />Request a new link or use the link in the most recent confirmation email.', 'custom-auth-suite')
      ),
    ];

    if ($locale_switched) {
      restore_previous_locale();
    }

    return [
      'debug' => [
        'enabled'  => (bool) custausu_config('debug.enabled', false),
        'register' => (bool) custausu_config('debug.channels.register', false),
        'on'       => (bool) (custausu_config('debug.enabled', false) && custausu_config('debug.channels.register', false)),
      ],
      'lang' => $current_lang,
      'i18nEnabled' => $i18n_enabled,
      'userLang' => $user_lang,
      'i18n' => $i18n,
    ];
  }
}

// Evitiamo duplicazioni AUTH CF7
if (!function_exists('custausu_js_debug_flags')) {
  function custausu_js_debug_flags(string $channel): array {
    $enabled = (bool) custausu_config('debug.enabled', false);
    $chan    = (bool) custausu_config('debug.channels.' . $channel, false);

    return [
      'enabled' => $enabled,
      $channel  => $chan,
      'on'      => (bool) ($enabled && $chan),
    ];
  }
}

if (!function_exists('custausu_js_lang')) {
  function custausu_js_lang(): string {
    return function_exists('custausu_current_lang')
      ? (string) custausu_current_lang()
      : (string) custausu_config('routes.policy.default_lang', 'en');
  }
}