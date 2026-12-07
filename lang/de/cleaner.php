<?php

return [
    'button' => [
        'cleanup_label' => 'Logs bereinigen',
        'cleanup_description' => 'Wähle aus, welche Dateien betroffen sein sollen.',
        'delete_choose_label' => 'Welche Dateien sollen betroffen sein?',
        'delete_choose_logs' => 'Logs (.log.gz)',
        'delete_choose_crash' => 'Absturzberichte (crash-*.txt)',
        'delete_older_than_7' => 'Älter als 7 Tage',
        'delete_older_than_30' => 'Älter als 30 Tage',
        'delete_all' => 'Alle',
        'delete_custom' => 'Benutzerdefiniert (Tage)',
        'delete_custom_label' => 'Dateien älter als (Tage)',
        'min_age_label' => 'Mindestalter der Dateien',
        'show_files' => 'Dateien anzeigen',
        'action' => 'Aktion',
        'action_delete' => 'Dateien endgültig löschen',
        'action_archive' => 'Dateien archivieren (Originale werden gelöscht)',
        'no_logs_found' => 'Keine Dateien entsprechen der Auswahl.',
        'cleanup_successful' => 'Bereinigung erfolgreich!',
        'files_deleted' => ':count Dateien wurden gelöscht.',
        'files_archived' => ':count Dateien wurden archiviert.',
        'dryrun_toggle' => 'Simulation',
        'dryrun_label' => '(Simulation)',
        'dryrun_info' => 'Zeigt an, welche Dateien betroffen wären, ohne etwas zu ändern.',
        'dryrun_successful' => 'Testlauf erfolgreich! :count Dateien wären betroffen.',
        'error_occured_label' => 'Bereinigung fehlgeschlagen!',
        'error_occured_description' => 'Bei der Bereinigung ist ein Fehler aufgetreten. Bitte versuche es später erneut.',
        'space_freed' => ':size wurden freigegeben.',
        'space_would_be_freed' => ':size würden freigegeben.',
    ],

    'settings' => [
        'saved' => 'Einstellungen erfolgreich gespeichert.',
        'label' => 'Aktiviere den Knopftext',
        'default_targets' => 'Vorausgewählte Dateien',
        'default_action' => 'Vorausgewählte Aktion',
        'default_mode' => 'Vorausgewähltes Mindestalter',
    ],

];