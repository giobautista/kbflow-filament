<?php

namespace App\Filament\Resources\Guidelines\Pages;

use App\Filament\Resources\Guidelines\GuidelineResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditGuideline extends EditRecord
{
    protected static string $resource = GuidelineResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    public function getTitle(): string | Htmlable
    {
        return __('Update Guideline');
    }
}
