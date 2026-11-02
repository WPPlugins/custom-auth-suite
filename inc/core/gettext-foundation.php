<?php
/**
 * Native gettext foundation for Custom Auth Suite.
 *
 * P1-C0R is deliberately shared-only and WordPress.org-safe:
 * - one literal runtime text domain: custom-auth-suite;
 * - no manual textdomain loading in the Free package;
 * - no commercial catalog loader in this foundation step.
 *
 * The commercial loader will be introduced package-specifically only after
 * real CAS-owned catalogs exist and will remain physically absent from Free.
 */

if (!defined('ABSPATH')) {
  exit;
}

if (!function_exists('custausu_gettext_domain')) {
  function custausu_gettext_domain(): string {
    return 'custom-auth-suite';
  }
}

$custausu_commercial_gettext_loader = CUSTAUSU_PLUGIN_DIR . 'inc/modules/advanced/gettext-commercial.php';
if (is_readable($custausu_commercial_gettext_loader)) {
  require_once $custausu_commercial_gettext_loader;
}

/**
 * CAS R25 - DOMAIN-SCOPED GETTEXT CATALOG RECOVERY.
 *
 * WordPress applies the global `gettext` filter before `gettext_{$domain}`.
 * Some third-party translation filters turn a valid CAS catalog translation
 * back into the untranslated source. Restore ONLY that exact case using the
 * catalog that WordPress has already selected for the current locale.
 *
 * Free: uses ONLY WordPress.org language packs; no new loader or Polylang API.
 * Commercial: uses the existing CAS-owned catalog/loader; no locale override.
 * Never changes another text domain, intentional non-source translations,
 * untranslated strings, or English fallback. No global gettext filter.
 *
 * @param string $translation Result after the global gettext filters.
 * @param string $text        Source msgid.
 * @param string $domain      WordPress text domain.
 * @return string
 */
if (!function_exists('custausu_gettext_restore_catalog_translation')) {
    function custausu_gettext_restore_catalog_translation($translation, $text, $domain) {
        if (
            'custom-auth-suite' !== $domain
            || !is_string($translation)
            || !is_string($text)
            || '' === $text
            || $translation !== $text
            || !function_exists('get_translations_for_domain')
        ) {
            return $translation;
        }

        $catalog = get_translations_for_domain($domain);
        if (!is_object($catalog) || !is_callable(array($catalog, 'translate'))) {
            return $translation;
        }

        $raw = $catalog->translate($text);
        if (is_string($raw) && '' !== $raw && $raw !== $text) {
            return $raw;
        }
        return $translation;
    }
}
add_filter(
    'gettext_custom-auth-suite',
    'custausu_gettext_restore_catalog_translation',
    PHP_INT_MAX,
    3
);
