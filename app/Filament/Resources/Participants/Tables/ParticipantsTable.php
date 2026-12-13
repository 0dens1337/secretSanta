<?php

namespace App\Filament\Resources\Participants\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ParticipantsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('draw.title')->label('Розыгрыш')->searchable(),
                TextColumn::make('name')->label('Имя')->searchable(),
                TextColumn::make('telegram_id')->label('Telegram ID')->searchable(),
                TextColumn::make('wish')->label('Пожелание')->limit(50),
                TextColumn::make('recipient.name')->label('Получатель'),
                TextColumn::make('notification_status')->label('Уведомление')->badge(),
            ])
            ->filters([
                //
            ])
            ->recordActions([]);
    }
}
