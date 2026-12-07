<img src=".github/pictures/banner.png">

[![GitHub Release](https://img.shields.io/github/v/release/jugglegaming/mclogcleaner?style=flat-square&color=00CCF2)](https://pelican.dev/plugins/mclogcleaner)


McLogCleaner cleans up `.log.gz` files and crash reports in the server’s `logs` and `crash-reports` folders – either by deleting them or by archiving them first.

> **Note:** `latest.log` will always remain intact and is never touched.

## Setup

You install the latest version of McLogCleaner via the [Pelican Hub](https://pelican.dev/plugins/mclogcleaner).

If you want to install McLogCleaner manually, you can [download the latest release](https://github.com/JuggleGaming/mclogcleaner/releases/latest/download/mclogcleaner.zip) directly.

To use this plugin, add `mclogcleaner` as a _feature_ to the egg you want to run it with.

## Cleanup options

The **Clean up logs** button appears on the console page and inside the `logs` and `crash-reports` folders of the file manager. Clicking it opens a dialog with two steps:

1. **Selection**
   - **Files:** logs (`.log.gz`) and/or crash reports (`crash-*.txt`)
   - **Minimum file age:** older than 7 days, older than 30 days, all files, or a custom number of days
2. **Preview:** shows how many files are affected, how much space they take up and the full list of files. Nothing is changed until you click one of the two buttons:
   - **Archive:** packs the files into an archive in the same folder and deletes the originals afterwards
   - **Delete:** deletes the files permanently

After the cleanup, a notification shows how many files were affected and how much space was freed. Click **Show files** to expand the full list of affected files. Every cleanup is recorded in the server's activity log.

### Permissions

The button is only shown to users who are allowed to **read** and **delete** files on the server. The **archive** action additionally requires the permission to **create archives**.

## Plugin settings

In the plugin settings, administrators can configure:

| Setting                      | Description                                                                      | Default    |
| ---------------------------- | -------------------------------------------------------------------------------- | ---------- |
| Enable button text           | Shows the text next to the button icon.                                          | enabled    |
| Preselected files            | Which file types are preselected in the form.                                    | logs       |
| Default action for the command | Whether the command deletes or archives when neither `--delete` nor `--archive` is passed. | delete |
| Preselected minimum file age | 7 days, 30 days, all files, or a custom number of days (1–1095).                 | 7 days     |

The settings are also used by the command below whenever the matching option is omitted.

## Command usage

This command allows server administrators to clean up old log files and crash reports directly from the terminal or via scheduled tasks (cronjobs).

```bash
php artisan mclogcleaner:clean {server_uuid} [--days=7 | --all] [--logs] [--crashes] [--archive | --delete] [--dry-run]
```

| Argument    | Description                                                                          |
| ----------- | ------------------------------------------------------------------------------------ |
| server_uuid | **Required.** The UUID of the server you want to clean up.                           |
| --days      | Only process files older than this number of days. Cannot be combined with `--all`. |
| --all       | Process all matching files regardless of their age.                                  |
| --logs      | Only process compressed log files (`.log.gz`).                                       |
| --crashes   | Only process crash reports (`crash-*.txt`).                                          |
| --archive   | Archive the files before deleting them. Cannot be combined with `--delete`.          |
| --delete    | Delete the files without archiving them.                                             |
| --dry-run   | Simulates the cleanup and lists all affected files without changing anything.        |

If `--days`/`--all`, `--logs`/`--crashes` or `--archive`/`--delete` are omitted, the command uses the values from the [plugin settings](#plugin-settings).

> **Tip:** For cronjobs, pass the options explicitly (e.g. `--days=7 --logs --crashes --delete`) so the job keeps working the same way if the plugin settings are changed later.
