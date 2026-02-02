<?php

namespace App\Filament\Resources\Attachments\Schemas;

use App\Models\Decision;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class AttachmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('decision_id')
                    ->label('Decision')
                    ->options(Decision::query()->pluck('title', 'id'))
                    ->required()
                    ->searchable(),
                TextInput::make('title')
                    ->required()
                    ->maxLength(255),
                Select::make('type')
                    ->options([
                        'nizom' => 'Nizom',
                        'ilova' => 'Ilova',
                    ])
                    ->default('ilova')
                    ->required(),
                FileUpload::make('file_path')
                    ->label('Document')
                    ->disk('public')
                    ->directory('attachments')
                    ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.wordprocessingml.document'])
                    ->required()
                    ->downloadable()
                    ->preserveFilenames(),
            ]);
    }
}
