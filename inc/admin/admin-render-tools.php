<?php
if (!defined('ABSPATH')) exit;

if (!function_exists('custausu_admin_render_settings_transfer_preview_section')) {
  function custausu_admin_render_settings_transfer_preview_section(callable $T): string {
    ob_start();

    echo wp_kses( custausu_admin_gate_wrap_start('settings_export_import', $T), custausu_admin_allowed_output_html() );
    echo '<table class="widefat striped custausu-settings-transfer">';
    echo '<colgroup><col class="custausu-st-col-label"><col class="custausu-st-col-content"></colgroup>';
    echo '<thead class="custausu-head"><tr><th colspan="2" class="custausu-settings-transfer__head-cell"><h2 class="custausu-settings-transfer__title"><span class="dashicons dashicons-database-export"></span> | ' . esc_html(__('Settings Export / Import', 'custom-auth-suite')) . '</h2></th></tr></thead>';
    echo '<tbody>';

    echo '<tr><th scope="row">' . esc_html(__('Export settings', 'custom-auth-suite')) . '</th><td>';
    echo '<button type="button" class="button custausu-settings-transfer__export-button" disabled aria-disabled="true">' . esc_html(__('Export Settings', 'custom-auth-suite')) . '</button>';
    echo '<p class="description custausu-transfer-note custausu-settings-transfer__export-note">' . esc_html(__('Exports CAS settings as a versioned JSON payload, grouped by sections.', 'custom-auth-suite')) . '</p>';
    echo '</td></tr>';

    echo '<tr><th scope="row">' . esc_html(__('Import settings', 'custom-auth-suite')) . '</th><td>';
    echo '<div class="custausu-import-settings-form custausu-import-settings-form--preview" aria-disabled="true">';
    echo '<p class="description custausu-transfer-note">' . esc_html(__('Upload a CAS settings export JSON. First run Analyze, then Import.', 'custom-auth-suite')) . '</p>';
    echo '<div class="custausu-import-file"><input type="file" accept=".json,application/json" disabled aria-disabled="true"></div>';
    echo '<div class="custausu-import-sections">';
    foreach ([
      __('Protected paths', 'custom-auth-suite'),
      __('Default language', 'custom-auth-suite'),
      __('Routes & templates', 'custom-auth-suite'),
      __('Assets', 'custom-auth-suite'),
      __('Email theme', 'custom-auth-suite'),
      __('Email templates', 'custom-auth-suite'),
      __('reCAPTCHA', 'custom-auth-suite'),
      __('reCAPTCHA thresholds', 'custom-auth-suite'),
      __('CF7', 'custom-auth-suite'),
      __('Debug', 'custom-auth-suite'),
      __('WebAuthn', 'custom-auth-suite'),
      __('Maintenance / uninstall', 'custom-auth-suite'),
    ] as $label) {
      echo '<label><input type="checkbox" checked disabled aria-disabled="true"><span>' . esc_html($label) . '</span></label>';
    }
    echo '</div>';
    echo '<div class="custausu-import-actions">';
    echo '<button type="button" class="button" disabled aria-disabled="true">' . esc_html(__('Analyze import', 'custom-auth-suite')) . '</button>';
    echo '<button type="button" class="button button-primary custausu-import-submit-confirm" disabled aria-disabled="true">' . esc_html(__('Import selected sections', 'custom-auth-suite')) . '</button>';
    echo '</div></div></td></tr>';
    echo '</tbody></table>';
    echo wp_kses( custausu_admin_gate_wrap_end(), custausu_admin_allowed_output_html() );
    return (string) ob_get_clean();
  }
}

if (!function_exists('custausu_admin_render_settings_transfer_section')) {
  function custausu_admin_render_settings_transfer_section(callable $T): string {
    return custausu_admin_render_settings_transfer_preview_section($T);
  }
}

