<?php

namespace App\Filament\Resources\Guidelines\Schemas;

use App\Enums\GuidelineStatus;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class GuidelineForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(3)
                    ->schema([
                        Section::make()
                            ->schema([
                                TextInput::make('title')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug($state ?? '' ))),
                                TextInput::make('slug')
                                    ->required()
                                    ->unique('guidelines', 'slug')
                                    ->disabled(),
                                RichEditor::make('content')
                                    ->required()
                                    ->maxLength(10000)
                                    ->helperText('Maximum 10,000 characters')
                                    ->toolbarButtons([
                                        ['h2', 'h3'],
                                        ['bold', 'italic', 'strike', 'link'],
                                        ['bulletList', 'orderedList'],
                                        ['undo', 'redo'],
                                    ])
                                    ->columnSpanFull(),
                        ])
                        ->columnSpan(2),
                        Section::make()
                            ->schema([
                            Select::make('status')
                                ->options(GuidelineStatus::class)
                                ->default('draft')
                                ->required(),
                            ])
                            ->columnSpan(1),
                    ])
                    ->columnSpanFull()
            ]);
    }
}
