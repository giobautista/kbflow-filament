<?php

namespace App\Filament\Resources\Guidelines;

use App\Filament\Resources\Guidelines\Pages\CreateGuideline;
use App\Filament\Resources\Guidelines\Pages\EditGuideline;
use App\Filament\Resources\Guidelines\Pages\ListGuidelines;
use App\Filament\Resources\Guidelines\Schemas\GuidelineForm;
use App\Filament\Resources\Guidelines\Tables\GuidelinesTable;
use App\Models\Guideline;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class GuidelineResource extends Resource
{
    protected static ?string $model = Guideline::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Knowledge';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ArrowPathRoundedSquare;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return GuidelineForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GuidelinesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGuidelines::route('/'),
            'create' => CreateGuideline::route('/create'),
            'edit' => EditGuideline::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