if (!function_exists('custausu_admin_render_logs_tools_section')) {
  function custausu_admin_render_logs_tools_section(callable $T): string {
    ob_start();

    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Internal admin gate renderer returns controlled admin HTML.
    echo wp_kses( custausu_admin_gate_wrap_start('advanced_debug_tools', $T), custausu_admin_allowed_output_html() );
    echo '<table class="widefat striped custausu-logs-tools custausu-logs-tools--preview">';
    echo '<thead class="custausu-head"><tr><th colspan="2" class="custausu-logs-tools__head-cell"><h2 class="custausu-logs-tools__title"><span class="dashicons dashicons-media-text"></span> | Logs</h2></th></tr></thead>';
    echo '<tbody>';

    echo '<tr><th scope="row">' . esc_html(__('Clear logs', 'custom-auth-suite')) . '</th><td>';
    echo '<button type="button" class="button" disabled aria-disabled="true">'
      . esc_html(__('Clear log files', 'custom-auth-suite'))
      . '</button>';
    echo '<p class="description custausu-logs-tools__description">'
      . esc_html(__('Clears log files (clears their content).', 'custom-auth-suite'))
      . '</p>';
    echo '</td></tr>';

    echo '<tr><th scope="row">' . esc_html(__('Export logs', 'custom-auth-suite')) . '</th><td>';
    echo '<button type="button" class="button" disabled aria-disabled="true">'
      . esc_html(__('Export Logs (ZIP)', 'custom-auth-suite'))
      . '</button>';
    echo '<p class="description custausu-logs-tools__description custausu-logs-tools__description--spaced">'
      . esc_html(__('Export Logs is available with Premium.', 'custom-auth-suite'))
      . '</p>';
    echo '</td></tr>';

    echo '</tbody></table>';
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Internal admin gate renderer returns controlled admin HTML.
    echo wp_kses( custausu_admin_gate_wrap_end(), custausu_admin_allowed_output_html() );

    return (string) ob_get_clean();
  }
}

if (!function_exists('custausu_admin_render_reset_section')) {
  function custausu_admin_render_reset_section(callable $T): string {
    ob_start();

    echo '<table class="widefat striped custausu-reset-tools">';
    echo '<thead class="custausu-head"><tr><th colspan="2" class="custausu-reset-tools__head-cell"><h2 class="custausu-reset-tools__title"><span class="dashicons dashicons-warning"></span> | '.esc_html(__('CAS Reset', 'custom-auth-suite')).'</h2></th></tr></thead>';
    echo '<tbody><tr><th scope="row">' . esc_html(__('Reset CAS settings', 'custom-auth-suite')) . '</th><td>';

    echo '<form id="custausu-reset-settings-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="custausu-reset-settings-form">';
    echo '<input type="hidden" name="action" value="custausu_reset_settings">';
    wp_nonce_field('custausu_reset_settings');
    echo '<button type="button" id="custausu-reset-settings-btn" class="button button-secondary custausu-reset-settings__button">'
      . esc_html(__('Reset settings', 'custom-auth-suite'))
      . '</button>';
    echo '<p class="description custausu-reset-settings__description">'
      . esc_html(__('Warning: this deletes CAS settings and returns the plugin to a clean state.', 'custom-auth-suite'))
      . '</p>';
    echo '</form>';

    echo '</td></tr></tbody></table>';

    return (string) ob_get_clean();
  }
}

if (!function_exists('custausu_admin_render_uninstall_section')) {
  function custausu_admin_render_uninstall_section(
    callable $T,
    bool $keep_data_on_uninstall,
    callable $sw
  ): string {
    ob_start();

    echo '<table class="widefat striped custausu-uninstall-tools">';
    echo '<thead class="custausu-head"><tr><th colspan="2" class="custausu-uninstall-tools__head-cell"><h2 class="custausu-uninstall-tools__title"><span class="dashicons dashicons-database-remove"></span> | '.esc_html(__('Uninstall & Data Retention', 'custom-auth-suite')).'</h2></th></tr></thead>';
    echo '<tbody>';

    echo '<tr><th scope="row">'.esc_html(__('Keep data on uninstall', 'custom-auth-suite')).'</th><td>';

    $sw(
      'custausu_global_settings[keep_data_on_uninstall]',
      (bool)$keep_data_on_uninstall,
      __('When enabled, deleting the plugin from WordPress keeps CAS custom tables, options, user meta and local license data.', 'custom-auth-suite'),
      false
    );

    echo '<p class="description custausu-uninstall-tools__description">'
      . esc_html(__('Recommended ON on production sites before uninstall/reinstall cycles. Turn it OFF only if you want a full local cleanup during plugin deletion.', 'custom-auth-suite'))
      . '</p>';

    echo '<p class="description custausu-uninstall-tools__description custausu-uninstall-tools__description--warning">'
      . esc_html(__('Important: with this option OFF, plugin deletion also removes the local CAS license state stored on this website. If you need to free the remote activation on the CAS License Server, deactivate the license before deleting the plugin.', 'custom-auth-suite'))
      . '</p>';

    echo '</td></tr>';

    echo '</tbody></table>';

    return (string) ob_get_clean();
  }
}
