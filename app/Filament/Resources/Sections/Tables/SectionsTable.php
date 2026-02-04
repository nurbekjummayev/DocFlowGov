<?php

namespace App\Filament\Resources\Sections\Tables;

use App\Models\Section;
use Carbon\Carbon;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SectionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Sarlavha')
                    ->searchable()
                    ->limit(40)
                    ->tooltip(fn (Section $record) => $record->title),

                TextColumn::make('attachment.title')
                    ->label('Hujjat')
                    ->searchable()
                    ->limit(30),

                TextColumn::make('assignees.name')
                    ->label('Bajaruvchilar')
                    ->badge()
                    ->separator(', ')
                    ->limitList(2)
                    ->expandableLimitedList(),

                TextColumn::make('status')
                    ->label('Holat')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'in_progress' => 'info',
                        'completed' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Kutilmoqda',
                        'in_progress' => 'Jarayonda',
                        'completed' => 'Bajarildi',
                        default => $state,
                    }),

                TextColumn::make('deadline')
                    ->label('Muddat')
                    ->date('d.m.Y')
                    ->description(function (Section $record): ?string {
                        if (! $record->deadline) {
                            return null;
                        }

                        $now = Carbon::now()->startOfDay();
                        $deadline = $record->deadline->startOfDay();
                        $diff = $now->diffInDays($deadline, false);

                        if ($record->status === 'completed') {
                            return '✓ Bajarildi';
                        }

                        if ($diff < 0) {
                            return abs($diff).' kun o\'tib ketdi!';
                        }

                        if ($diff === 0) {
                            return 'Bugun!';
                        }

                        if ($diff === 1) {
                            return 'Ertaga';
                        }

                        return $diff.' kun qoldi';
                    })
                    ->color(function (Section $record): ?string {
                        if (! $record->deadline || $record->status === 'completed') {
                            return null;
                        }

                        $now = Carbon::now()->startOfDay();
                        $deadline = $record->deadline->startOfDay();
                        $diff = $now->diffInDays($deadline, false);

                        if ($diff < 0) {
                            return 'danger';
                        }

                        if ($diff <= 2) {
                            return 'warning';
                        }

                        return 'success';
                    })
                    ->sortable(),

                TextColumn::make('comments_count')
                    ->label('Izohlar')
                    ->counts('comments')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('creator.name')
                    ->label('Yaratuvchi')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Yaratilgan')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('deadline', 'asc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Holat')
                    ->options([
                        'pending' => 'Kutilmoqda',
                        'in_progress' => 'Jarayonda',
                        'completed' => 'Bajarildi',
                    ]),

                SelectFilter::make('overdue')
                    ->label('Muddat')
                    ->options([
                        'overdue' => 'Muddati o\'tgan',
                        'today' => 'Bugun',
                        'upcoming' => 'Kelayotgan',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'overdue' => $query->where('deadline', '<', now()->startOfDay())
                                ->where('status', '!=', 'completed'),
                            'today' => $query->whereDate('deadline', now()->toDateString()),
                            'upcoming' => $query->where('deadline', '>', now()->startOfDay())
                                ->where('deadline', '<=', now()->addDays(7)),
                            default => $query,
                        };
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
