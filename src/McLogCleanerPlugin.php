<?php

namespace JuggleGaming\McLogCleaner;

use App\Contracts\Plugins\HasPluginSettings;
use App\Traits\EnvironmentWriterTrait;
use Filament\Contracts\Plugin;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Panel;
use Illuminate\Support\ServiceProvider;

class McLogCleanerPlugin implements HasPluginSettings, Plugin
{
    use EnvironmentWriterTrait;

    public function getId(): string
    {
        return 'mclogcleaner';
    }

    public function register(Panel $panel): void
    {
        //
    }

    public function boot(Panel $panel): void
    {
        //
    }

    public function getSettingsFormData(): array
    {
        return config('mclogcleaner');
    }

    public function getSettingsForm(): array
    {
        return [
            Toggle::make('mclogcleaner_text_enabled')
                ->label(trans('mclogcleaner::cleaner.settings.label'))
                ->default(fn () => (bool) config('mclogcleaner.mclogcleaner_text_enabled', true)),

            CheckboxList::make('default_targets')
                ->label(trans('mclogcleaner::cleaner.settings.default_targets'))
                ->options([
                    'logs' => trans('mclogcleaner::cleaner.button.delete_choose_logs'),
                    'crashes' => trans('mclogcleaner::cleaner.button.delete_choose_crash'),
                ])
                ->required(),

            Select::make('default_action')
                ->label(trans('mclogcleaner::cleaner.settings.default_action'))
                ->options([
                    'delete' => trans('mclogcleaner::cleaner.button.action_delete'),
                    'archive' => trans('mclogcleaner::cleaner.button.action_archive'),
                ])
                ->required(),

            Select::make('default_mode')
                ->label(trans('mclogcleaner::cleaner.settings.default_mode'))
                ->options([
                    7 => trans('mclogcleaner::cleaner.button.delete_older_than_7'),
                    30 => trans('mclogcleaner::cleaner.button.delete_older_than_30'),
                    -1 => trans('mclogcleaner::cleaner.button.delete_all'),
                    'custom' => trans('mclogcleaner::cleaner.button.delete_custom'),
                ])
                ->required()
                ->live(),

            TextInput::make('default_custom_days')
                ->label(trans('mclogcleaner::cleaner.button.delete_custom_label'))
                ->numeric()
                ->integer()
                ->minValue(1)
                ->maxValue(1095)
                ->required(fn ($get) => $get('default_mode') === 'custom')
                ->visible(fn ($get) => $get('default_mode') === 'custom'),
        ];
    }

    public function saveSettings(array $data): void
    {
        $this->writeToEnvironment([
            'MCLOGCLEANER_TEXT_ENABLED' => $data['mclogcleaner_text_enabled'] ? 'true' : 'false',
            'MCLOGCLEANER_DEFAULT_TARGETS' => implode(',', $data['default_targets'] ?? ['logs']),
            'MCLOGCLEANER_DEFAULT_ACTION' => ($data['default_action'] ?? 'delete') === 'archive' ? 'archive' : 'delete',
            'MCLOGCLEANER_DEFAULT_MODE' => ($data['default_mode'] ?? 7) === 'custom' ? 'custom' : (string) (int) ($data['default_mode'] ?? 7),
            'MCLOGCLEANER_DEFAULT_CUSTOM_DAYS' => (string) min(1095, max(1, (int) ($data['default_custom_days'] ?? config('mclogcleaner.default_custom_days', 14)))),
        ]);

        Notification::make()
            ->title('McLogCleaner')
            ->body(trans('mclogcleaner::cleaner.settings.saved'))
            ->success()
            ->send();
    }
}
