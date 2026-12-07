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
        'action' => 'Action',
        'action_delete' => 'Delete files permanently',
        'action_archive' => 'Archive files (originals will be deleted)',
        'no_logs_found' => 'No files matching your selection were found.',
        'cleanup_successful' => 'Cleanup successful!',
        'files_deleted' => ':count files were deleted.',
        'files_archived' => ':count files were archived.',
        'dryrun_toggle' => 'Dry-run',
        'dryrun_label' => '(dry-run)',
        'dryrun_info' => 'Shows which files would be affected without changing anything.',
        'dryrun_successful' => 'Dry-run successful! :count files would be affected.',
        'error_occured_label' => 'Cleanup failed!',
        'error_occured_description' => 'An error occurred during cleanup. Please try again later.',
        'space_freed' => ':size freed.',
        'space_would_be_freed' => ':size would be freed.',
    ],

    'settings' => [
        'saved' => 'Settings successfully saved!',
        'label' => 'Enable button text',
        'default_targets' => 'Preselected files',
        'default_action' => 'Preselected action',
        'default_mode' => 'Preselected minimum file age',
    ],

];