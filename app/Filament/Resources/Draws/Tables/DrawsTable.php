<?php

namespace App\Filament\Resources\Draws\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DrawsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Розыгрыш')->searchable(),
                TextColumn::make('deadline')->label('Дедлайн')->dateTime()->sortable(),
                TextColumn::make('participants_count')->counts('participants')->label('Участников'),
                TextColumn::make('status')->label('Статус')->badge(),
                TextColumn::make('drawn_at')->label('Жеребьёвка')->dateTime(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
