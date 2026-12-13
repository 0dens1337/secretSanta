<?php

namespace App\Filament\Resources\Draws\Schemas;

use App\Models\Draw;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class DrawForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')->label('Название')->required()->maxLength(255),
                Textarea::make('description')->label('Описание')->maxLength(2000),
                DateTimePicker::make('deadline')->label('Дедлайн регистрации')->required()->after('now')
                    ->disabled(fn (?Draw $record): bool => $record && $record->status !== 'open'),
            ]);
    }
}
