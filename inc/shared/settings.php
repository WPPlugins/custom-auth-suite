<?php
if (!defined('ABSPATH')) exit;

/**
 * CAS Settings helpers
 * Option: custausu_global_settings (array)
 */

function custausu_settings_get(): array {
  $opt = get_option('custausu_global_settings', []);
  return is_array($opt) ? $opt : [];
}

/**
 * Dot-path getter in settings array.
 * Example: custausu_setting('debug.channels.recaptcha', false)
 */
function custausu_setting(string $path, $default = null) {
  $opt = custausu_settings_get();
  $parts = explode('.', trim($path));
  $cur = $opt;
  foreach ($parts as $p) {
    if (!is_array($cur) || !array_key_exists($p, $cur)) return $default;
    $cur = $cur[$p];
  }
  return $cur;
}

/**
 * True when the user has saved settings, preventing unintended overrides.
 */
function custausu_has_saved_settings(): bool {
  $opt = custausu_settings_get();
  return !empty($opt) && is_array($opt);
}

