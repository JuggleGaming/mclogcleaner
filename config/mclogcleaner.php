<?php

$defaultMode = (string) env('MCLOGCLEANER_DEFAULT_MODE', '7');
$defaultMode = $defaultMode === 'custom' ? 'custom' : (int) $defaultMode;

$defaultCustomDays = (int) env('MCLOGCLEANER_DEFAULT_CUSTOM_DAYS', 14);

$defaultAction = (string) env('MCLOGCLEANER_DEFAULT_ACTION', 'delete');

$defaultTargets = array_values(array_intersect(
    ['logs', 'crashes'],
    explode(',', (string) env('MCLOGCLEANER_DEFAULT_TARGETS', 'logs')),
));

return [
    'mclogcleaner_text_enabled' => filter_var(env('MCLOGCLEANER_TEXT_ENABLED', true), FILTER_VALIDATE_BOOL),

    'default_mode' => in_array($defaultMode, [7, 30, -1, 'custom'], true) ? $defaultMode : 7,

    'default_custom_days' => min(1095, max(1, $defaultCustomDays)),

    'default_targets' => $defaultTargets ?: ['logs'],

    'default_action' => in_array($defaultAction, ['delete', 'archive'], true) ? $defaultAction : 'delete',
];
