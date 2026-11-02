<?php
if (!defined('ABSPATH')) exit;

if (!function_exists('custausu_admin_dropdown_pages_lang')) {
  function custausu_admin_dropdown_pages_lang(array $args, string $lang): void {
    unset($lang);

    $name      = (string)($args['name'] ?? '');
    $selected  = (int)($args['selected'] ?? 0);
    $class     = (string)($args['class'] ?? '');
    $show_none = (string)($args['show_option_none'] ?? '— Select —');
    $none_val  = (string)($args['option_none_value'] ?? '0');

    $pages = get_posts([
      'post_type'        => 'page',
      'post_status'      => ['publish','private','draft','pending','future'],
      'posts_per_page'   => -1,
      'orderby'          => 'title',
      'order'            => 'ASC',
      'no_found_rows'    => true,
    ]);

    echo '<select name="'.esc_attr($name).'" class="'.esc_attr($class).'">';
    echo '<option value="'.esc_attr($none_val).'">'.esc_html($show_none).'</option>';

    foreach ((array)$pages as $p) {
      $pid = (int)$p->ID;
      $title = (string)get_the_title($pid);

      if ($title === '') {
        $title = '(no title)';
      }

      echo '<option value="'.esc_attr((string)$pid).'" '.selected($selected, $pid, false).'>'
        . esc_html($title) . ' (#' . esc_html((string)$pid) . ')'
        . '</option>';
    }

    echo '</select>';
  }
}

if (!function_exists('custausu_admin_render_assets_section')) {
  function custausu_admin_render_assets_section(
    callable $T,
    array $opt,
    callable $get_field_box_class,
    callable $get_field_note_html
  ): string {
    unset($opt, $get_field_box_class, $get_field_note_html);

    ob_start();

    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Internal admin gate renderer returns controlled admin HTML.
    echo wp_kses( custausu_admin_gate_wrap_start('assets_customization', $T), custausu_admin_allowed_output_html() );

    echo '<table id="custausu-section-assets" class="widefat striped custausu-assets-settings custausu-assets-settings--preview">';
    echo '<thead class="custausu-head"><tr><th colspan="2" class="custausu-assets-settings__head-cell"><h2 class="custausu-assets-settings__title"><span class="dashicons dashicons-format-image"></span> | Assets</h2></th></tr></thead>';
    echo '<tbody>';

    $preview_url_row = static function(string $id, string $label, string $help, string $extra = ''): void {
      echo '<tr><th scope="row"><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label></th><td>';
      echo '<input id="' . esc_attr($id) . '" type="url" class="regular-text custausu-assets-settings__url-input" value="" placeholder="https://..." disabled aria-disabled="true">';
      if ($help !== '') {
        echo '<p class="description custausu-assets-settings__description">' . esc_html($help) . '</p>';
      }
      if ($extra !== '') {
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Extra preview HTML is built internally.
        echo wp_kses( $extra, custausu_admin_allowed_output_html() );
      }
      echo '</td></tr>';
    };

    $login_toggle = '<div class="custausu-assets-settings__login-gif-toggle">'
      . '<label><input type="checkbox" value="1" checked disabled aria-disabled="true"> '
      . esc_html(__('Show the Login GIF/Icon on the CAS login page and the native WordPress password reset screens.', 'custom-auth-suite'))
      . '</label>'
      . '<p class="description custausu-assets-settings__description">'
      . esc_html(__('Free always uses the built-in CAS login SVG on both the CAS login page and the native WordPress password reset screens. Advanced can replace or hide this visual.', 'custom-auth-suite'))
      . '</p></div>';

    $preview_url_row(
      'custausu_assets_logingif_url',
      'Login GIF URL',
      __('Advanced can replace the built-in CAS login SVG with a custom visual on the CAS login page and the native WordPress password reset screens.', 'custom-auth-suite'),
      $login_toggle
    );

    $preview_url_row(
      'custausu_assets_checkgif_url',
      'Check GIF URL',
      __('Advanced can replace the built-in confirmation check SVG.', 'custom-auth-suite')
    );

    $preview_url_row(
      'custausu_assets_email_logo_url',
      'Email Logo URL',
      __('Advanced can add a custom logo to CAS service emails.', 'custom-auth-suite')
    );

    echo '<tr><th scope="row">' . esc_html(__('Email logo width (px)', 'custom-auth-suite')) . '</th><td>';
    echo '<input type="number" min="30" max="600" step="1" value="180" style="width:120px;" disabled aria-disabled="true">';
    echo '<p class="description custausu-assets-settings__description">' . esc_html(__('Used only when an Advanced custom email logo is configured.', 'custom-auth-suite')) . '</p>';
    echo '</td></tr>';

    $preview_url_row(
      'custausu_assets_support_url',
      __('Support URL', 'custom-auth-suite'),
      __('Advanced can override the {{support_url}} email token. Free resolves this token to the site home URL.', 'custom-auth-suite')
    );

    echo '</tbody></table>';

    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Internal admin gate renderer returns controlled admin HTML.
    echo wp_kses( custausu_admin_gate_wrap_end(), custausu_admin_allowed_output_html() );

    return (string)ob_get_clean();
  }
}

if (!function_exists('custausu_auth_customizer_palette_defaults')) {
  function custausu_auth_customizer_palette_defaults(): array {
    return [
      'page_bg'      => '#ffffff',
      'box_bg'       => '#f2f2f2',
      'box_border'   => '#222222',
      'title_color'  => '#222222',
      'text_color'   => '#444444',
      'link_color'   => '#222222',
      'button_bg'    => '#222222',
      'button_text'  => '#ffffff',
      'input_border' => '#555555',
    ];
  }
}


if (!function_exists('custausu_auth_customizer_size_defaults')) {
  function custausu_auth_customizer_size_defaults(): array {
    return [
      'title_font_size'       => 36,
      'field_label_font_size' => 18,
      'body_font_size'        => 16,
      'button_font_size'      => 16,
    ];
  }
}

if (!function_exists('custausu_auth_customizer_saved_sizes')) {
  function custausu_auth_customizer_saved_sizes(array $opt): array {
    $raw = isset($opt['auth_theme']) && is_array($opt['auth_theme'])
      ? $opt['auth_theme']
      : [];

    $out = [];

    foreach (custausu_auth_customizer_size_defaults() as $key => $fallback) {
      $val = isset($raw[$key]) ? trim((string) $raw[$key]) : '';

      if ($val === '') {
        continue;
      }

      $px = absint($val);

      if ($px < 10) {
        $px = 10;
      }

      if ($px > 96) {
        $px = 96;
      }

      $out[$key] = $px;
    }

    return $out;
  }
}


