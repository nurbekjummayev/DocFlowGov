<?php

namespace App\Filament\Resources\Attachments\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AttachmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('decision.title')
                    ->label('Decision')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('title')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'nizom' => 'info',
                        'ilova' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('file_name')
                    ->label('File'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->options([
                        'nizom' => 'Nizom',
                        'ilova' => 'Ilova',
                    ]),
                SelectFilter::make('decision_id')
                    ->relationship('decision', 'title')
                    ->label('Decision'),
            ])
            ->recordActions([
                Action::make('open_editor')
                    ->label('Open in Editor')
                    ->icon('heroicon-o-pencil-square')
                    ->url(fn ($record) => route('attachments.editor', $record)),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
