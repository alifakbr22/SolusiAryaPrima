<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Schemas\Schema;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use UnitEnum;

class ManageHeroBanner extends Page implements HasForms
{
    use InteractsWithForms;

    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-photo';

    protected static \UnitEnum|string|null $navigationGroup = 'Configuration';

    protected static ?string $navigationLabel = 'Ubah Banner Hero';

    protected static ?string $title = 'Ubah Banner Hero';

    protected static ?string $slug = 'manage-hero-banner';

    protected string $view = 'filament.pages.manage-hero-banner';

    protected static ?int $navigationSort = -10;

    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return (bool) $user?->is_active && (bool) $user?->can('manage_hero_banner');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $setting = Setting::first();

        if ($setting) {
            $this->data = $setting->toArray();
        }
        else {
            $this->data = [];
        }
    }

    public function form(Schema $form): Schema
    {
        return $form
            ->statePath('data')
            ->schema([
            TextInput::make('hero_badge')
            ->label('Hero Badge')
            ->placeholder('#SolusiTeknologiTerpadu'),
            TextInput::make('hero_title')
            ->label('Hero Title'),
            Textarea::make('hero_description')
            ->label('Hero Description')
            ->columnSpanFull(),
            FileUpload::make('hero_bg')
            ->label('Hero Background Image')
            ->image()
            ->disk('public')
            ->directory('settings')
            ->helperText('Jika diisi, gambar ini akan menggantikan animasi background hero.')
            ->columnSpanFull(),
        ])
            ->columns(['lg' => 2]);
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
            ->label(__('filament-panels::resources/pages/edit-record.form.actions.save.label'))
            ->submit('save'),
        ];
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        try {
            $data = $this->form->getState();

            $setting = Setting::first();
            if ($setting) {
                $setting->update($data);
            }
            else {
                Setting::create($data);
            }

            Notification::make()
                ->success()
                ->title(__('filament-panels::resources/pages/edit-record.notifications.saved.title'))
                ->send();
        }
        catch (\Exception $exception) {
            Notification::make()
                ->danger()
                ->title('Error saving changes')
                ->body($exception->getMessage())
                ->send();
        }
    }
}