## McLogCleaner 1.6.0

### New
- **Plugin settings for defaults:** preselect the files (logs / crash reports), the action (delete / archive) and the minimum file age (7 days, 30 days, all files or a custom number of days).
- **List of affected files:** the result notification now contains an expandable list of all affected files – also for dry-runs.
- **Freed space:** the result notification and the command now show how much disk space was (or would be) freed.
- **Command options:** `mclogcleaner:clean` now supports `--all`, `--archive` and `--delete`.

### Changed
- **Permissions:** the button is only shown to users who may read and delete files on the server. The archive action additionally requires the archive permission.
- ⚠️ **Command defaults:** options that are omitted now use the plugin settings instead of fixed values. Previously the command processed **logs and crash reports older than 7 days**; with the default settings it now processes **only logs** older than 7 days. If you run the command as a cronjob, pass `--logs --crashes --days=7 --delete` explicitly to keep the old behaviour.

### Fixed / Background
- Typos in the English and German translations.
- Cleanup logic shared between the button and the command.
