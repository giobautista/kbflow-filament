<?php

namespace App\Filament\Resources\Groups\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class GroupInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(['default' => 1, 'sm' => 2, 'lg' => 4])
                            ->schema([
                                TextEntry::make('name'),
                                TextEntry::make('description')
                                    ->placeholder('-')
                                    ->columnSpanFull(),
                                // TextEntry::make('users')
                                //     ->label('Members')
                                //     ->formatStateUsing(fn ($state) => $state?->pluck('name')->join(', ') ?? '-'),
                            ]),
                    ]),
            ]);
    }
}
