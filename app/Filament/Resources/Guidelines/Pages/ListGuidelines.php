<?php

namespace App\Filament\Resources\Guidelines\Pages;

use App\Filament\Resources\Guidelines\GuidelineResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGuidelines extends ListRecords
{
    protected static string $resource = GuidelineResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
