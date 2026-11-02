<?php
if (!defined('ABSPATH')) exit;

if (!function_exists('custausu_admin_render_polylang_section')) {
  function custausu_admin_render_polylang_section(
    bool $polylang_active,
    bool $polylang_enabled,
    callable $T,
    callable $sw
  ): string {
    unset($polylang_active, $polylang_enabled, $sw);

    ob_start();

    echo '<div class="custausu-gated-section custausu-gated-section--preview">';
    echo '<div class="custausu-gated-section__note custausu-gated-section__note--preview">';
    echo '<div class="custausu-gated-section__badges">';
    echo '<span class="custausu-badge custausu-badge--preview">' . esc_html(__('Plan feature', 'custom-auth-suite')) . '</span>';
    echo '<span class="custausu-badge custausu-badge--advanced">' . esc_html(__('Advanced', 'custom-auth-suite')) . '</span>';
    echo '</div>';
    echo '<div class="custausu-gated-section__message">' . esc_html(__('Informational preview of the separately distributed Advanced and Premium packages. No Polylang integration is included in Free.', 'custom-auth-suite')) . '</div>';
    echo '</div>';
    echo '<div class="custausu-gated-section__content">';
    echo '<table id="custausu-section-polylang" class="widefat striped custausu-polylang-settings custausu-polylang-settings--preview">';
    echo '<thead class="custausu-head"><tr><th colspan="2" class="custausu-polylang__head-cell"><h2 class="custausu-polylang__title"><span class="dashicons dashicons-translation"></span> | Polylang</h2></th></tr></thead>';
    echo '<tbody><tr><th scope="row">' . esc_html(__('Integration', 'custom-auth-suite')) . '</th><td>';
    echo '<label class="custausu-polylang__label custausu-polylang__label--disabled"><input type="checkbox" value="1" disabled aria-disabled="true"> ' . esc_html(__('Enable Polylang integration', 'custom-auth-suite')) . '</label>';
    echo '<p class="description">' . esc_html(__('Polylang integration is available in Advanced and Premium. This Free section is a non-interactive product preview.', 'custom-auth-suite')) . '</p>';
    echo '</td></tr></tbody></table>';
    echo '</div></div>';

    return (string)ob_get_clean();
  }
}

