<?php
if (!defined('ABSPATH')) exit;

if (!function_exists('custausu_rm_registered_placements')) {
  function custausu_rm_registered_placements(): array {
    return [
      'admin_dashboard' => ['layout' => 'slider', 'allow_cta' => true, 'allow_dismiss' => true, 'allow_controls' => true, 'cooldown_days' => 3],
      'doctor_support' => ['layout' => 'hero', 'allow_cta' => false, 'allow_dismiss' => false, 'allow_controls' => false],
      'doctor_summary' => ['layout' => 'compact', 'allow_cta' => false, 'allow_dismiss' => false, 'allow_controls' => false],
    ];
  }
}

