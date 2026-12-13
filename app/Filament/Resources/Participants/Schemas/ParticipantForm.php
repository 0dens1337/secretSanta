<?php

namespace App\Filament\Resources\Participants\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ParticipantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('draw_id')->relationship('draw', 'title')->label('Розыгрыш')->disabled(),
                TextInput::make('telegram_id')->label('Telegram ID')->disabled(),
                TextInput::make('name')->label('Имя')->disabled(),
                Textarea::make('wish')->label('Пожелание')->disabled(),
                Select::make('recipient_id')->relationship('recipient', 'name')->label('Получатель')->disabled(),
                TextInput::make('notification_status')->label('Уведомление')->disabled(),
            ]);
    }
}