if (!function_exists('custausu_admin_render_cas_communications_section')) {
  function custausu_admin_render_cas_communications_section(
    callable $T,
    callable $sw
  ): string {
    $rm_preferences = get_option('custausu_remote_messages_client_preferences', []);
    $rm_preferences = is_array($rm_preferences) ? $rm_preferences : [];

    $rm_messages_enabled = array_key_exists('custausu_rm_messages_enabled', $rm_preferences)
      ? !empty($rm_preferences['custausu_rm_messages_enabled'])
      : false;

    $rm_analytics_enabled = array_key_exists('custausu_rm_analytics_enabled', $rm_preferences)
      ? !empty($rm_preferences['custausu_rm_analytics_enabled'])
      : false;

    $doctor_assisted_support_enabled = function_exists('custausu_admin_doctor_assisted_support_enabled')
      ? custausu_admin_doctor_assisted_support_enabled()
      : false;

    $doctor_support_status_label = $doctor_assisted_support_enabled
      ? __('ENABLED', 'custom-auth-suite')
      : __('OFF by default', 'custom-auth-suite');

    $doctor_support_status_class = $doctor_assisted_support_enabled
      ? 'is-enabled'
      : 'is-disabled';

    $rm_status_label = $rm_messages_enabled
      ? __('ENABLED', 'custom-auth-suite')
      : __('OFF by default', 'custom-auth-suite');
    $rm_status_class = $rm_messages_enabled ? 'is-enabled' : 'is-disabled';

    $public_free = function_exists('custausu_is_public_build') && custausu_is_public_build();

    $rm_scope_copy = $public_free
      ? __('Enable this only if you want CAS to request operational notices about security, compatibility, maintenance, documentation and support from Custom Auth Suite services. Commercial upgrade cards in Upgrade CAS are bundled locally and are not supplied by this service.', 'custom-auth-suite')
      : __('Enable this only if you want CAS to request compatibility, support, documentation and product notices from Custom Auth Suite services.', 'custom-auth-suite');

    $rm_analytics_copy = $public_free
      ? __('Optionally share aggregated interaction events for operational remote messages, such as impressions, dismissals and CTA clicks, to improve message relevance. The two local Advanced/Premium cards in Upgrade CAS never send impression, CTA-click or dismiss events to CAS RM. The collected remote-message data is anonymous, aggregated and global: it does not track the website where Custom Auth Suite™ is installed.', 'custom-auth-suite')
      : __('Optionally share aggregated interaction events such as impressions, dismissals and CTA clicks to help improve message relevance. The collected data is anonymous, aggregated and global: it does not track the website where Custom Auth Suite™ is installed and is not required to receive Remote Admin Messages.', 'custom-auth-suite');

    ob_start();

    echo '<table id="custausu-section-custausu-communications" class="widefat striped custausu-section-custausu-communications">';
    echo '<thead class="custausu-head"><tr><th colspan="2" class="custausu-communications__head-cell"><h2 class="custausu-communications__title"><span class="dashicons dashicons-megaphone"></span> | ' . esc_html(__('CAS communications and privacy', 'custom-auth-suite')) . '</h2></th></tr></thead>';
    echo '<tbody>';

    echo '<tr><th scope="row">' . esc_html(__('Remote Admin Messages', 'custom-auth-suite')) . '</th><td>';
    echo '<p>' . esc_html(__('Client channel:', 'custom-auth-suite')) . ' <span class="custausu-rm-client-status-badge ' . esc_attr($rm_status_class) . '">' . esc_html($rm_status_label) . '</span></p>';
    echo '<p class="description custausu-communications__description">' . esc_html(__('Remote Admin Messages are optional JSON administrative notices from customauthsuite.com. They are disabled by default and require explicit admin enablement. No remote JavaScript or arbitrary HTML is executed.', 'custom-auth-suite')) . '</p>';
    echo '<p class="description custausu-communications__description">' . esc_html($rm_scope_copy) . '</p>';
    echo '<input type="hidden" name="custausu_global_settings[custausu_rm_messages_enabled]" value="0">';
    $sw('custausu_global_settings[custausu_rm_messages_enabled]', (bool) $rm_messages_enabled, __('Enable Remote Admin Messages', 'custom-auth-suite'), false);
    echo '</td></tr>';

    echo '<tr><th scope="row">' . esc_html(__('Privacy-safe Interaction Analytics', 'custom-auth-suite')) . '</th><td>';
    echo '<p class="description custausu-communications__description">' . esc_html($rm_analytics_copy) . '</p>';
    echo '<input type="hidden" name="custausu_global_settings[custausu_rm_analytics_enabled]" value="0">';
    $sw('custausu_global_settings[custausu_rm_analytics_enabled]', (bool) $rm_analytics_enabled, __('Enable privacy-safe interaction analytics', 'custom-auth-suite'), false);
    echo '</td></tr>';

    echo '<tr><th scope="row">' . esc_html(__('Assisted Doctor Support', 'custom-auth-suite')) . '</th><td>';
    echo '<p>' . esc_html(__('Support handoff:', 'custom-auth-suite')) . ' <span class="custausu-rm-client-status-badge ' . esc_attr($doctor_support_status_class) . '">' . esc_html($doctor_support_status_label) . '</span></p>';
    echo '<p class="description custausu-communications__description">' . esc_html(__('Disabled by default. When enabled, CAS prepares a short-lived, redacted Doctor Report handoff for the “Open support request” action. customauthsuite.com retrieves it only after the administrator clicks that action, allowing the support form to be prefilled and the report attached automatically.', 'custom-auth-suite')) . '</p>';
    echo '<p class="description custausu-communications__description">' . esc_html(__('The report may contain site URLs, WordPress/PHP versions, theme and plugin inventory, CAS configuration summaries, compatibility checks and redacted support references. It does not intentionally include raw passwords, complete license keys, cookies, private tokens or authentication secrets. Turning this setting off immediately revokes all existing handoffs. Local Doctor checks and manual JSON/HTML downloads remain available.', 'custom-auth-suite')) . '</p>';
    $sw(
      'custausu_global_settings[custausu_doctor_assisted_support_enabled]',
      (bool) $doctor_assisted_support_enabled,
      __('Enable Assisted Doctor Support', 'custom-auth-suite'),
      false
    );
    echo '</td></tr>';

    echo '</tbody></table>';

    return (string) ob_get_clean();
  }
}


