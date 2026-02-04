<?php

namespace App\Filament\Resources\Sections\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SectionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Asosiy ma\'lumotlar')
                    ->schema([
                        Select::make('attachment_id')
                            ->relationship('attachment', 'title')
                            ->label('Hujjat')
                            ->required()
                            ->searchable()
                            ->preload(),

                        TextInput::make('title')
                            ->label('Sarlavha')
                            ->required()
                            ->maxLength(255),

                        Textarea::make('description')
                            ->label('Tavsif')
                            ->rows(3)
                            ->columnSpanFull(),

                        Select::make('status')
                            ->label('Holat')
                            ->options([
                                'pending' => 'Kutilmoqda',
                                'in_progress' => 'Jarayonda',
                                'completed' => 'Bajarildi',
                            ])
                            ->required()
                            ->default('pending'),

                        DatePicker::make('deadline')
                            ->label('Muddat')
                            ->minDate(now()),
                    ])
                    ->columns(2),

                Section::make('Bajaruvchilar')
                    ->schema([
                        Select::make('assignee_ids')
                            ->label('Bajaruvchilarni tanlang')
                            ->relationship('assignees', 'name')
                            ->multiple()
                            ->searchable()
                            ->preload(),
                    ]),

                Section::make('Hujjat ma\'lumotlari')
                    ->schema([
                        Textarea::make('selected_text')
                            ->label('Belgilangan matn')
                            ->rows(4)
                            ->columnSpanFull(),

                        TextInput::make('bookmark_start')
                            ->label('Bookmark')
                            ->disabled()
                            ->dehydrated(),

                        TextInput::make('highlight_color')
                            ->label('Rang')
                            ->default('#FFFF00')
                            ->disabled()
                            ->dehydrated(),
                    ])
                    ->columns(2)
                    ->collapsed()
                    ->collapsible(),
            ]);
    }
}
