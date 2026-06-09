<?php

namespace App\Filament\Resources\Articles\Schemas;

use Filament\Schemas\Schema;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\TextSize;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Infolists\Components\TextEntry;

class ArticleInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()
                    ->columnSpan(span: 2)
                    ->schema([
                        Section::make()
                            ->schema([
                                TextEntry::make('title')
                                    ->hiddenLabel()
                                    ->size(TextSize::Large)
                                    ->weight(\Filament\Support\Enums\FontWeight::Bold),
                                TextEntry::make('slug')
                                    ->hiddenLabel()
                                    ->size(TextSize::Small)
                                    ->color(Color::Gray),
                                TextEntry::make('excerpt')
                                    // ->hiddenLabel()
                                    ->size(TextSize::Medium)
                                    ->columnSpanFull(),
                            ])
                            ->visible(fn ($record) => filled($record?->excerpt)),
                        Section::make()
                            ->schema([
                                TextEntry::make('content')
                                    ->hiddenLabel()
                                    ->markdown(),
                            ]),
                    ]),
                Group::make()
                    ->schema([
                        Section::make()
                            ->schema([
                                TextEntry::make('category.name')
                                    ->label('Category')
                                    ->badge()
                                    ->placeholder('-'),
                                TextEntry::make('status')
                                    ->badge(),
                                TextEntry::make('verification_status')
                                    ->badge(),
                                TextEntry::make('author.name')
                                    ->label('Author'),
                                TextEntry::make('created_at')
                                    ->label('Written')
                                    ->since(),
                                TextEntry::make('updatedBy.name')
                                    ->label('Updated by')
                                    ->placeholder('-'),
                                TextEntry::make('updated_at')
                                    ->label('Updated on')
                                    ->since(),
                            ]),
                        Section::make()
                            ->schema([
                                TextEntry::make('verified_at')
                                    ->dateTime()
                                    ->placeholder('-'),
                                TextEntry::make('verification_expires_at')
                                    ->dateTime()
                                    ->placeholder('-'),
                                TextEntry::make('verifiedBy.name')
                                    ->label('Verified by')
                                    ->placeholder('-'),
                                TextEntry::make('requestedVerifier.name')
                                    ->label('Requested verifier')
                                    ->placeholder('-'),
                            ]),
                    ]),
                
            ]);
    }
}