if (!function_exists('custausu_admin_render_debug_section')) {
  function custausu_admin_render_debug_section(
    array $opt,
    bool $debug_enabled,
    callable $T,
    callable $sw
  ): string {
    unset($opt, $debug_enabled, $sw);

    $preview_switch = static function(string $label, bool $small = false): void {
      $class = 'custausu-switch' . ($small ? ' custausu-switch--sm' : '');
      echo '<label class="' . esc_attr($class) . '">';
      echo '<input type="checkbox" disabled aria-disabled="true">';
      echo '<span class="custausu-slider" aria-hidden="true"></span>';
      echo '<span class="custausu-label">' . esc_html($label) . '</span>';
      echo '</label>';
    };

    ob_start();

    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Internal admin gate renderer returns controlled admin HTML.
    echo wp_kses( custausu_admin_gate_wrap_start('advanced_debug_tools', $T), custausu_admin_allowed_output_html() );
    echo '<table class="widefat striped custausu-debug-tools custausu-debug-tools--preview">';
    echo '<thead class="custausu-head"><tr><th colspan="2" class="custausu-debug-tools__head-cell"><h2 class="custausu-debug-tools__title"><span class="dashicons dashicons-admin-tools"></span> | Debug</h2></th></tr></thead>';
    echo '<tbody>';

    echo '<tr><th scope="row">' . esc_html(__('Enable CAS Debug', 'custom-auth-suite')) . '</th><td>';
    $preview_switch(__('When enabled, CAS writes debug logs and can print extra console messages.', 'custom-auth-suite'));
    echo '</td></tr>';

    echo '<tr><th scope="row">' . esc_html(__('Log levels', 'custom-auth-suite')) . '</th><td>';
    echo '<fieldset class="custausu-debug-deps" disabled aria-disabled="true">';
    echo '<div class="custausu-debug-tools__options">';
    foreach (['error', 'warn', 'info'] as $level) {
      $preview_switch($level, true);
    }
    echo '</div>';
    echo '<p class="description">' . esc_html(__('Choose which severities are written to log files.', 'custom-auth-suite')) . '</p>';
    echo '</fieldset>';
    echo '</td></tr>';

    echo '<tr><th scope="row">' . esc_html(__('Feature channels', 'custom-auth-suite')) . '</th><td>';
    echo '<fieldset class="custausu-debug-deps" disabled aria-disabled="true">';
    echo '<div class="custausu-debug-tools__verbose-toggle">';
    $preview_switch(__('Verbose debug per feature (enables channels below)', 'custom-auth-suite'));
    echo '</div>';
    echo '<fieldset class="custausu-debug-channels" disabled aria-disabled="true">';
    echo '<div class="custausu-debug-tools__options">';
    foreach (['lostpassword', 'recaptcha', 'passkey', 'login', 'register', 'webauthn', 'email', 'redirect'] as $channel) {
      $preview_switch($channel, true);
    }
    echo '</div>';
    echo '</fieldset>';
    echo '<p class="description">' . esc_html(__('Channels filter ONLY verbose [DEBUG] logs. Enable verbose to use them.', 'custom-auth-suite')) . '</p>';
    echo '</fieldset>';
    echo '</td></tr>';

    echo '</tbody></table>';
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Internal admin gate renderer returns controlled admin HTML.
    echo wp_kses( custausu_admin_gate_wrap_end(), custausu_admin_allowed_output_html() );

    return (string) ob_get_clean();
  }
}

