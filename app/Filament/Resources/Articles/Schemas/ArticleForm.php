<?php

namespace App\Filament\Resources\Articles\Schemas;

use App\Enums\ArticleStatus;
use App\Models\Group;
use App\Models\User;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ArticleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(['default' => 1, 'md' => 3])
                    ->columnSpanFull()
                    ->schema([
                        Section::make('Content')
                            ->columnSpan(['default' => 1, 'md' => 2])
                            ->schema([
                                TextInput::make('title')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug($state ?? '' ))),
                                TextInput::make('slug')
                                ->required()
                                ->unique('articles', 'slug')
                                ->maxLength(255),
                                Textarea::make('excerpt')
                                    ->rows(3)
                                    ->columnSpanFull(),
                                MarkdownEditor::make('content')
                                    ->required()
                                    ->fileAttachmentsDirectory('articles')
                                    ->toolbarButtons([
                                        ['bold', 'italic', 'strike', 'link'],
                                        ['heading'],
                                        ['blockquote', 'codeBlock', 'bulletList', 'orderedList'],
                                        ['attachFiles'],
                                        ['undo', 'redo'],
                                    ])
                                    ->columnSpanFull(),
                            ]),
                        Grid::make(1)
                            ->columnSpan(['default' => 1, 'md' => 1])
                            ->schema([
                                Section::make('Organization')
                                    ->schema([
                                        Select::make('category_id')
                                            ->relationship('category', 'name')
                                            ->searchable()
                                            ->nullable()
                                            ->preload()
                                            ->createOptionForm([
                                                Select::make('parent_id')
                                                    ->relationship('parent', 'name')
                                                    ->searchable()
                                                    ->nullable()
                                                    ->preload(),
                                                TextInput::make('name')
                                                    ->required()
                                                    ->maxLength(255)
                                                    ->live(onBlur: true)
                                                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug($state ?? ''))),
                                                TextInput::make('slug')
                                                    ->disabled(),
                                            ]),
                                        Select::make('status')
                                            ->options(ArticleStatus::class)
                                            ->default(ArticleStatus::Draft)
                                            ->required(),
                                    ]),
                                Section::make('Verification')
                                    ->collapsible()
                                    ->schema([
                                        Select::make('requested_verifier_type')
                                            ->label('Request verification from')
                                            ->options([
                                                'user' => 'User',
                                                'group' => 'Group',
                                            ])
                                            ->live()
                                            ->nullable(),
                                        Select::make('requested_verifier_id')
                                            ->label('Verifier')
                                            ->options(function (Get $get): array {
                                                $type = $get('requested_verifier_type');
                                                if ($type === 'user') {
                                                    return User::pluck('name', 'id')->all();
                                                }
                                                if ($type === 'group') {
                                                    return Group::pluck('name', 'id')->all();
                                                }

                                                return [];
                                            })
                                            ->searchable()
                                            ->live()
                                            ->nullable()
                                            ->required(fn (Get $get) => filled($get('requested_verifier_type'))),
                                    ]),
                            ]),
                    ]),
            ]);
    }
}
