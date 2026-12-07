<?php

namespace JuggleGaming\McLogCleaner\Filament\Components\Actions;

use App\Enums\SubuserPermission;
use App\Models\Server;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Size;
use JuggleGaming\McLogCleaner\Services\LogCleaner;

class McLogCleanAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'clean_logs';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->hidden(function () {
            /** @var Server|null $server */
            $server = Filament::getTenant();
            if (! $server) {
                return true;
            }
            $server->loadMissing('egg');
            $features = $server->egg->features ?? [];

            return ! in_array('mclogcleaner', $features, true);
        });

        $this->authorize(function () {
            $server = Filament::getTenant();

            return $server
                && user()?->can(SubuserPermission::FileRead, $server)
                && user()?->can(SubuserPermission::FileDelete, $server);
        });

        $this->label(function () {
            return config('mclogcleaner.mclogcleaner_text_enabled') ? trans('mclogcleaner::cleaner.button.cleanup_label') : '';
        });

        $this->icon('tabler-trash');
        $this->color('danger');
        $this->size(Size::ExtraLarge);
        $this->requiresConfirmation()
            ->modalHeading('McLogCleaner')
            ->modalDescription(fn () => trans('mclogcleaner::cleaner.button.cleanup_description'))
            ->modalSubmitActionLabel(fn () => trans('mclogcleaner::cleaner.button.cleanup_label'))
            ->form([
                CheckboxList::make('targets')
                    ->label(fn () => trans('mclogcleaner::cleaner.button.delete_choose_label'))
                    ->options(fn () => [
                        'logs' => __('mclogcleaner::cleaner.button.delete_choose_logs'),
                        'crashes' => __('mclogcleaner::cleaner.button.delete_choose_crash'),
                    ])
                    ->default(fn () => config('mclogcleaner.default_targets', ['logs']))
                    ->required(),

                Select::make('action_type')
                    ->label(fn () => trans('mclogcleaner::cleaner.button.action'))
                    ->options(fn () => array_filter([
                        'delete' => __('mclogcleaner::cleaner.button.action_delete'),
                        'archive' => self::canArchive()
                            ? __('mclogcleaner::cleaner.button.action_archive')
                            : null,
                    ]))
                    ->default(fn () => config('mclogcleaner.default_action') === 'archive' && self::canArchive()
                        ? 'archive'
                        : 'delete')
                    ->required()
                    ->reactive(),

                Select::make('mode')
                    ->label(fn () => trans('mclogcleaner::cleaner.button.min_age_label'))
                    ->options(fn () => [
                        7 => __('mclogcleaner::cleaner.button.delete_older_than_7'),
                        30 => __('mclogcleaner::cleaner.button.delete_older_than_30'),
                        -1 => __('mclogcleaner::cleaner.button.delete_all'),
                        'custom' => __('mclogcleaner::cleaner.button.delete_custom'),
                    ])
                    ->default(fn () => config('mclogcleaner.default_mode', 7))
                    ->required()
                    ->reactive(),

                TextInput::make('custom_days')
                    ->label(fn () => trans('mclogcleaner::cleaner.button.delete_custom_label'))
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(1095)
                    ->placeholder('14')
                    ->default(fn () => config('mclogcleaner.default_custom_days', 14))
                    ->required(fn ($get) => $get('mode') === 'custom')
                    ->visible(fn ($get) => $get('mode') === 'custom'),

                Toggle::make('dry_run')
                    ->label(fn () => trans('mclogcleaner::cleaner.button.dryrun_toggle'))
                    ->helperText(fn () => trans('mclogcleaner::cleaner.button.dryrun_info'))
                    ->default(false),
            ]);

        $this->action(function (array $data) {
            /** @var Server|null $server */
            $server = Filament::getTenant();
            if (! $server) return;

            $mode = $data['mode'];
            $targets = $data['targets'];
            $actionType = $data['action_type'] ?? 'delete';
            $isDryRun = $data['dry_run'] ?? false;

            abort_if($actionType === 'archive' && ! self::canArchive(), 403);

            if ($mode !== 'custom') {
                $mode = (int) $mode;
            }
            if ($mode === 'custom') {
                $days = max(1, (int) $data['custom_days']);
            } elseif ($mode === -1) {
                $days = 0;
            } else {
                $days = $mode;
            }

            $cleaner = app(LogCleaner::class);

            try {
                $candidates = $cleaner->findFiles(
                    $server,
                    logs: in_array('logs', $targets, true),
                    crashes: in_array('crashes', $targets, true),
                    days: $days === 0 ? null : $days,
                );

                foreach ($candidates->errors as $error) {
                    report($error);
                }

                if (! empty($candidates->errors) && $candidates->isEmpty()) {
                    throw new \RuntimeException('Could not read selected directories: ' . implode(', ', array_keys($candidates->errors)));
                }

                if ($candidates->isEmpty()) {
                    Notification::make()
                        ->title('McLogCleaner')
                        ->body(trans('mclogcleaner::cleaner.button.no_logs_found'))
                        ->success()
                        ->send();
                    return;
                }

                $count = $candidates->count();

                if ($isDryRun) {
                    $dryRunMessage = trans('mclogcleaner::cleaner.button.dryrun_successful', ['count' => $count]);

                    // Archiving keeps the data, so no space would be freed.
                    if ($actionType !== 'archive') {
                        $dryRunMessage .= ' ' . trans('mclogcleaner::cleaner.button.space_would_be_freed', [
                            'size' => convert_bytes_to_readable($candidates->bytes),
                        ]);
                    }

                    Notification::make()
                        ->title('McLogCleaner ' . trans('mclogcleaner::cleaner.button.dryrun_label'))
                        ->body(e($dryRunMessage) . self::fileListHtml($candidates->paths()))
                        ->info()
                        ->persistent()
                        ->send();
                    return;
                }

                if ($actionType === 'archive') {
                    $cleaner->archive($server, $candidates);
                }

                $cleaner->delete($server, $candidates);

                $successMessage = $actionType === 'archive'
                    ? trans('mclogcleaner::cleaner.button.files_archived', ['count' => $count])
                    : trans('mclogcleaner::cleaner.button.files_deleted', ['count' => $count])
                        . ' ' . trans('mclogcleaner::cleaner.button.space_freed', [
                            'size' => convert_bytes_to_readable($candidates->bytes),
                        ]);

                Notification::make()
                    ->title(trans('mclogcleaner::cleaner.button.cleanup_successful'))
                    ->body(e($successMessage) . self::fileListHtml($candidates->paths()))
                    ->success()
                    ->persistent()
                    ->send();

            } catch (\Throwable $e) {
                report($e);
                Notification::make()
                    ->title(trans('mclogcleaner::cleaner.button.error_occured_label'))
                    ->body(trans('mclogcleaner::cleaner.button.error_occured_description'))
                    ->danger()
                    ->send();
            }
        });
    }

    private static function fileListHtml(array $paths): string
    {
        $items = collect($paths)
            ->map(fn (string $path) => '<li><code>' . e($path) . '</code></li>')
            ->implode('');

        return '<details style="margin-top: 0.5rem">'
            . '<summary style="cursor: pointer">' . e(trans('mclogcleaner::cleaner.button.show_files')) . '</summary>'
            . '<ul style="margin-top: 0.25rem; max-height: 12rem; overflow-y: auto">' . $items . '</ul>'
            . '</details>';
    }

    private static function canArchive(): bool
    {
        $server = Filament::getTenant();

        return $server && (bool) user()?->can(SubuserPermission::FileArchive, $server);
    }
}