if (!function_exists('custausu_admin_render_protected_paths_section')) {
  function custausu_admin_render_protected_paths_section(
    callable $T,
    array $opt,
    callable $get_field_box_class,
    callable $get_field_note_html,
    bool $polylang_active = false,
    bool $polylang_enabled = false
  ): string {
    $protected = (string)($opt['protected_paths'] ?? '');

    ob_start();

    echo '<table id="custausu-section-protected-paths" class="widefat striped custausu-protected-paths">';
    echo '<thead class="custausu-head"><tr><th colspan="2" class="custausu-protected-paths__head-cell"><h2 class="custausu-protected-paths__title"><span class="dashicons dashicons-lock"></span> | '.esc_html(__('Protected Paths', 'custom-auth-suite')).'</h2></th></tr></thead>';
    echo '<tbody><tr><th scope="row">'.esc_html(__('Protected content', 'custom-auth-suite')).'</th><td>';
    echo '<div class="'.esc_attr($get_field_box_class('protected_paths')).'" data-custausu-field="protected_paths">';
    $site_lang = function_exists('custausu_admin_settings_site_slug')
      ? custausu_admin_settings_site_slug()
      : sanitize_key(substr((string) get_locale(), 0, 2));
    if ($site_lang === '') $site_lang = 'en';

    // Free always uses native WordPress pages in a single site-language section.
    // Only commercial editions with an enabled, configured language taxonomy
    // partition pages by their actual WordPress term assignments (Polylang data).
    // The admin caller already knows whether Polylang integration is enabled.
    // Do not infer commercial/free edition from a test-only constant: the real
    // package does not necessarily define it. Free is always site-language-only.
    $is_free_package = function_exists('custausu_is_public_build') && custausu_is_public_build();
    $has_languages = !$is_free_package && $polylang_active && $polylang_enabled
      && taxonomy_exists('language');
    $terms = $has_languages
      ? get_terms(['taxonomy' => 'language', 'hide_empty' => false, 'fields' => 'slugs'])
      : [];
    if (is_wp_error($terms)) $terms = [];
    $langs = $has_languages ? (array) $terms : [$site_lang];
    $langs = array_values(array_unique(array_filter(array_map('sanitize_key', $langs))));
    if (!$langs) {
      $langs = [$site_lang];
      $has_languages = false;
    }

    // R7: reuse the same Health/Wizard collision authority; style only the
    // individual saved rule responsible for a collision (never all pages).
    $protected_collisions = [];
    if (function_exists('custausu_admin_health_check_detect_protected_auth_collisions')) {
      foreach ((array) custausu_admin_health_check_detect_protected_auth_collisions($opt) as $collision) {
        $collision_path = (string) ($collision['protected_path'] ?? '');
        if (function_exists('custausu_admin_health_check_normalize_path')) {
          $collision_path = custausu_admin_health_check_normalize_path($collision_path);
        }
        if ($collision_path !== '') $protected_collisions[$collision_path] = true;
      }
    }

    $stored_pages = isset($opt['protected_page_ids']) && is_array($opt['protected_page_ids'])
      ? $opt['protected_page_ids'] : [];
    $stored_dirs = isset($opt['protected_directory_paths']) && is_array($opt['protected_directory_paths'])
      ? $opt['protected_directory_paths'] : [];

    foreach ($langs as $lang) {
      $lang_label = strtoupper($lang);
      // Keep WordPress query filters enabled. The configured-language query
      // selects its own language; has_term() below verifies actual assignment.
      $q = ['post_type'=>'page', 'post_status'=>['publish','private','draft','pending','future'],
        'posts_per_page'=>-1, 'orderby'=>'title', 'order'=>'ASC', 'suppress_filters'=>false];
      if ($has_languages) {
        $q['lang'] = $lang;
      }
      $page_ids = array_map('intval', (array) ($stored_pages[$lang] ?? []));
      $page_records = [];
      $page_rule_paths = [];
      foreach ((array) get_posts($q) as $page) {
        $id = (int) $page->ID;
        if ($has_languages && !has_term($lang, 'language', $id)) continue;
        $path = (string) wp_parse_url((string) get_permalink($id), PHP_URL_PATH);
        $title = trim((string) get_the_title($id));
        $page_records[$id] = ($title !== '' ? $title : __('(no title)', 'custom-auth-suite')) . ' — ' . $path;
        $rule_path = function_exists('custausu_admin_health_check_site_relative_permalink_path')
          ? custausu_admin_health_check_site_relative_permalink_path(get_permalink($id))
          : $path;
        $page_rule_paths[$id] = function_exists('custausu_admin_health_check_normalize_path')
          ? custausu_admin_health_check_normalize_path($rule_path)
          : $rule_path;
      }
      // An empty Polylang language is not rendered, unless it already owns a
      // saved rule that must remain inspectable and editable.
      $has_stored = !empty($stored_pages[$lang]) || trim((string) ($stored_dirs[$lang] ?? '')) !== '';
      if ($has_languages && !$page_records && !$has_stored) continue;
      echo '<details class="custausu-protected-paths__language" data-lang="' . esc_attr($lang) . '" style="margin:10px 0;border:1px solid #dcdcde;border-radius:8px">';
      echo '<summary style="cursor:pointer;padding:14px 16px"><strong>' . esc_html($lang_label) . '</strong> &nbsp; '
        . esc_html__('Pages and directories', 'custom-auth-suite') . '</summary>';
      echo '<div style="padding:0 16px 14px">';
      echo '<p style="margin-top:0"><label for="custausu-protected-page-' . esc_attr($lang) . '"><strong>'
        . esc_html__('WordPress pages — protect exact URL', 'custom-auth-suite') . '</strong></label></p>';
      // Always submit a language marker, including after removing its last page.
      echo '<input type="hidden" name="custausu_global_settings[protected_page_ids][' . esc_attr($lang) . '][_present]" value="1">';
      echo '<div class="custausu-protected-paths__page-selector" style="max-width:640px">';
      /* translators: %s: language code used in the protected-page search label. */
      $search_pages_aria = sprintf(__('Search pages in %s', 'custom-auth-suite'), $lang_label);
      echo '<input type="search" data-role="protected-page-search" class="regular-text" autocomplete="off"'
        . ' aria-label="' . esc_attr($search_pages_aria) . '"'
        . ' placeholder="' . esc_attr__('Search pages or URL paths…', 'custom-auth-suite') . '"'
        . ' style="display:block;width:100%;max-width:640px;margin-bottom:6px">';
      /* translators: %s: language code used in the add-protected-page label. */
      $add_page_aria = sprintf(__('Add a protected page in %s', 'custom-auth-suite'), $lang_label);
      echo '<select id="custausu-protected-page-' . esc_attr($lang) . '" class="custausu-select custausu-protected-paths__page-picker"'
        . ' data-role="protected-page-picker" data-copy-label="' . esc_attr__('Remove', 'custom-auth-suite') . '" aria-label="' . esc_attr($add_page_aria) . '"'
        . ' style="width:100%;max-width:640px">';
      echo '<option value="">' . esc_html__('— Select a page to add —', 'custom-auth-suite') . '</option>';
      foreach ($page_records as $id => $label) {
        echo '<option value="' . esc_attr((string) $id) . '">' . esc_html($label) . '</option>';
      }
      echo '</select>';
      if (!$page_records) {
        echo '<p class="description">' . esc_html__('No pages assigned to this language.', 'custom-auth-suite') . '</p>';
      }
      echo '<div data-role="protected-page-selected" class="custausu-protected-paths__selected-pages" aria-live="polite" style="margin:10px 0">';
      // A previously saved selection remains explicitly removable. The stored
      // language and IDs are never translated or propagated automatically.
      foreach ($page_records as $id => $selected_label) {
        if (!in_array($id, $page_ids, true)) continue;
        $page_is_colliding = isset($protected_collisions[$page_rule_paths[$id] ?? '']);
        $chip_style = $page_is_colliding
          ? 'display:inline-flex;align-items:center;gap:8px;margin:0 8px 8px 0;padding:5px 8px;border:2px solid #b32d2e;border-radius:4px;background:#fcf0f1;color:#b32d2e'
          : 'display:inline-flex;align-items:center;gap:8px;margin:0 8px 8px 0;padding:5px 8px;border:1px solid #c3c4c7;border-radius:4px;background:#f6f7f7';
        echo '<span class="custausu-protected-paths__selected-item' . ($page_is_colliding ? ' custausu-protected-paths__selected-item--collision' : '') . '" style="' . esc_attr($chip_style) . '">';
        echo '<span class="custausu-protected-paths__selected-title">' . esc_html($page_records[$id]) . '</span>';
        if ($page_is_colliding) {
          echo '<strong class="custausu-protected-paths__collision-badge" style="font-size:11px;color:#b32d2e">'
            . esc_html__('Auth collision', 'custom-auth-suite') . '</strong>';
        }
        /* translators: %s: protected page title and its current permalink path. */
        $remove_page_aria = sprintf(__('Remove page %s', 'custom-auth-suite'), $page_records[$id]);
        echo '<button type="button" class="button-link-delete" data-role="remove-protected-page"'
          . ' aria-label="' . esc_attr($remove_page_aria) . '">'
          . esc_html__('Remove', 'custom-auth-suite') . '</button>';
        echo '<input type="hidden" name="custausu_global_settings[protected_page_ids][' . esc_attr($lang) . '][ids][]" value="' . esc_attr((string) $id) . '">';
        echo '</span>';
      }
      echo '</div>';
      echo '</div>';
      echo '<p class="description">' . esc_html__('Choose pages from this language only. You can add more pages or remove a selection before saving.', 'custom-auth-suite') . '</p>';
      echo '<p style="margin-bottom:6px"><label for="custausu-protected-directory-' . esc_attr($lang) . '"><strong>'
        . esc_html__('Directories / slug paths — include subpaths', 'custom-auth-suite') . '</strong></label></p>';
      echo '<textarea id="custausu-protected-directory-' . esc_attr($lang) . '" class="large-text" rows="3"'
        . ' name="custausu_global_settings[protected_directory_paths][' . esc_attr($lang) . ']"'
        . ' placeholder="/' . esc_attr($lang) . '/private/">'
        . esc_textarea((string)($stored_dirs[$lang] ?? '')) . '</textarea>';
      // A textarea cannot color individual lines. List ONLY the saved
      // colliding directory paths underneath, leaving other entries neutral.
      $dir_conflicts = [];
      foreach ((array) preg_split('/(?:\r\n|\r|\n|[\t ,;]+)/', (string) ($stored_dirs[$lang] ?? '')) as $entry) {
        $path = trim((string) $entry);
        if ($path === '') continue;
        $key = function_exists('custausu_admin_health_check_normalize_path')
          ? custausu_admin_health_check_normalize_path($path) : $path;
        if (isset($protected_collisions[$key])) $dir_conflicts[$key] = $key;
      }
      if ($dir_conflicts) {
        echo '<div class="custausu-protected-paths__directory-collisions" role="alert" style="margin:9px 0">';
        foreach ($dir_conflicts as $path) {
          echo '<span style="display:inline-flex;align-items:center;gap:6px;margin:0 7px 7px 0;padding:5px 8px;border:2px solid #b32d2e;border-radius:4px;background:#fcf0f1;color:#b32d2e">'
            . '<strong>' . esc_html__('Auth collision', 'custom-auth-suite') . ':</strong> <code style="color:inherit">'
            . esc_html($path) . '</code></span>';
        }
        echo '</div>';
      }
      echo '</div></details>';
    }
    // Historical prefixes remain effective. Show the exact stored rules to
    // administrators read-only, because ID selectors cannot represent prefix
    // semantics. No legacy form field and no implicit migration or DB write.
    if (trim($protected) !== '') {
      $legacy_entries = function_exists('custausu_admin_settings_split_paths_list')
        ? custausu_admin_settings_split_paths_list($protected)
        : preg_split('/[\s,;]+/', trim($protected));
      $legacy_entries = array_values(array_filter((array) $legacy_entries, 'is_string'));
      echo '<p class="description custausu-protected-paths__legacy-count">'
        . esc_html__('Existing prefix rules (compatibility)', 'custom-auth-suite')
        . ': <strong data-role="protected-legacy-count">' . esc_html((string) count($legacy_entries)) . '</strong></p>';
      if ($legacy_entries) {
        // An existing options.php settings form (nonce/capability protected) owns
        // all removals. No legacy editable textarea and no immediate AJAX write.
        echo '<ul class="custausu-protected-paths__legacy-paths" data-role="protected-legacy-prefixes" style="margin:5px 0 14px 18px;list-style:disc">';
        foreach ($legacy_entries as $legacy_prefix) {
          echo '<li class="custausu-protected-paths__legacy-item" style="margin-bottom:5px">'
            . '<code dir="ltr">' . esc_html($legacy_prefix) . '</code> '
            . '<button type="button" class="button-link-delete" data-role="remove-protected-legacy-path"'
            . ' aria-label="' . esc_attr__('Remove', 'custom-auth-suite') . ' ' . esc_attr($legacy_prefix) . '">'
            . esc_html__('Remove', 'custom-auth-suite') . '</button></li>';
        }
        echo '</ul>';
        echo '<div data-role="protected-legacy-removal-inputs"></div>';
        echo '<p class="description" data-role="protected-legacy-pending-save" hidden>'
          . esc_html__('Save settings', 'custom-auth-suite') . '</p>';
      }
    }
    echo '<p class="description">'.esc_html(__('Example: /albums/ and /it/albums/ (we normalize with trailing slash). Use the final full path, including the language prefix when present (see original URL of your page for reference).', 'custom-auth-suite')).'</p>';
    echo wp_kses( $get_field_note_html('protected_paths'), custausu_admin_allowed_output_html() );
    echo '</div>';
    echo '</td></tr></tbody></table>';

    return (string) ob_get_clean();
  }
}

