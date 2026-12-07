<?php

$rawMode = trim((string) env('MCLOGCLEANER_DEFAULT_MODE', '7'));
$defaultMode = match ($rawMode) {
    'custom' => 'custom',
    '7', '30', '-1' => (int) $rawMode,
    default => 7,
};


$customDays = filter_var(
    trim((string) env('MCLOGCLEANER_DEFAULT_CUSTOM_DAYS', '14')),
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1, 'max_range' => 1095]],
);
$defaultCustomDays = $customDays === false ? 14 : $customDays;

$rawAction = trim((string) env('MCLOGCLEANER_DEFAULT_ACTION', 'delete'));
$defaultAction = $rawAction === 'archive' ? 'archive' : 'delete';

$defaultTargets = array_values(array_intersect(
    ['logs', 'crashes'],
    array_map('trim', explode(',', (string) env('MCLOGCLEANER_DEFAULT_TARGETS', 'logs'))),
));

return [
    'mclogcleaner_text_enabled' => filter_var(env('MCLOGCLEANER_TEXT_ENABLED', true), FILTER_VALIDATE_BOOL),

    'default_mode' => $defaultMode,

    'default_custom_days' => $defaultCustomDays,

    'default_targets' => $defaultTargets ?: ['logs'],

    'default_action' => $defaultAction,
];
