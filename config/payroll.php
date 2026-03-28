<?php
return [
  'night_diff' => [
    'start' => '22:00',
    'end'   => '06:00',
    'rate'  => 0.10,
  ],

  // Matches your Excel computation table
  'multipliers' => [
    'regular'              => 1.00,
    'regular_ot'           => 1.25,
    'holiday'              => 1.00,
    'holiday_ot'           => 2.60,
    'special_holiday'      => 1.30,
    'special_holiday_ot'   => 1.69,
    'sunday'               => 1.30,
    'sunday_ot'            => 1.69,
    'ot_night_diff'        => 0.10,
  ],

  // Matches Excel logic:
  // IF regular hours = 104, use semi-monthly base instead of hourly * 104
  'period' => [
    'regular_hours'         => 104,
    'semimonthly_day_factor'=> 12,
  ],

  'fees' => [
    'admin_rate' => 0.15,
  ],

  'rounding' => [
    'late_grace_minutes' => 0,
    'ot_minimum_minutes' => 0,
  ],
];