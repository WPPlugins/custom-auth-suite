<?php
if (!defined('ABSPATH')) exit;

if (!function_exists('custausu_admin_backend_t')) {
  function custausu_admin_backend_t(string $en, string $it): string {
    $loc = function_exists('get_user_locale') ? (string) get_user_locale() : (string) get_locale();
    $is_it = (stripos($loc, 'it_') === 0);
    return $is_it ? $it : $en;
  }
}

if (!function_exists('custausu_admin_tiny_mce_align_buttons_filter')) {
  function custausu_admin_tiny_mce_align_buttons_filter($init) {
    $tb1 = isset($init['toolbar1']) ? (string) $init['toolbar1'] : '';
    if ($tb1 === '') return $init;

    foreach (['alignleft', 'aligncenter', 'alignright', 'alignjustify'] as $btn) {
      if (strpos($tb1, $btn) === false) {
        $tb1 .= ',' . $btn;
      }
    }

    $init['toolbar1'] = $tb1;
    return $init;
  }
}

if (!function_exists('custausu_admin_enqueue_assets')) {
  function custausu_admin_enqueue_assets(string $hook): void {
    if ($hook !== 'toplevel_page_custausu-settings') return;

    $T = 'custausu_admin_backend_t';

    wp_enqueue_style('wp-color-picker');
    wp_enqueue_script('wp-color-picker');

    if (!has_filter('tiny_mce_before_init', 'custausu_admin_tiny_mce_align_buttons_filter')) {
      add_filter('tiny_mce_before_init', 'custausu_admin_tiny_mce_align_buttons_filter', 20);
    }

    wp_enqueue_editor();

    if (function_exists('wp_enqueue_media')) {
      wp_enqueue_media();
    }

    $custausu_admin_css = CUSTAUSU_PLUGIN_DIR . 'inc/css/custausu-admin.css';

    wp_enqueue_style(
      'custausu-admin-ui',
      CUSTAUSU_PLUGIN_URL . 'inc/css/custausu-admin.css',
      [],
      file_exists($custausu_admin_css) ? (string) filemtime($custausu_admin_css) : CUSTAUSU_VERSION
    );

    // Per-blog Media Library image ID picker for Auth page background settings.
    $custausu_bg_js = CUSTAUSU_PLUGIN_DIR . 'inc/assets/js/custausu-admin-auth-background.js';
    wp_enqueue_script(
      'custausu-admin-auth-background',
      CUSTAUSU_PLUGIN_URL . 'inc/assets/js/custausu-admin-auth-background.js',
      ['media-views'],
      is_readable($custausu_bg_js) ? (string) filemtime($custausu_bg_js) : CUSTAUSU_VERSION,
      true
    );
    wp_localize_script('custausu-admin-auth-background', 'CUSTAUSU_AUTH_BACKGROUND', [
      'media_unavailable' => __('Media library not available.', 'custom-auth-suite'),
      'select_image' => __('Select image…', 'custom-auth-suite'),
    ]);

    $custausu_alpha_js = CUSTAUSU_PLUGIN_DIR . 'inc/assets/js/custausu-admin-auth-alpha.js';
    wp_enqueue_script(
      'custausu-admin-auth-alpha',
      CUSTAUSU_PLUGIN_URL . 'inc/assets/js/custausu-admin-auth-alpha.js',
      [],
      is_readable($custausu_alpha_js) ? (string) filemtime($custausu_alpha_js) : CUSTAUSU_VERSION,
      true
    );

    wp_enqueue_script(
      'custausu-admin-top-panel',
      CUSTAUSU_PLUGIN_URL . 'inc/assets/js/custausu-admin-top-panel.js',
      [],
      '1.1.4',
      true
    );

    wp_enqueue_script(
      'custausu-doctor-launcher',
      CUSTAUSU_PLUGIN_URL . 'inc/assets/js/custausu-doctor-launcher.js',
      ['custausu-admin-top-panel'],
      '1.2.0',
      true
    );

    $custausu_doctor_preview_js = CUSTAUSU_PLUGIN_DIR . 'inc/assets/js/custausu-doctor-support-preview.js';
    wp_enqueue_script(
      'custausu-doctor-support-preview',
      CUSTAUSU_PLUGIN_URL . 'inc/assets/js/custausu-doctor-support-preview.js',
      [],
      is_readable($custausu_doctor_preview_js) ? (string) filemtime($custausu_doctor_preview_js) : CUSTAUSU_VERSION,
      true
    );

    wp_localize_script('custausu-admin-top-panel', 'CUSTAUSU_ADMIN_TOP_PANEL', [
      'ajax_url'            => admin_url('admin-ajax.php'),
      'nonce'               => wp_create_nonce('custausu_health_check'),

      'run_label'           => __('Run check', 'custom-auth-suite'),
      'running_label'       => __('Checking...', 'custom-auth-suite'),
      'error_label'         => __('Health check failed', 'custom-auth-suite'),
      'network_error_label' => __('Network error', 'custom-auth-suite'),


      'export_report_loading_label' => __('Preparing report...', 'custom-auth-suite'),
      'export_report_done_label'    => __('Report downloaded.', 'custom-auth-suite'),
      'export_report_error_label'   => __('Export failed. Please try again.', 'custom-auth-suite'),
    ]);

    wp_enqueue_script(
      'custausu-admin-email-customizer',
      CUSTAUSU_PLUGIN_URL . 'inc/assets/js/custausu-admin-email-customizer.js',
      ['jquery', 'wp-color-picker'],
      '1.0.0',
      true
    );

    wp_localize_script('custausu-admin-email-customizer', 'CUSTAUSU_ADMIN_EMAIL', [
      'ajax_url'              => admin_url('admin-ajax.php'),
      'nonce'                 => wp_create_nonce('custausu_send_test_email'),
      'site_name'             => get_bloginfo('name'),
      'site_fallback'         => __('Site', 'custom-auth-suite'),
      'home_url'              => home_url('/'),
      'profile_url'           => custausu_profile_login_url(),
      'msg_insert_test_email' => __('Insert a test email', 'custom-auth-suite'),
      'msg_sending'           => __('Sending...', 'custom-auth-suite'),
      'msg_sent'              => __('✅ Test email sent!', 'custom-auth-suite'),
      'msg_error_prefix'      => __('❌ Error: ', 'custom-auth-suite'),
      'msg_unknown'           => __('unknown', 'custom-auth-suite'),
      'msg_network_error'     => __('❌ Network error', 'custom-auth-suite'),
      'msg_send_test'         => __('Send test', 'custom-auth-suite'),
    ]);

    wp_enqueue_script(
      'custausu-admin-copy-buttons',
      CUSTAUSU_PLUGIN_URL . 'inc/assets/js/custausu-admin-copy-buttons.js',
      [],
      '1.0.0',
      true
    );

    wp_localize_script(
      'custausu-admin-copy-buttons',
      'CUSTAUSU_ADMIN_COPY_BUTTONS',
      [
        'copied' => __('Copied!', 'custom-auth-suite'),
      ]
    );

    wp_enqueue_script(
      'custausu-admin-reset',
      CUSTAUSU_PLUGIN_URL . 'inc/assets/js/custausu-admin-reset.js',
      [],
      '1.0.0',
      true
    );

    wp_localize_script('custausu-admin-reset', 'CUSTAUSU_ADMIN_RESET', [
      'confirm_text' => __('Warning: this will delete all CAS settings currently saved in custausu_global_settings. Do you want to continue?', 'custom-auth-suite'),
    ]);

    // CAS R19: stable per-content asset version; retain native WP enqueue.
    $custausu_save_state_js_path = CUSTAUSU_PLUGIN_DIR . 'inc/assets/js/custausu-admin-save-state.js';
    $custausu_save_state_js_ver = '1.0.0';
    if (is_readable($custausu_save_state_js_path)) {
      $custausu_save_state_js_hash = hash_file('sha256', $custausu_save_state_js_path);
      if (is_string($custausu_save_state_js_hash) && $custausu_save_state_js_hash !== '') {
        $custausu_save_state_js_ver = substr($custausu_save_state_js_hash, 0, 12);
      }
    }
    wp_enqueue_script(
      'custausu-admin-save-state',
      CUSTAUSU_PLUGIN_URL . 'inc/assets/js/custausu-admin-save-state.js',
      [],
      $custausu_save_state_js_ver,
      true
    );

    wp_localize_script('custausu-admin-save-state', 'CUSTAUSU_ADMIN_SAVE_STATE', [
      'clean_label' => __('Save settings', 'custom-auth-suite'),
      'dirty_label' => __('Save changes', 'custom-auth-suite'),
    ]);

    wp_enqueue_script(
      'custausu-admin-clean-referer',
      CUSTAUSU_PLUGIN_URL . 'inc/assets/js/custausu-admin-clean-referer.js',
      [],
      '1.0.0',
      true
    );

    wp_localize_script('custausu-admin-clean-referer', 'CUSTAUSU_ADMIN_CLEAN_REFERER', [
      'clean_url' => admin_url('admin.php?page=custausu-settings'),
    ]);

    wp_enqueue_script(
      'custausu-admin-routes-accordion',
      CUSTAUSU_PLUGIN_URL . 'inc/assets/js/custausu-admin-routes-accordion.js',
      [],
      '1.0.0',
      true
    );

    $custausu_doctor_warning_ack_js = CUSTAUSU_PLUGIN_DIR . 'inc/assets/js/custausu-doctor-warning-ack.js';
    wp_enqueue_script(
      'custausu-doctor-warning-ack',
      CUSTAUSU_PLUGIN_URL . 'inc/assets/js/custausu-doctor-warning-ack.js',
      [],
      is_readable($custausu_doctor_warning_ack_js) ? (string)filemtime($custausu_doctor_warning_ack_js) : CUSTAUSU_VERSION,
      true
    );

    wp_localize_script('custausu-doctor-warning-ack', 'CUSTAUSU_DOCTOR_WARNING_ACK', [
      'confirm_text' => __('Confirm only after you reviewed the plugin warning and applied the recommended compatibility measures. Continue?', 'custom-auth-suite'),
    ]);

    $custausu_mobile_field_popup_js = CUSTAUSU_PLUGIN_DIR . 'inc/assets/js/custausu-admin-mobile-field-popup.js';
    wp_enqueue_script(
      'custausu-admin-mobile-field-popup',
      CUSTAUSU_PLUGIN_URL . 'inc/assets/js/custausu-admin-mobile-field-popup.js',
      [],
      file_exists($custausu_mobile_field_popup_js) ? (string) filemtime($custausu_mobile_field_popup_js) : CUSTAUSU_VERSION,
      true
    );

    wp_localize_script('custausu-admin-mobile-field-popup', 'CUSTAUSU_ADMIN_MOBILE_FIELD_POPUP', [
      'edit_field' => __('Edit field', 'custom-auth-suite'),
      'done'       => __('Done', 'custom-auth-suite'),
      'sync_hint'  => __('Value is synced automatically with the original field.', 'custom-auth-suite'),
    ]);


  }
}