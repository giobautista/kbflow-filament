<?php

namespace App\Filament\Resources\Articles\Pages;

use Filament\Actions\ViewAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;
use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\Articles\Actions\UnverifyArticleAction;
use App\Filament\Resources\Articles\Actions\VerifyArticleAction;
use App\Filament\Resources\Articles\Actions\RequestVerificationAction;

class EditArticle extends EditRecord
{
    protected static string $resource = ArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            VerifyArticleAction::make(),
            UnverifyArticleAction::make(),
            RequestVerificationAction::make(),
            ViewAction::make(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    public function getTitle(): string | Htmlable
    {
        return __('Update Article');
    }

}