if (!function_exists('custausu_auth_customizer_saved_palette')) {
  function custausu_auth_customizer_saved_palette(array $opt): array {
    $raw = isset($opt['auth_theme']) && is_array($opt['auth_theme'])
      ? $opt['auth_theme']
      : [];

    $out = [];

    foreach (custausu_auth_customizer_palette_defaults() as $key => $fallback) {
      $val = isset($raw[$key]) ? trim((string) $raw[$key]) : '';

      if ($val !== '' && $val[0] !== '#' && preg_match('/^[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $val)) {
        $val = '#' . $val;
      }

      $hex = sanitize_hex_color($val);

      if ($hex) {
        $out[$key] = $hex;
      }
    }

    return $out;
  }
}

if (!function_exists('custausu_admin_render_auth_customizer_section')) {
  function custausu_admin_render_auth_customizer_section(array $opt, callable $T): string {
    $defaults      = custausu_auth_customizer_palette_defaults();
    $saved         = custausu_auth_customizer_saved_palette($opt);
    $size_defaults = custausu_auth_customizer_size_defaults();
    $sizes         = custausu_auth_customizer_saved_sizes($opt);

    $rows = [
      'page_bg' => [
        __('Page background', 'custom-auth-suite'),
        __('Optional. Leave empty to let the active theme control the page background.', 'custom-auth-suite'),
      ],
      'box_bg' => [
        __('Auth box background', 'custom-auth-suite'),
        __('Background color for the login, registration and password recovery boxes.', 'custom-auth-suite'),
      ],
      'box_border' => [
        __('Auth box border', 'custom-auth-suite'),
        __('Border color for the CAS authentication boxes.', 'custom-auth-suite'),
      ],
      'title_color' => [
        __('Title color', 'custom-auth-suite'),
        __('Color used for the main titles inside CAS auth pages.', 'custom-auth-suite'),
      ],
      'text_color' => [
        __('Text color', 'custom-auth-suite'),
        __('Base text color for labels, descriptions and messages.', 'custom-auth-suite'),
      ],
      'link_color' => [
        __('Link color', 'custom-auth-suite'),
        __('Color for auth-page links such as Forgot Password and Create one.', 'custom-auth-suite'),
      ],
      'button_bg' => [
        __('Button background', 'custom-auth-suite'),
        __('Background color for the main CAS auth buttons.', 'custom-auth-suite'),
      ],
      'button_text' => [
        __('Button text', 'custom-auth-suite'),
        __('Text color for the main CAS auth buttons.', 'custom-auth-suite'),
      ],
      'input_border' => [
        __('Input border', 'custom-auth-suite'),
        __('Border color for username, email and password fields.', 'custom-auth-suite'),
      ],
    ];

    ob_start();

    echo '<table id="custausu-section-auth-customizer" class="widefat striped custausu-auth-customizer">';
    echo '<thead class="custausu-head"><tr><th colspan="2" class="custausu-auth-customizer__head-cell"><h2 class="custausu-auth-customizer__title"><span class="dashicons dashicons-admin-customizer"></span> | ' . esc_html(__('Auth Customizer', 'custom-auth-suite')) . '</h2></th></tr></thead>';
    echo '<tbody>';

    $customizer_url = function_exists('custausu_auth_customizer_link') ? custausu_auth_customizer_link() : '';
    if ($customizer_url !== '') {
      echo '<tr><th scope="row">' . esc_html(__('Live preview', 'custom-auth-suite')) . '</th><td>';
      echo '<a class="button button-secondary" href="' . esc_url($customizer_url) . '">' . esc_html(__('Open WordPress Customizer', 'custom-auth-suite')) . '</a>';
      echo '<p class="description">' . esc_html(__('Preview the actual CAS Auth Pages and publish changes in the WordPress Customizer.', 'custom-auth-suite')) . '</p></td></tr>';
    }
    $form_size = function_exists('custausu_auth_form_size_sanitize')
      ? custausu_auth_form_size_sanitize($opt['auth_form_size'] ?? 'medium') : 'medium';
    echo '<tr><th scope="row">' . esc_html(__('Form size', 'custom-auth-suite')) . '</th><td>';
    echo '<select name="custausu_global_settings[auth_form_size]" id="custausu-auth-form-size">';
    foreach (['small' => __('Small', 'custom-auth-suite'), 'medium' => __('Medium', 'custom-auth-suite'), 'big' => __('Big', 'custom-auth-suite')] as $value => $label) {
      echo '<option value="' . esc_attr($value) . '" ' . selected($form_size, $value, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select><p class="description">' . esc_html(__('Applies to all four CAS Auth Pages.', 'custom-auth-suite')) . '</p></td></tr>';

    // Hidden false value ensures unchecked checkboxes persist as disabled.
    foreach ([
      'auth_form_animation_enabled' => __('Enable Auth form movement animation', 'custom-auth-suite'),
      'auth_form_shadow_enabled' => __('Enable Auth form box shadow', 'custom-auth-suite'),
    ] as $key => $label) {
      $enabled = function_exists('custausu_auth_form_effect_sanitize')
        ? custausu_auth_form_effect_sanitize($opt[$key] ?? 1) : 1;
      $id = 'custausu-auth-effect-' . $key;
      echo '<tr><th scope="row"><label for="' . esc_attr($id) . '">'
        . esc_html($label) . '</label></th><td>';
      echo '<input type="hidden" name="custausu_global_settings[' . esc_attr($key) . ']" value="0">';
      echo '<input type="checkbox" id="' . esc_attr($id) . '" name="custausu_global_settings['
        . esc_attr($key) . ']" value="1" ' . checked($enabled, 1, false) . '>';
      echo '</td></tr>';
    }

    foreach ((function_exists('custausu_auth_login_intro_languages')
        ? custausu_auth_login_intro_languages() : ['en']) as $lang) {
      $label = __('Login introduction', 'custom-auth-suite') . ' (' . strtoupper($lang) . ')';
      $id = 'custausu-auth-login-intro-' . $lang;
      $login_intro = function_exists('custausu_auth_login_intro_for_lang')
        ? custausu_auth_login_intro_for_lang($opt, $lang) : '';
      echo '<tr><th scope="row"><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label></th><td>';
      echo '<textarea id="' . esc_attr($id) . '" rows="3" maxlength="800" class="large-text" name="custausu_global_settings[auth_login_intro_i18n][' . esc_attr($lang) . ']">'
        . esc_textarea($login_intro) . '</textarea>';
      echo '<p class="description">' . esc_html(__('Custom text displayed below the Login title. Leave blank for the translated default.', 'custom-auth-suite')) . '</p></td></tr>';
    }

    echo '<tr><th scope="row">' . esc_html(__('Auth pages palette', 'custom-auth-suite')) . '</th><td>';
    echo '<p class="description custausu-auth-customizer__intro">' . esc_html(__('Customize the colors and typography used by CAS login, registration, password recovery and reset confirmation pages, and by the native WordPress screens for requesting a new reset link, setting the new password and confirming the update.', 'custom-auth-suite')) . '</p>';
    echo '<p class="description">' . esc_html(__('Leave a field empty to keep the built-in CAS Auth fallback style. Clear all fields to return completely to the default CAS Auth design.', 'custom-auth-suite')) . '</p>';

    // One responsive card per Auth color. Keep input names, data and DOM order
    // unchanged so wpColorPicker, alpha binding and Floating Save keep working.
    echo '<div class="custausu-auth-palette-grid">';
    foreach ($rows as $key => $meta) {
      $label = (string) $meta[0];
      $help  = (string) $meta[1];
      $val   = (string) ($saved[$key] ?? '');
      $def   = (string) ($defaults[$key] ?? '#000000');

      echo '<div class="custausu-auth-color-row custausu-auth-customizer__option-row">';
      echo '<div class="custausu-auth-customizer__option-label">' . esc_html($label) . '</div>';
      echo '<input type="text" class="custausu-color custausu-auth-color" name="custausu_global_settings[auth_theme][' . esc_attr($key) . ']" value="' . esc_attr($val) . '" data-default-color="' . esc_attr($def) . '" placeholder="' . esc_attr($def) . '" />';
      $alpha_raw = isset($opt['auth_theme_alpha']) && is_array($opt['auth_theme_alpha'])
        ? ($opt['auth_theme_alpha'][$key] ?? 100) : 100;
      $alpha = is_scalar($alpha_raw) && preg_match('/^(?:100|[0-9]{1,2})$/D', (string) $alpha_raw)
        ? (int) $alpha_raw : 100;
      // Keep the persisted field in this fixed DOM position. Only the visual
      // range control moves into WordPress's color-picker holder; a movement
      // must not reorder FormData and spuriously dirty the Floating Save.
      echo '<input type="hidden" class="custausu-auth-alpha-value" name="custausu_global_settings[auth_theme_alpha][' . esc_attr($key) . ']" value="' . esc_attr((string) $alpha) . '">';
      echo '<label class="custausu-auth-alpha-control">';
      echo '<span>' . esc_html(__('Opacity', 'custom-auth-suite')) . ' <output for="custausu-auth-alpha-' . esc_attr($key) . '">' . esc_html((string) $alpha) . '%</output></span>';
      echo '<input type="range" min="0" max="100" step="1" id="custausu-auth-alpha-' . esc_attr($key) . '" value="' . esc_attr((string) $alpha) . '">';
      echo '<span class="custausu-auth-alpha-preview" aria-hidden="true"><span class="custausu-auth-alpha-preview-fill"></span></span>';
      echo '</label>';
      echo '<span class="description custausu-auth-customizer__option-help">' . esc_html($help) . '</span>';
      echo '</div>';
    }
    echo '</div>'; // .custausu-auth-palette-grid

    echo '<hr class="custausu-auth-customizer__divider">';
    echo '<h3 class="custausu-auth-customizer__subheading">' . esc_html(__('Typography sizes', 'custom-auth-suite')) . '</h3>';
    echo '<p class="description">' . esc_html(__('Optional pixel sizes for CAS auth pages. Leave empty to keep the built-in CAS Auth fallback typography.', 'custom-auth-suite')) . '</p>';

    $size_rows = [
      'title_font_size' => [
        __('Main title size', 'custom-auth-suite'),
        __('Controls headings such as Login, Create Account and Password Recovery.', 'custom-auth-suite'),
      ],
      'field_label_font_size' => [
        __('Field label size', 'custom-auth-suite'),
        __('Controls labels such as Username, Email and Password.', 'custom-auth-suite'),
      ],
      'body_font_size' => [
        __('Body text size', 'custom-auth-suite'),
        __('Controls descriptive texts, messages and secondary auth-page text.', 'custom-auth-suite'),
      ],
      'button_font_size' => [
        __('Button text size', 'custom-auth-suite'),
        __('Controls the text size of the main auth action buttons.', 'custom-auth-suite'),
      ],
    ];

    foreach ($size_rows as $key => $meta) {
      $label = (string) $meta[0];
      $help  = (string) $meta[1];
      $val   = isset($sizes[$key]) ? (string) absint($sizes[$key]) : '';
      $def   = isset($size_defaults[$key]) ? (string) absint($size_defaults[$key]) : '';

      echo '<div class="custausu-auth-size-row custausu-auth-customizer__option-row">';
      echo '<div class="custausu-auth-customizer__option-label">' . esc_html($label) . '</div>';
      echo '<input type="number" class="small-text custausu-auth-size" min="10" max="96" step="1" name="custausu_global_settings[auth_theme][' . esc_attr($key) . ']" value="' . esc_attr($val) . '" placeholder="' . esc_attr($def) . '" />';
      echo '<span class="description">px — ' . esc_html($help) . '</span>';
      echo '</div>';
    }

    custausu_admin_auth_background_rows($opt);

    echo '<p class="description custausu-auth-customizer__footer-note">' . esc_html(__('These controls are available in Free and also apply to Advanced and Premium packages.', 'custom-auth-suite')) . '</p>';

    echo '</td></tr>';
    echo '</tbody></table>';

    return (string) ob_get_clean();
  }
}


if (!function_exists('custausu_admin_auth_background_image_field')) {
  function custausu_admin_auth_background_image_field(string $id, string $name, int $attachment_id): void {
    $url = $attachment_id > 0 ? wp_get_attachment_image_url($attachment_id, 'thumbnail') : '';
    $url = is_string($url) ? $url : '';

    echo '<div class="custausu-auth-bg-image">';
    echo '<input type="hidden" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="' . esc_attr((string) $attachment_id) . '">';
    echo '<img class="custausu-auth-bg-thumb" src="' . esc_url($url) . '" alt="" style="display:' . ($url !== '' ? 'block' : 'none') . '">';
    echo '<div class="custausu-auth-bg-actions">';
    echo '<button type="button" class="button" data-action="choose" data-target="' . esc_attr($id) . '">' . esc_html(__('Choose image', 'custom-auth-suite')) . '</button>';
    echo '<button type="button" class="button" data-action="clear" data-target="' . esc_attr($id) . '">' . esc_html(__('Remove image', 'custom-auth-suite')) . '</button>';
    echo '</div>';
    echo '</div>';
  }
}

if (!function_exists('custausu_admin_auth_background_display_fields')) {
  function custausu_admin_auth_background_display_fields(string $name, array $display): void {
    $defaults = function_exists('custausu_auth_background_display_defaults')
      ? custausu_auth_background_display_defaults() : ['size' => 'cover', 'position' => 'center center', 'repeat' => 'no-repeat'];
    $options = [
      'size' => [
        'cover' => __('Cover (fill area)', 'custom-auth-suite'),
        'contain' => __('Contain (whole image)', 'custom-auth-suite'),
        'auto' => __('Original size', 'custom-auth-suite'),
      ],
      'position' => [
        'center center' => __('Center', 'custom-auth-suite'),
        'center top' => __('Top center', 'custom-auth-suite'),
        'center bottom' => __('Bottom center', 'custom-auth-suite'),
        'left center' => __('Center left', 'custom-auth-suite'),
        'right center' => __('Center right', 'custom-auth-suite'),
        'left top' => __('Top left', 'custom-auth-suite'),
        'right top' => __('Top right', 'custom-auth-suite'),
        'left bottom' => __('Bottom left', 'custom-auth-suite'),
        'right bottom' => __('Bottom right', 'custom-auth-suite'),
      ],
      'repeat' => [
        'no-repeat' => __('Do not repeat', 'custom-auth-suite'),
        'repeat' => __('Repeat image', 'custom-auth-suite'),
        'repeat-x' => __('Repeat horizontally', 'custom-auth-suite'),
        'repeat-y' => __('Repeat vertically', 'custom-auth-suite'),
      ],
    ];
    $titles = [
      'size' => __('Image size', 'custom-auth-suite'),
      'position' => __('Image position', 'custom-auth-suite'),
      'repeat' => __('Image repetition', 'custom-auth-suite'),
    ];
    echo '<div class="custausu-auth-bg-display-fields">';
    foreach ($options as $key => $choices) {
      $id = 'custausu-auth-bg-' . sanitize_html_class(str_replace(['[', ']'], '-', $name)) . '-' . $key;
      echo '<label for="' . esc_attr($id) . '">';
      echo '<span>' . esc_html($titles[$key]) . '</span>';
      echo '<select id="' . esc_attr($id) . '" name="' . esc_attr($name . '[' . $key . ']') . '">';
      foreach ($choices as $value => $label) {
        echo '<option value="' . esc_attr($value) . '" ' . selected((string) ($display[$key] ?? $defaults[$key]), $value, false) . '>' . esc_html($label) . '</option>';
      }
      echo '</select></label>';
    }
    echo '</div>';
  }
}

if (!function_exists('custausu_admin_auth_background_rows')) {
  function custausu_admin_auth_background_rows(array $opt): void {
    $bg = function_exists('custausu_auth_background_normalize')
      ? custausu_auth_background_normalize($opt['auth_background'] ?? [])
      : ['version' => 2, 'routes' => []];
    $labels = [
      'login' => __('Login', 'custom-auth-suite'),
      'register' => __('Registration', 'custom-auth-suite'),
      'lostpassword' => __('Password recovery', 'custom-auth-suite'),
      'lostpassword_confirm' => __('Password recovery confirmation', 'custom-auth-suite'),
    ];
    echo '<div class="custausu-auth-bg-panel">';
    echo '<h3>' . esc_html(__('Auth page background images', 'custom-auth-suite')) . '</h3>';
    echo '<div id="custausu-auth-bg-section" class="custausu-auth-bg-settings">';
    echo '<p class="description">' . esc_html(__('Choose an individual image for each CAS Auth page. Leave empty to use the theme background.', 'custom-auth-suite')) . '</p>';
    echo '<input type="hidden" name="custausu_global_settings[auth_background][version]" value="2">';
    echo '<div class="custausu-auth-bg-routes">';
    foreach ($labels as $route => $title) {
      $row = $bg['routes'][$route] ?? ['attachment_id' => 0, 'display' => []];
      $image_id = (int) ($row['attachment_id'] ?? 0);
      $field_id = 'custausu-bg-' . $route;
      echo '<div class="custausu-auth-bg-route' . ($image_id > 0 ? '' : ' custausu-auth-bg-route--empty') . '">';
      echo '<div class="custausu-auth-bg-route-choice"><h4>' . esc_html($title) . '</h4></div>';
      custausu_admin_auth_background_image_field(
        $field_id,
        'custausu_global_settings[auth_background][routes][' . esc_attr($route) . '][attachment_id]',
        $image_id
      );
      echo '<details class="custausu-auth-bg-route-display"><summary>' . esc_html(__('Image display settings', 'custom-auth-suite')) . '</summary>';
      custausu_admin_auth_background_display_fields(
        'custausu_global_settings[auth_background][routes][' . esc_attr($route) . '][display]',
        $row['display'] ?? []
      );
      echo '</details>';
      echo '</div>';
    }
    echo '</div>';
    echo '<p class="description custausu-auth-bg-scope-note">' . esc_html(__('Background images apply only to the four CAS Auth pages. The native WordPress reset screens keep their existing CAS palette.', 'custom-auth-suite')) . '</p>';
    echo '</div></div>';
  }
}


if (!function_exists('custausu_admin_render_email_customizer_section')) {
  function custausu_admin_render_email_customizer_section(
    array $opt,
    bool $polylang_active,
    bool $polylang_enabled,
    string $site_slug,
    string $default_lang,
    callable $T
  ): string {
    ob_start();

    $email_theme = (array)($opt['email_theme'] ?? []);
    $email_theme = array_merge([
      'wrap_bg'     => '#f7f7f7',
      'wrap_border' => '#222222',
      'wrap_text'   => '#222222',
      'h2_color'    => '#222222',
      'btn_bg'      => '#222222',
      'btn_text'    => '#ffffff',
    ], $email_theme);

    $email_tpl = (array)($opt['email_tpl'] ?? []);

    unset($polylang_active, $polylang_enabled);

    $single_lang = sanitize_key((string)$site_slug);
    if ($single_lang === '') $single_lang = 'en';
    $langs_email = [$single_lang];

    $email_types = [
      'verify_register' => __('Verify eMail (after register)', 'custom-auth-suite'),
      'verify_resend'   => __('Verify eMail (admin resend)', 'custom-auth-suite'),
      'welcome'         => __('Welcome eMail', 'custom-auth-suite'),
    ];

    if (function_exists('custausu_export_subscribers_csv_box')) {
      echo '<div id="custausu-section-export-subscribers" class="custausu-settings-section custausu-export-subscribers-section">';
      // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Export subscribers box renderer returns controlled admin HTML.
      echo custausu_export_subscribers_csv_box(false);
      echo '</div>';
    }

    echo '<table id="custausu-section-email-customizer" class="widefat striped" style="margin-top:14px">';
    echo '<thead class="custausu-head"><tr><th colspan="2" style="padding:10px 12px;"><h2 style="margin:0;font-size:18px;"><span class="dashicons dashicons-email-alt"></span> | '.esc_html(__('Email Customizer', 'custom-auth-suite')).'</h2></th></tr></thead>';
    echo '<tbody>';

    echo '<tr><th scope="row">'.esc_html(__('Email palette', 'custom-auth-suite')).'</th><td>';
    echo '<p class="description" style="margin-top:0">'.esc_html(__('One palette for all system emails (verify/resend/welcome).', 'custom-auth-suite')).'</p>';

    // Email Customizer picker defaults are immutable and must not inherit saved values.
    $theme_defaults = [
      'wrap_bg'     => '#f7f7f7',
      'wrap_border' => '#222222',
      'wrap_text'   => '#222222',
      'h2_color'    => '#222222',
      'btn_bg'      => '#222222',
      'btn_text'    => '#ffffff',
    ];

    $email_theme = is_array($email_theme ?? null) ? $email_theme : [];
    $email_theme = array_merge($theme_defaults, $email_theme);

    $colorRow = function($k, $label) use ($email_theme, $theme_defaults) {
      $raw = (string)($email_theme[$k] ?? '');
      $raw_trim = trim($raw);

      if ($raw_trim !== '' && $raw_trim[0] !== '#' && preg_match('/^[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $raw_trim)) {
        $raw_trim = '#'.$raw_trim;
      }

      $val = sanitize_hex_color($raw_trim);
      if (!$val) $val = (string)($theme_defaults[$k] ?? '#000000');

      $def = (string)($theme_defaults[$k] ?? '#000000');

      echo '<div style="display:flex;gap:14px;flex-wrap:wrap;align-items:center;margin:8px 0;">';
      echo '<div style="min-width:180px;font-weight:600">'.esc_html($label).'</div>';
      echo '<input type="text" class="custausu-color" name="custausu_global_settings[email_theme]['.esc_attr($k).']" value="'.esc_attr($val).'" data-default-color="'.esc_attr($def).'" />';
      echo '</div>';
    };

    $colorRow('wrap_bg',     __('Wrapper background', 'custom-auth-suite'));
    $colorRow('wrap_border', __('Wrapper border', 'custom-auth-suite'));
    $colorRow('wrap_text',   __('Text color', 'custom-auth-suite'));
    $colorRow('h2_color',    __('Heading (H2) color', 'custom-auth-suite'));
    $colorRow('btn_bg',      __('Button background', 'custom-auth-suite'));
    $colorRow('btn_text',    __('Button text', 'custom-auth-suite'));

    echo '</td></tr>';

    echo '<tr><td colspan="2" style="padding:0;border-top:0;">';
    echo '<div class="custausu-acc-toolbar" style="display:flex;gap:8px;justify-content:flex-end;margin:10px 0 12px 0;">';
    echo '<button type="button" class="button custausu-email-acc-expand" style="margin-left:10px;">'.esc_html(__('Expand all', 'custom-auth-suite')).'</button>';
    echo '<button type="button" class="button custausu-email-acc-collapse" style="margin-right:10px;">'.esc_html(__('Collapse all', 'custom-auth-suite')).'</button>';
    echo '</div>';

    foreach ($langs_email as $lng) {
      $open_attr = ($lng === $default_lang) ? 'open' : '';
      echo '<details class="custausu-acc custausu-email-acc" data-email-lang="' . esc_attr($lng) . '"' . ($open_attr !== '' ? ' ' . esc_attr($open_attr) : '') . '>';
      echo '<summary>'.esc_html(strtoupper($lng)).' <small>'.esc_html(__('Email templates', 'custom-auth-suite')).'</small></summary>';
      echo '<div class="custausu-acc-body">';

      echo '<p class="description"><span style="font-size:11px;color:#333">'.esc_html(
        __('Edit subject and HTML body. You can use basic HTML tags (br, a, strong, em, etc.).', 'custom-auth-suite')
      ).'</span></p>';

      foreach ($email_types as $type => $label) {
        $sub = (string)($email_tpl[$lng][$type]['subject'] ?? '');
        $body = (string)($email_tpl[$lng][$type]['body'] ?? '');

        /*
         * The Email Customizer must always show a safe editable baseline.
         * Runtime delivery already falls back through custausu_email_tpl_get(); the
         * admin UI should mirror that behavior when options are missing or empty.
         */
        if (function_exists('custausu_email_tpl_get')) {
          $custausu_email_ui_resolved = custausu_email_tpl_get((string) $lng, (string) $type);
          $custausu_resolved_subject = (string)($custausu_email_ui_resolved['subject'] ?? '');
          $custausu_resolved_body = (string)($custausu_email_ui_resolved['body'] ?? '');

          if ($custausu_resolved_subject !== '') {
            $sub = $custausu_resolved_subject;
          }

          if ($custausu_resolved_body !== '') {
            $body = $custausu_resolved_body;
          }
        }

        $editor_id = 'custausu_email_body_' . $lng . '_' . $type;

        echo '<div class="custausu-email-type" data-lang="'.esc_attr($lng).'" data-type="'.esc_attr($type).'" data-editor-id="'.esc_attr($editor_id).'" style="margin:14px 0 18px 0;padding:12px;border:1px solid rgba(0,0,0,.08);border-radius:10px;background:#fafafa">';
        echo '<div style="font-weight:800;margin:0 0 10px 0;">'.esc_html($label).'</div>';

        echo '<div style="margin:0 0 10px 0;">';
        echo '<div style="margin:0 0 6px 0;font-weight:700">'.esc_html(__('Subject', 'custom-auth-suite')).'</div>';
        echo '<input data-role="subject" type="text" class="regular-text" style="width:100%;max-width:900px" name="' . esc_attr('custausu_global_settings[email_subject_' . $lng . '_' . $type . ']') . '" value="' . esc_attr($sub) . '" placeholder="">';
        echo '</div>';

        echo '<div class="custausu-email-grid">';
        echo '<div class="custausu-email-editor">';

        echo '<div style="margin:0 0 6px 0;font-weight:700">'.esc_html(__('Body (HTML)', 'custom-auth-suite')).'</div>';

        echo '<div style="display:flex;gap:8px;flex-wrap:wrap;margin:10px 0 6px 0;">';
        $varsBtns = [
          'site_name','username','first_name',
          'verify_link','profile_url','support_url',
          'wrap_bg','wrap_border','wrap_text','h2_color','btn_bg','btn_text'
        ];
        foreach ($varsBtns as $vb) {
          $vb_key = sanitize_key((string) $vb);
          echo '<button type="button" class="button custausu-insert-var" data-var="' . esc_attr('{{' . $vb_key . '}}') . '">' . esc_html('{{' . $vb_key . '}}') . '</button>';
        }
        echo '</div>';
        echo '<p class="description" style="margin:0 0 6px 0;">'
          . esc_html(__('Click a variable to insert it in the editor.', 'custom-auth-suite'))
        . '</p>';

      echo '<p class="description" style="margin:0 0 10px 0;color:#b45309;font-weight:600;">'
        . esc_html(__('Important: use CAS variables only in the HTML/Code tab of the editor, not in the Visual tab, to avoid rendering issues.', 'custom-auth-suite'))
        . '</p>';

        ob_start();
        wp_editor(
          $body,
          $editor_id,
          [
            'textarea_name' => 'custausu_global_settings[email_body_'.$lng.'_'.$type.']',
            'textarea_rows' => 12,
            'media_buttons' => false,
            'teeny'         => false,
            'quicktags'     => true,
            'tinymce'       => [
              'toolbar1' => 'bold,italic,underline,alignleft,aligncenter,alignright,link,unlink,bullist,numlist,removeformat,undo,redo',
              'toolbar2' => '',
            ],
          ]
        );
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_editor() buffered markup is generated by WordPress.
        echo ob_get_clean();

        echo '<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:10px 0 0 0;">';
        echo '<input data-role="test_to" type="email" class="regular-text" style="max-width:340px" placeholder="test@example.com">';
        echo '<button type="button" class="button button-primary custausu-send-test">'.esc_html(__('Send test', 'custom-auth-suite')).'</button>';
        echo '<span class="description">'.esc_html(__('Sends a test email using demo variables.', 'custom-auth-suite')).'</span>';
        echo '</div>';

        echo '<div style="margin-top:12px;">';
        echo '<div style="font-weight:700;margin:0 0 6px 0;">'.esc_html(__('Preview', 'custom-auth-suite')).'</div>';
        echo '<div class="description" style="margin:0 0 8px 0;">'.esc_html(__('eMail preview:', 'custom-auth-suite')).' <code class="custausu-email-preview-subject"></code></div>';
        echo '<div class="custausu-email-preview" style="background:#fff;border:1px solid rgba(0,0,0,.10);border-radius:10px;padding:12px;"></div>';
        echo '</div>';
        echo '</div>';

        echo '<div class="custausu-email-help">';
        echo '<h4>'.esc_html(__('How to use variables', 'custom-auth-suite')).'</h4>';
        echo '<div class="description" style="margin:0 0 10px 0;line-height:1.4;">'
          . esc_html(__('To make a clickable link you must wrap variables in an <a href="..."> tag. Colors in style use palette variables.', 'custom-auth-suite'))
          . '</div>';

        echo '<code>&lt;a href="{{support_url}}"&gt;' . esc_html(__('Support', 'custom-auth-suite')) . '&lt;/a&gt;'."\n"
          . '&lt;a href="{{profile_url}}"&gt;' . esc_html(__('Profile', 'custom-auth-suite')) . '&lt;/a&gt;'."\n"
          . '&lt;a href="{{verify_link}}" style="background:{{btn_bg}};color:{{btn_text}};"&gt;' . esc_html(__('Verify', 'custom-auth-suite')) . '&lt;/a&gt;</code>';

        echo '<div class="description" style="margin:10px 0 0 0;">'
          . esc_html(__('Logo and Support URL come from Assets section. If you see styles removed after saving, ensure you are using {{h2_color}}, {{wrap_text}}, {{btn_bg}}, {{btn_text}} exactly.', 'custom-auth-suite'))
          . '</div>';

        echo '</div>';
        echo '</div>';
        echo '</div>';
      }

      echo '</div></details>';
    }

    echo '</td></tr>';
    echo '</tbody></table>';

    return (string) ob_get_clean();
  }
}

if (!function_exists('custausu_admin_render_routes_section')) {
  function custausu_admin_render_routes_section(
    array $opt,
    bool $polylang_active,
    bool $polylang_enabled,
    string $site_slug,
    string $default_lang,
    callable $T,
    callable $route_lang_has_alert,
    callable $get_field_box_class,
    callable $get_field_note_html
  ): string {
    ob_start();

    unset($site_slug, $polylang_active, $polylang_enabled);

    $site_slug = function_exists('custausu_wordpress_site_language_slug')
      ? custausu_wordpress_site_language_slug()
      : 'en';

    $default_lang = function_exists('custausu_route_storage_language')
      ? custausu_route_storage_language($opt, $site_slug)
      : $site_slug;

    $routes_paths = (array)($opt['routes_paths'] ?? []);
    $routes_ids   = (array)($opt['routes_page_ids'] ?? []);
    $legal_links  = (array)($opt['legal_links'] ?? []);
    $logout_redirect = (array)($opt['routes_logout_redirect'] ?? []);

    $langs_ui = [$default_lang];

    echo '<table id="custausu-section-routes-templates" class="widefat striped custausu-routes-settings">';
    echo '<thead class="custausu-head"><tr><th colspan="2" class="custausu-routes-settings__head-cell"><h2 class="custausu-routes-settings__title"><span class="dashicons dashicons-randomize"></span> | '.esc_html(__('Routes & Templates', 'custom-auth-suite')).'</h2></th></tr></thead>';
    echo '<tbody>';

    // I18N-A2 compatibility anchor: the canonical Free builder transforms this
    // exact legacy row during packaging. Its generated HTML is discarded;
    // the old select is not displayed or submitted in any edition.
    ob_start();
    echo '<tr><th scope="row">'.esc_html(__('Site language', 'custom-auth-suite')).'</th><td>';

    echo '<input type="hidden" name="custausu_global_settings[routes_default_lang]" value="'.esc_attr($default_lang).'" />';

    echo '<strong>'.esc_html(strtoupper($site_slug)).'</strong>';

    echo '<p class="description">'.esc_html(__('This value follows Settings > General > Site Language in WordPress.', 'custom-auth-suite')).'</p>';

    if ($default_lang !== $site_slug) {
      echo '<p class="description">'.esc_html(sprintf(
        /* translators: %s: language code of the preserved CAS Auth route namespace. */
        __('Existing CAS Auth route namespace preserved for compatibility: %s.', 'custom-auth-suite'),
        strtoupper($default_lang)
      )).'</p>';
    }

    echo '</td></tr>';
    ob_end_clean();

    // Informational indicators use only the languages already resolved above.
    // Free retains WordPress Site Language only; commercial editions retain
    // their existing configured-language collection without new integrations.
    // Never submit or migrate the saved routes_default_lang/Auth Routes.
    $badge_langs = array_values(array_unique(array_filter(array_merge($langs_ui, [$site_slug]))));

    echo '<tr><th scope="row">'.esc_html__('Site language', 'custom-auth-suite').'</th><td>';
    echo '<div class="custausu-routes-settings__language-indicators" role="group"'
      . ' aria-label="' . esc_attr__('Site language', 'custom-auth-suite') . '"'
      . ' style="display:flex;flex-wrap:wrap;align-items:center;gap:8px">';
    foreach ($badge_langs as $slug) {
      $is_site = $slug === $site_slug;
      $badge_style = $is_site
        ? 'display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border:2px solid #008a20;border-radius:6px;background:#edfaef;color:#135e25'
        : 'display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border:1px solid #c3c4c7;border-radius:6px;background:#f6f7f7';
      echo '<span class="custausu-routes-settings__language-indicator' . ($is_site ? ' is-site-language' : '') . '"'
        . ' style="' . esc_attr($badge_style) . '">';
      echo '<strong>' . esc_html(strtoupper($slug)) . '</strong>';
      if ($is_site) {
        echo '<small>' . esc_html__('Site language', 'custom-auth-suite') . '</small>';
      }
      echo '</span>';
    }
    echo '</div>';
    echo '<p class="description">' . esc_html__('This value follows Settings > General > Site Language in WordPress.', 'custom-auth-suite') . '</p>';
    echo '</td></tr>';

    // These two settings belong to CAS Registration in ALL5 editions, including Free.
    // These options use only site-scoped WordPress settings in every edition.
    $reg_require_15 = isset($opt['register_password_require_15'])
      && is_scalar($opt['register_password_require_15'])
      && (string) $opt['register_password_require_15'] === '1';
    $reg_allow_weak = isset($opt['register_password_allow_weak'])
      && is_scalar($opt['register_password_allow_weak'])
      && (string) $opt['register_password_allow_weak'] === '1';
    echo '<tr><th scope="row">' . esc_html__('Registration password policy', 'custom-auth-suite') . '</th><td>';
    echo '<input type="hidden" name="custausu_global_settings[register_password_require_15]" value="0">';
    echo '<label for="custausu-reg-pw-require-15">';
    echo '<input type="checkbox" id="custausu-reg-pw-require-15" name="custausu_global_settings[register_password_require_15]" value="1" '
      . checked($reg_require_15, true, false) . '> '
      . esc_html__('Require at least 15 password characters', 'custom-auth-suite') . '</label>';
    echo '<p class="description">' . esc_html__('Default OFF: at least 8 characters; 15 or more are recommended.', 'custom-auth-suite') . '</p>';
    echo '<input type="hidden" name="custausu_global_settings[register_password_allow_weak]" value="0">';
    echo '<label for="custausu-reg-pw-allow-weak">';
    echo '<input type="checkbox" id="custausu-reg-pw-allow-weak" name="custausu_global_settings[register_password_allow_weak]" value="1" '
      . checked($reg_allow_weak, true, false) . '> '
      . esc_html__('Allow weak passwords with explicit user confirmation', 'custom-auth-suite') . '</label>';
    echo '<p class="description">' . esc_html__('Default OFF. If enabled, users may bypass the selected length or predictability rule only by explicitly confirming the weak password.', 'custom-auth-suite') . '</p>';
    echo '<p class="description">' . esc_html__('The WordPress strength meter is guidance; CAS enforces the configured rule during registration on the server.', 'custom-auth-suite') . '</p>';
    echo '</td></tr>';

    echo '<tr><th scope="row">'.esc_html(__('After logout redirect', 'custom-auth-suite')).'</th><td>';

    echo '<p class="description custausu-routes-settings__intro">'
      . esc_html(__('Choose optional logout destinations. Leave fields empty to use the homepage for the detected language. Use relative paths only; external URLs are not allowed.', 'custom-auth-suite'))
      . '</p>';

    $logout_default = array_key_exists('default', $logout_redirect)
      ? (string) $logout_redirect['default']
      : '';

    echo '<div class="custausu-route-block custausu-routes-settings__compact-block">';
    echo '<div class="custausu-routes-settings__block-title">'.esc_html(__('Fallback when language is unknown', 'custom-auth-suite')).'</div>';
    echo '<input type="text" class="regular-text" name="custausu_global_settings[routes_logout_redirect][default]" value="' . esc_attr($logout_default) . '" placeholder="">';
    echo '<p class="description custausu-routes-settings__help">'.esc_html(
      __('This is not the redirect for the default language. It is used only when CAS cannot detect the logout language. Leave empty to use the site homepage.', 'custom-auth-suite')
    ).'</p>';
    echo '</div>';

    echo '</td></tr>';

    $langs = [$default_lang];

    echo '<tr><td colspan="2" class="custausu-routes-settings__accordion-cell">';

    echo '<div class="custausu-acc-toolbar custausu-routes-settings__toolbar">';
    echo '<button type="button" class="button custausu-acc-expand custausu-routes-settings__expand-button">'.esc_html(__('Expand all', 'custom-auth-suite')).'</button>';
    echo '<button type="button" class="button custausu-acc-collapse custausu-routes-settings__collapse-button">'.esc_html(__('Collapse all', 'custom-auth-suite')).'</button>';
    echo '</div>';

    $route_labels = [
      'login' => __('Login page', 'custom-auth-suite'),
      'register' => __('Registration page', 'custom-auth-suite'),
      'lostpassword' => __('Lost password page', 'custom-auth-suite'),
      'lostpassword_confirm' => __('Password reset confirmation page', 'custom-auth-suite'),
      'landing' => __('Landing page after Direct Login', 'custom-auth-suite'),
    ];

    $route_help = [
      'landing' => __('Optional but recommended. If a user logs in directly without first visiting a protected page, CAS sends them here. If left empty, CAS uses the site homepage. If the user originally requested a protected page, CAS will still redirect them automatically to that protected page after Registration/Login.', 'custom-auth-suite'),
    ];

    echo '<div class="notice notice-info inline custausu-routes-settings__setup-notice">';
    echo '<p class="custausu-routes-settings__setup-intro"><strong>'
      . esc_html(__('Important setup:', 'custom-auth-suite'))
      . '</strong> '
      . esc_html(__('before configuring these routes, create the required WordPress pages and assign the correct CAS page templates to them.', 'custom-auth-suite'))
      . '</p>';

    echo '<ul class="custausu-routes-settings__setup-list">';
    echo '<li>' . esc_html(__('Login page → template "Account Login"', 'custom-auth-suite')) . '</li>';
    echo '<li>' . esc_html(__('Registration page → template "Account Register"', 'custom-auth-suite')) . '</li>';
    echo '<li>' . esc_html(__('Lost password page → template "Lost Password"', 'custom-auth-suite')) . '</li>';
    echo '<li>' . esc_html(__('Password reset confirmation page → template "Lost Password Confirm"', 'custom-auth-suite')) . '</li>';
    echo '</ul>';

    echo '<p class="custausu-routes-settings__setup-footer">'
      . esc_html(__('Page titles and slugs may be customized. What matters is: correct CAS template assigned, and correct page or path selected below.', 'custom-auth-suite'))
      . '</p>';
    echo '</div>';


    $custausu_norm_path_for_compare = static function($path): string {
      $path = trim((string) $path);
      if ($path === '') return '';

      $parsed = wp_parse_url($path, PHP_URL_PATH);
      if (is_string($parsed) && $parsed !== '') {
        $path = $parsed;
      }

      $path = '/' . trim($path, '/');
      return $path === '/' ? '/' : rtrim($path, '/');
    };

    $custausu_landing_matches_protected_path = static function(string $landing_path) use ($opt, $custausu_norm_path_for_compare): bool {
      $landing_path = $custausu_norm_path_for_compare($landing_path);
      if ($landing_path === '' || $landing_path === '/') {
        return false;
      }

      $raw = (string)($opt['protected_paths'] ?? '');
      if (trim($raw) === '') {
        return false;
      }

      foreach (preg_split('/\R+/', $raw) as $line) {
        $protected = $custausu_norm_path_for_compare($line);
        if ($protected === '' || $protected === '/') {
          continue;
        }

        if ($landing_path === $protected || strpos($landing_path . '/', $protected . '/') === 0) {
          return true;
        }
      }

      return false;
    };


    foreach ($langs as $lng) {
      $open_attr = ($lng === $default_lang || $route_lang_has_alert($lng)) ? 'open' : '';
      echo '<details class="custausu-acc" data-lang="' . esc_attr($lng) . '" data-route-alert="' . esc_attr($route_lang_has_alert($lng) ? '1' : '0') . '"' . ($open_attr !== '' ? ' ' . esc_attr($open_attr) : '') . '>';
      echo '<summary>'.esc_html(strtoupper($lng)).' <small>'.esc_html(__('Routes & templates', 'custom-auth-suite')).'</small></summary>';
      echo '<div class="custausu-acc-body">';
      echo '<p class="description"><span class="custausu-routes-settings__small-note">'.esc_html(__('When a WordPress page is selected, Path is optional: CAS uses that page public permalink. Use Path for a dynamic/no-ID page or as an explicit fallback.', 'custom-auth-suite')).'</span></p>';

      $logout_path = array_key_exists($lng, $logout_redirect)
        ? (string) $logout_redirect[$lng]
        : '';

      echo '<div class="custausu-route-block custausu-routes-settings__logout-block">';
      /* translators: %s: language code for the logout redirect setting. */
      echo '<div class="custausu-routes-settings__block-title">'.esc_html(sprintf(__('After logout redirect for %s', 'custom-auth-suite'), strtoupper($lng))).'</div>';
      echo '<p class="description custausu-routes-settings__intro">'
        . esc_html(__('Leave empty to use the homepage for this detected language. Add a relative path only if this language needs a custom logout destination.', 'custom-auth-suite'))
        . '</p>';
      echo '<input type="text" class="regular-text" name="custausu_global_settings[routes_logout_redirect][' . esc_attr($lng) . ']" value="' . esc_attr($logout_path) . '" placeholder="">';
      echo '<p class="description custausu-routes-settings__help">'.esc_html(
        __('Example custom path: /your-page/. Include any language prefix exactly as it appears in the public URL.', 'custom-auth-suite')
      ).'</p>';
      echo '</div>';

      foreach (['login','register','lostpassword','lostpassword_confirm','landing'] as $k) {
        $pid = (int)($routes_ids[$lng][$k] ?? 0);
        $pth = (string)($routes_paths[$lng][$k] ?? '');
        $route_target = 'route:' . $lng . ':' . $k;

        $is_landing_route = ($k === 'landing');
        $route_box_class = $get_field_box_class($route_target);

        if ($is_landing_route && $pid <= 0 && trim($pth) === '') {
          $route_box_class = '';
        }

        echo '<div class="custausu-route-block '.esc_attr($route_box_class).'" data-custausu-field="'.esc_attr($route_target).'">';
        echo '<div class="custausu-routes-settings__block-title">'.esc_html($route_labels[$k] ?? $k).'</div>';

        if (!empty($route_help[$k])) {
          echo '<p class="description custausu-routes-settings__intro">'.esc_html($route_help[$k]).'</p>';
        }

        if ($is_landing_route) {
          $landing_check_path = trim($pth);

          if ($landing_check_path === '' && $pid > 0) {
            $landing_url = get_permalink($pid);
            $landing_path = is_string($landing_url) ? wp_parse_url($landing_url, PHP_URL_PATH) : '';
            $landing_check_path = is_string($landing_path) ? $landing_path : '';
          }

          if ($pid <= 0 && trim($pth) === '') {
            echo '<div class="notice notice-info inline custausu-routes-settings__landing-notice">';
            echo '<p class="custausu-routes-settings__notice-text">' . esc_html(__('No custom direct-login landing page configured. CAS will use the site homepage as fallback.', 'custom-auth-suite')) . '</p>';
            echo '</div>';
          } elseif ($custausu_landing_matches_protected_path($landing_check_path)) {
            echo '<div class="notice inline custausu-routes-settings__landing-notice custausu-routes-settings__landing-notice--protected">';
            echo '<p class="custausu-routes-settings__notice-text"><strong>' . esc_html(__('Protected landing confirmed.', 'custom-auth-suite')) . '</strong> ' . esc_html(__('This direct-login landing destination matches, or is inside, a protected path. This is valid if you intentionally want authenticated users to land inside a protected area.', 'custom-auth-suite')) . '</p>';
            echo '</div>';
          }
        }

        echo '<div class="custausu-routes-settings__field-group">';
        echo '<div class="custausu-routes-settings__field-label">'.esc_html(__('Page', 'custom-auth-suite')).'</div>';
        echo '<div class="custausu-input-row">';

        if (function_exists('custausu_admin_dropdown_pages_lang')) {
          custausu_admin_dropdown_pages_lang([
            'name' => 'custausu_global_settings[routes_page_id_' . $lng . '_' . $k . ']',
            'show_option_none'  => __('— Select —', 'custom-auth-suite'),
            'option_none_value' => '0',
            'selected'          => $pid,
            'class'             => 'custausu-select',
          ], $lng);
        }

        echo '</div>';
        echo '</div>';

        echo '<div>';
        echo '<div class="custausu-routes-settings__field-label">'.esc_html(__('Path', 'custom-auth-suite')).'</div>';
        echo '<div class="custausu-input-row">';
        echo '<input type="text" class="regular-text custausu-routes-settings__path-input" name="' . esc_attr('custausu_global_settings[routes_path_' . $lng . '_' . $k . ']') . '" value="' . esc_attr($pth) . '">';
        echo '</div>';
        echo '<p class="description custausu-routes-settings__help">'
          . esc_html(__('Leave empty to use the selected page public permalink. For a fallback or dynamic route, use the exact public relative path, including any language prefix already present in the public URL.', 'custom-auth-suite'))
          . '</p>';
        echo '</div>';

        echo wp_kses( $get_field_note_html($route_target), custausu_admin_allowed_output_html() );
        echo '</div>';
      }

      /*
       * Legal links per language.
       * Placed immediately after Direct Login landing so the registration consent
       * link is configured in the same Auth routing context.
       */
      $legal_entry = isset($legal_links[$lng]['privacy_cookies']) && is_array($legal_links[$lng]['privacy_cookies'])
        ? $legal_links[$lng]['privacy_cookies']
        : [];

      $legal_page_id = absint($legal_entry['page_id'] ?? 0);
      $legal_url = isset($legal_entry['url']) && is_scalar($legal_entry['url'])
        ? (string) $legal_entry['url']
        : '';

      echo '<div class="custausu-route-block" data-custausu-field="' . esc_attr('legal_privacy_cookies_' . $lng) . '">';
      echo '<h4>' . esc_html(__('Privacy, Cookies and Terms link', 'custom-auth-suite')) . '</h4>';

      echo '<p class="description custausu-routes-settings__intro">' . esc_html(__('Choose the page or path used by the registration consent link. If left empty, CAS falls back to the WordPress Privacy Policy page when available.', 'custom-auth-suite')) . '</p>';

      echo '<div class="custausu-routes-settings__field-group">';
      echo '<label><strong>' . esc_html(__('Page', 'custom-auth-suite')) . '</strong></label><br>';

      wp_dropdown_pages([
        'name'              => esc_attr('custausu_global_settings[legal_privacy_cookies_page_id_' . $lng . ']'),
        'id'                => esc_attr('custausu-legal-privacy-cookies-page-' . $lng),
        'selected'          => absint($legal_page_id),
        'show_option_none'  => esc_html(__('— Select —', 'custom-auth-suite')),
        'option_none_value' => 0,
        'post_status'       => ['publish', 'draft', 'pending', 'private', 'future'],
      ]);

      echo '</div>';

      echo '<div class="custausu-routes-settings__field-group">';
      echo '<label><strong>' . esc_html(__('Path or URL', 'custom-auth-suite')) . '</strong></label><br>';
      echo '<input type="text" class="regular-text custausu-routes-settings__legal-input" name="' . esc_attr('custausu_global_settings[legal_privacy_cookies_url_' . $lng . ']') . '" value="' . esc_attr($legal_url) . '" placeholder="' . esc_attr('/privacy-policy/') . '">';
      echo '<p class="description">' . esc_html(__('Use a relative path such as /privacy-policy/ or a full https URL. If both page and path are set, the selected page has priority.', 'custom-auth-suite')) . '</p>';
      echo '</div>';

      echo '</div>';


      echo '</div></details>';
    }

    echo '</td></tr>';
    echo '</tbody></table>';

    return (string) ob_get_clean();
  }
}
