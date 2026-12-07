<?php

namespace JuggleGaming\McLogCleaner\Filament\Components\Actions;

use App\Enums\SubuserPermission;
use App\Models\Server;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Support\Enums\Size;
use Illuminate\Support\HtmlString;
use JuggleGaming\McLogCleaner\Services\CleanupCandidates;
use JuggleGaming\McLogCleaner\Services\LogCleaner;
use RuntimeException;
use Throwable;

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

        $this->icon('tabler-eraser');
        $this->color('gray');
        $this->size(Size::ExtraLarge);
        $this->modalHeading('McLogCleaner')
            ->modalDescription(fn () => trans('mclogcleaner::cleaner.button.cleanup_description'))
            ->modifyWizardUsing(fn (Wizard $wizard) => $wizard->submitAction(new HtmlString(
                '<div style="display: flex; gap: 0.75rem; flex-wrap: wrap">'
                . (self::canArchive() ? $this->makeModalSubmitAction('archive', ['action' => 'archive'])
                    ->label(trans('mclogcleaner::cleaner.button.button_archive'))
                    ->icon('tabler-file-zip')
                    ->color('gray')
                    ->toHtml() : '')
                . $this->makeModalSubmitAction('delete', ['action' => 'delete'])
                    ->label(trans('mclogcleaner::cleaner.button.button_delete'))
                    ->icon('tabler-trash')
                    ->color('danger')
                    ->toHtml()
                . '</div>'
            )))
            ->steps([
                Step::make('selection')
                    ->label(fn () => trans('mclogcleaner::cleaner.button.step_selection'))
                    ->schema([
                        CheckboxList::make('targets')
                            ->label(fn () => trans('mclogcleaner::cleaner.button.delete_choose_label'))
                            ->options(fn () => [
                                'logs' => __('mclogcleaner::cleaner.button.delete_choose_logs'),
                                'crashes' => __('mclogcleaner::cleaner.button.delete_choose_crash'),
                            ])
                            ->default(fn () => config('mclogcleaner.default_targets', ['logs']))
                            ->required(),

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
                            ->live(),

                        TextInput::make('custom_days')
                            ->label(fn () => trans('mclogcleaner::cleaner.button.delete_custom_label'))
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(1095)
                            ->placeholder('14')
                            ->default(fn () => config('mclogcleaner.default_custom_days', 14))
                            ->required(fn ($get) => $get('mode') === 'custom')
                            ->visible(fn ($get) => $get('mode') === 'custom'),
                    ])
                    ->afterValidation(function ($get, $set) {
                        $set('preview', self::buildPreview($get('targets') ?? [], $get('mode'), $get('custom_days')));
                    }),

                Step::make('preview')
                    ->label(fn () => trans('mclogcleaner::cleaner.button.step_preview'))
                    ->schema([
                        Hidden::make('preview')->dehydrated(false),

                        Callout::make(fn () => trans('mclogcleaner::cleaner.button.preview_all_warning'))
                            ->warning()
                            ->visible(fn ($get) => (int) $get('mode') === -1 && ! empty($get('preview')['paths'] ?? [])),

                        Html::make(fn ($get) => self::previewHtml($get('preview'))),
                    ]),
            ]);

        $this->action(function (array $data, array $arguments, Action $action) {
            /** @var Server|null $server */
            $server = Filament::getTenant();
            if (! $server) return;

            if (! in_array($arguments['action'] ?? null, ['archive', 'delete'], true)) {
                $action->halt();
            }

            $actionType = $arguments['action'];

            abort_if($actionType === 'archive' && ! self::canArchive(), 403);

            $cleaner = app(LogCleaner::class);

            try {
                $candidates = self::findCandidates($server, $data['targets'] ?? [], $data['mode'] ?? 7, $data['custom_days'] ?? null);

                foreach ($candidates->errors as $error) {
                    report($error);
                }

                if (! empty($candidates->errors) && $candidates->isEmpty()) {
                    throw new RuntimeException('Could not read selected directories: ' . implode(', ', array_keys($candidates->errors)));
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

            } catch (Throwable $e) {
                report($e);
                Notification::make()
                    ->title(trans('mclogcleaner::cleaner.button.error_occured_label'))
                    ->body(trans('mclogcleaner::cleaner.button.error_occured_description'))
                    ->danger()
                    ->send();
            }
        });
    }

    /**
     * Translates the form values into a LogCleaner lookup.
     */
    private static function findCandidates(Server $server, array $targets, int|string|null $mode, mixed $customDays): CleanupCandidates
    {
        $days = match (true) {
            $mode === 'custom' => max(1, (int) $customDays),
            (int) $mode === -1 => null,
            default => (int) $mode,
        };

        return app(LogCleaner::class)->findFiles(
            $server,
            logs: in_array('logs', $targets, true),
            crashes: in_array('crashes', $targets, true),
            days: $days,
        );
    }

    /**
     * @return array{paths: list<string>, bytes: int, failed: bool}
     */
    private static function buildPreview(array $targets, int|string|null $mode, mixed $customDays): array
    {
        /** @var Server|null $server */
        $server = Filament::getTenant();
        if (! $server) {
            return ['paths' => [], 'bytes' => 0, 'failed' => true];
        }

        $candidates = self::findCandidates($server, $targets, $mode, $customDays);

        foreach ($candidates->errors as $error) {
            report($error);
        }

        return [
            'paths' => $candidates->paths(),
            'bytes' => $candidates->bytes,
            'failed' => ! empty($candidates->errors) && $candidates->isEmpty(),
        ];
    }

    private static function previewHtml(?array $preview): string
    {
        if ($preview === null) {
            return '';
        }

        if ($preview['failed'] ?? false) {
            return '<p>' . e(trans('mclogcleaner::cleaner.button.error_occured_description')) . '</p>';
        }

        $paths = $preview['paths'] ?? [];

        if (empty($paths)) {
            return '<p>' . e(trans('mclogcleaner::cleaner.button.no_logs_found')) . '</p>';
        }

        $summary = trans('mclogcleaner::cleaner.button.preview_summary', [
            'count' => count($paths),
            'size' => convert_bytes_to_readable((int) ($preview['bytes'] ?? 0)),
        ]);

        $hint = trans(self::canArchive()
            ? 'mclogcleaner::cleaner.button.preview_hint'
            : 'mclogcleaner::cleaner.button.preview_hint_delete_only');

        return '<p style="font-weight: 600">' . e($summary) . '</p>'
            . '<p style="margin-top: 0.25rem; opacity: 0.8">' . e($hint) . '</p>'
            . self::fileListHtml($paths, open: true);
    }

    /**
     * List of affected files. Every file name is escaped.
     *
     * @param  list<string>  $paths
     */
    private static function fileListHtml(array $paths, bool $open = false): string
    {
        $items = collect($paths)
            ->map(fn (string $path) => '<li><code>' . e($path) . '</code></li>')
            ->implode('');

        return '<details style="margin-top: 0.5rem"' . ($open ? ' open' : '') . '>'
            . '<summary style="cursor: pointer">' . e(trans('mclogcleaner::cleaner.button.show_files')) . '</summary>'
            . '<ul style="margin-top: 0.25rem; max-height: 12rem; overflow-y: auto">' . $items . '</ul>'
            . '</details>';
    }

    private static function canArchive(): bool
    {
        $server = Filament::getTenant();

        return $server && user()?->can(SubuserPermission::FileArchive, $server);
    }
}
