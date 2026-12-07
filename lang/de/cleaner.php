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
        'button_archive' => 'Archivieren',
        'button_delete' => 'Löschen',
        'preview_summary' => ':count Dateien (:size) sind betroffen.',
        'preview_hint' => 'Löschen gibt den Speicher endgültig frei. Archivieren packt die Dateien in ein Archiv im selben Ordner und löscht danach die Originale.',
        'preview_hint_delete_only' => 'Löschen gibt den Speicher endgültig frei.',
        'preview_all_warning' => 'Achtung: „Alle“ erfasst auch aktuelle Logs, zum Beispiel von heute.',
        'step_selection' => 'Auswahl',
        'step_preview' => 'Vorschau',
        'action_delete' => 'Dateien endgültig löschen',
        'action_archive' => 'Dateien archivieren (Originale werden gelöscht)',
        'no_logs_found' => 'Keine Dateien entsprechen der Auswahl.',
        'cleanup_successful' => 'Bereinigung erfolgreich!',
        'files_deleted' => ':count Dateien wurden gelöscht.',
        'files_archived' => ':count Dateien wurden archiviert.',
        'error_occured_label' => 'Bereinigung fehlgeschlagen!',
        'error_occured_description' => 'Bei der Bereinigung ist ein Fehler aufgetreten. Bitte versuche es später erneut.',
        'space_freed' => ':size wurden freigegeben.',
    ],

    'settings' => [
        'saved' => 'Einstellungen erfolgreich gespeichert.',
        'label' => 'Aktiviere den Knopftext',
        'default_targets' => 'Vorausgewählte Dateien',
        'default_action' => 'Standardaktion für die Kommandozeile',
        'default_mode' => 'Vorausgewähltes Mindestalter',
    ],

];