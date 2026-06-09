<?php

namespace App\Filament\Resources\Articles\Pages;

use App\Filament\Resources\Articles\Actions\RequestVerificationAction;
use App\Filament\Resources\Articles\Actions\UnverifyArticleAction;
use App\Filament\Resources\Articles\Actions\VerifyArticleAction;
use App\Filament\Resources\Articles\ArticleResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewArticle extends ViewRecord
{
    protected static string $resource = ArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            VerifyArticleAction::make(),
            UnverifyArticleAction::make(),
            RequestVerificationAction::make(),
            EditAction::make(),
        ];
    }

    public function getTitle(): string | Htmlable
    {
        return __('View Article');
    }

}
