<?php

return [
    'button' => [
        'cleanup_label' => 'Clean up logs',
        'cleanup_description' => 'Choose which files should be affected.',
        'delete_choose_label' => 'Which files should be affected?',
        'delete_choose_logs' => 'Logs (.log.gz)',
        'delete_choose_crash' => 'Crash reports (crash-*.txt)',
        'delete_older_than_7' => 'Older than 7 days',
        'delete_older_than_30' => 'Older than 30 days',
        'delete_all' => 'All',
        'delete_custom' => 'Custom (days)',
        'delete_custom_label' => 'Files older than (days)',
        'min_age_label' => 'Minimum file age',
        'show_files' => 'Show files',
        'button_archive' => 'Archive',
        'button_delete' => 'Delete',
        'preview_summary' => ':count files (:size) are affected.',
        'preview_hint' => 'Delete frees the space permanently. Archive packs the files into an archive in the same folder and deletes the originals afterwards.',
        'preview_hint_delete_only' => 'Delete frees the space permanently.',
        'preview_all_warning' => 'Caution: "All" also includes recent logs, for example from today.',
        'step_selection' => 'Selection',
        'step_preview' => 'Preview',
        'action_delete' => 'Delete files permanently',
        'action_archive' => 'Archive files (originals will be deleted)',
        'no_logs_found' => 'No files matching your selection were found.',
        'cleanup_successful' => 'Cleanup successful!',
        'files_deleted' => ':count files were deleted.',
        'files_archived' => ':count files were archived.',
        'error_occured_label' => 'Cleanup failed!',
        'error_occured_description' => 'An error occurred during cleanup. Please try again later.',
        'space_freed' => ':size freed.',
    ],

    'settings' => [
        'saved' => 'Settings successfully saved!',
        'label' => 'Enable button text',
        'default_targets' => 'Preselected files',
        'default_action' => 'Default action for the command',
        'default_mode' => 'Preselected minimum file age',
    ],

];