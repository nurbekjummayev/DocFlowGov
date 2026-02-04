<?php

namespace App\Filament\Resources\Sections\Pages;

use App\Filament\Resources\Sections\SectionResource;
use App\Models\Section;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Schemas\Components\Section as InfolistSection;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;

class ViewSection extends ViewRecord
{
    protected static string $resource = SectionResource::class;

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                InfolistSection::make('Topshiriq ma\'lumotlari')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('title')
                                    ->label('Sarlavha'),

                                TextEntry::make('attachment.title')
                                    ->label('Hujjat'),

                                TextEntry::make('status')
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
                            ]),

                        Grid::make(3)
                            ->schema([
                                TextEntry::make('deadline')
                                    ->label('Muddat')
                                    ->date('d.m.Y')
                                    ->suffix(function (Section $record): ?string {
                                        if (! $record->deadline) {
                                            return null;
                                        }

                                        $now = Carbon::now()->startOfDay();
                                        $deadline = $record->deadline->startOfDay();
                                        $diff = $now->diffInDays($deadline, false);

                                        if ($record->status === 'completed') {
                                            return ' (Bajarildi)';
                                        }

                                        if ($diff < 0) {
                                            return ' (' . abs($diff) . ' kun o\'tib ketdi!)';
                                        }

                                        if ($diff === 0) {
                                            return ' (Bugun!)';
                                        }

                                        return ' (' . $diff . ' kun qoldi)';
                                    }),

                                TextEntry::make('creator.name')
                                    ->label('Yaratuvchi'),

                                TextEntry::make('created_at')
                                    ->label('Yaratilgan')
                                    ->dateTime('d.m.Y H:i'),
                            ]),

                        TextEntry::make('description')
                            ->label('Tavsif')
                            ->columnSpanFull()
                            ->placeholder('Tavsif yo\'q'),
                    ]),

                InfolistSection::make('Belgilangan matn')
                    ->schema([
                        TextEntry::make('selected_text')
                            ->label('')
                            ->columnSpanFull(),
                    ])
                    ->collapsible(),

                InfolistSection::make('Bajaruvchilar')
                    ->schema([
                        RepeatableEntry::make('assignments')
                            ->label('')
                            ->schema([
                                Grid::make(4)
                                    ->schema([
                                        TextEntry::make('user.name')
                                            ->label('Ism'),

                                        TextEntry::make('status')
                                            ->label('Holat')
                                            ->badge()
                                            ->color(fn (string $state): string => match ($state) {
                                                'pending' => 'warning',
                                                'viewed' => 'info',
                                                'completed' => 'success',
                                                default => 'gray',
                                            })
                                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                                'pending' => 'Ko\'rilmagan',
                                                'viewed' => 'Ko\'rildi',
                                                'completed' => 'Bajarildi',
                                                default => $state,
                                            }),

                                        TextEntry::make('viewed_at')
                                            ->label('Ko\'rilgan')
                                            ->dateTime('d.m.Y H:i')
                                            ->placeholder('-'),

                                        TextEntry::make('completed_at')
                                            ->label('Bajarilgan')
                                            ->dateTime('d.m.Y H:i')
                                            ->placeholder('-'),
                                    ]),
                            ])
                            ->columnSpanFull(),
                    ])
                    ->visible(fn (Section $record) => $record->assignees->isNotEmpty()),

                InfolistSection::make('Izohlar')
                    ->schema([
                        RepeatableEntry::make('comments')
                            ->label('')
                            ->schema([
                                Group::make([
                                    TextEntry::make('user.name')
                                        ->label('')
                                        ->weight('bold'),

                                    TextEntry::make('content')
                                        ->label(''),
                                ]),
                            ])
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('addComment')
                ->label('Izoh qo\'shish')
                ->icon('heroicon-o-chat-bubble-left-ellipsis')
                ->form([
                    Textarea::make('content')
                        ->label('Izoh matni')
                        ->required()
                        ->rows(3)
                        ->placeholder('Izohingizni yozing...'),
                ])
                ->action(function (array $data, Section $record): void {
                    $record->comments()->create([
                        'user_id' => auth()->id(),
                        'content' => $data['content'],
                    ]);

                    Notification::make()
                        ->title('Izoh qo\'shildi')
                        ->success()
                        ->send();
                }),

            Action::make('markCompleted')
                ->label('Bajarildi')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (Section $record) => $record->status !== 'completed')
                ->action(function (Section $record): void {
                    $assignment = $record->assignments()
                        ->where('user_id', auth()->id())
                        ->first();

                    if ($assignment) {
                        $assignment->markAsCompleted();
                    }

                    $record->updateStatusFromAssignments();

                    Notification::make()
                        ->title('Topshiriq bajarildi')
                        ->success()
                        ->send();
                }),

            Action::make('openDocument')
                ->label('Hujjatni ochish')
                ->icon('heroicon-o-document-text')
                ->url(fn (Section $record) => route('attachments.editor', $record->attachment_id))
                ->openUrlInNewTab(),

            EditAction::make(),
        ];
    }
}
