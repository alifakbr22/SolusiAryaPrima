<?php

namespace App\Filament\Resources\ActivityLogs\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Spatie\Activitylog\Models\Activity;

class ActivityLogInfolist
{
    /** @var list<string> */
    private const SENSITIVE_KEYS = [
        'password',
        'remember_token',
        'token',
        'secret',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Ringkasan Aktivitas')
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Waktu')
                            ->dateTime('d M Y H:i:s'),
                        TextEntry::make('causer.name')
                            ->label('Pengguna')
                            ->placeholder('Sistem'),
                        TextEntry::make('log_name')
                            ->label('Modul')
                            ->badge(),
                        TextEntry::make('event')
                            ->label('Aksi')
                            ->badge(),
                        TextEntry::make('description')
                            ->label('Aktivitas')
                            ->columnSpanFull(),
                        TextEntry::make('subject_type')
                            ->label('Objek')
                            ->formatStateUsing(fn (?string $state, Activity $record): string => $state ? class_basename($state) . ' #' . $record->subject_id : '-')
                            ->placeholder('-'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                Section::make('Detail Perubahan')
                    ->schema([
                        TextEntry::make('properties')
                            ->hiddenLabel()
                            ->formatStateUsing(function ($state): string {
                                $array = is_object($state) && method_exists($state, 'toArray')
                                    ? $state->toArray()
                                    : (is_array($state) ? $state : []);

                                $sanitized = self::sanitize($array);

                                return json_encode($sanitized, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
                            })
                            ->extraAttributes(['class' => 'font-mono text-xs whitespace-pre-wrap break-all'])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Pastikan data sensitif tidak pernah ditampilkan di log.
     *
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private static function sanitize(array $data): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SENSITIVE_KEYS, true)) {
                $clean[$key] = '[REDACTED]';
                continue;
            }

            $clean[$key] = is_array($value) ? self::sanitize($value) : $value;
        }

        return $clean;
    }
}
