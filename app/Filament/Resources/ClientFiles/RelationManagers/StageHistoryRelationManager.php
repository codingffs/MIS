<?php

namespace App\Filament\Resources\ClientFiles\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StageHistoryRelationManager extends RelationManager
{
    protected static string $relationship = 'stageHistory';

    protected static ?string $title = 'Stage History Timeline';

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('changed_at', 'desc')
            ->columns([
                TextColumn::make('changed_at')->label('Date & Time')->dateTime('d M Y, h:i A')->sortable(),
                TextColumn::make('fromStage.code')->label('From')->badge()->placeholder('Start'),
                TextColumn::make('toStage.code')
                    ->label('To')
                    ->formatStateUsing(fn ($record) => $record->toStage ? "{$record->toStage->code} - {$record->toStage->name}" : '—')
                    ->badge()
                    ->color('primary'),
                TextColumn::make('user.name')->label('Changed By')->placeholder('System'),
                TextColumn::make('remark')->label('Remark / Reason')->wrap(),
            ]);
    }
}