if (!function_exists('custausu_admin_build_field_alert_context')) {
  function custausu_admin_build_field_alert_context(callable $T): array {
    $field_alerts = function_exists('custausu_wizard_collect_field_alerts')
      ? custausu_wizard_collect_field_alerts($T)
      : [];

    $field_alert_map = [];
    $route_lang_alerts = [];

    foreach ((array)$field_alerts as $row) {
      $target   = (string)($row['target'] ?? '');
      $severity = strtolower(trim((string)($row['severity'] ?? '')));
      $message  = (string)($row['message'] ?? '');

      if ($target === '' || !in_array($severity, ['error', 'warn'], true)) {
        continue;
      }

      if (
        !isset($field_alert_map[$target]) ||
        ($field_alert_map[$target]['severity'] === 'warn' && $severity === 'error')
      ) {
        $field_alert_map[$target] = [
          'severity' => $severity,
          'message'  => $message,
        ];
      }

      if (strpos($target, 'route:') === 0) {
        $parts = explode(':', $target);
        if (count($parts) === 3) {
          $lng = (string)$parts[1];

          if (
            !isset($route_lang_alerts[$lng]) ||
            ($route_lang_alerts[$lng] === 'warn' && $severity === 'error')
          ) {
            $route_lang_alerts[$lng] = $severity;
          }
        }
      }
    }

    $get_field_alert = function(string $target) use ($field_alert_map): array {
      return $field_alert_map[$target] ?? [];
    };

    $get_field_box_class = function(string $target) use ($get_field_alert): string {
      $a   = $get_field_alert($target);
      $sev = (string)($a['severity'] ?? '');

      if ($sev === 'error') return 'custausu-field-alert custausu-field-alert--error';
      if ($sev === 'warn')  return 'custausu-field-alert custausu-field-alert--warn';

      return 'custausu-field-alert';
    };

    $get_field_note_html = function(string $target) use ($get_field_alert): string {
      $a   = $get_field_alert($target);
      $sev = (string)($a['severity'] ?? '');
      $msg = (string)($a['message'] ?? '');

      if ($sev === '' || $msg === '') return '';

      return '<div class="custausu-field-alert__note custausu-field-alert__note--' . esc_attr($sev) . '">'
        . esc_html($msg)
        . '</div>';
    };

    $route_lang_has_alert = function(string $lang) use ($route_lang_alerts): bool {
      return !empty($route_lang_alerts[$lang]);
    };

    return [
      'field_alert_map'      => $field_alert_map,
      'route_lang_alerts'    => $route_lang_alerts,
      'get_field_alert'      => $get_field_alert,
      'get_field_box_class'  => $get_field_box_class,
      'get_field_note_html'  => $get_field_note_html,
      'route_lang_has_alert' => $route_lang_has_alert,
    ];
  }
}
