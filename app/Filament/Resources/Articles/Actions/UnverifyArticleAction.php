<?php

namespace App\Filament\Resources\Articles\Actions;

use App\Enums\VerificationStatus;
use App\Models\Article;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class UnverifyArticleAction
{
    public static function make(): Action
    {
        return Action::make('unverify')
            ->label('Unverify')
            ->icon('heroicon-o-x-mark')
            ->color('danger')
            ->modalHeading('Unverify article')
            ->modalDescription('This will remove verification from this article.')
            ->requiresConfirmation()
            ->visible(fn (Article $record): bool => self::canUnverify($record))
            ->action(function (Article $record): void {
                $record->update([
                    'verification_status' => VerificationStatus::Unverified,
                    'verified_at' => null,
                    'verified_by_type' => null,
                    'verified_by_id' => null,
                    'verification_limit' => null,
                    'verification_expires_at' => null,
                ]);

                Notification::make()
                    ->title('Article unverified successfully')
                    ->success()
                    ->send();
            });
    }

    public static function canUnverify(Article $record): bool
    {
        if ($record->verification_status !== VerificationStatus::Verified) {
            return false;
        }

        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if ($record->author_id === $user->id) {
            return true;
        }

        if ($record->requested_verifier_type === 'user' && $record->requested_verifier_id === $user->id) {
            return true;
        }

        if ($record->requested_verifier_type === 'group') {
            return $user->groups()->where('groups.id', $record->requested_verifier_id)->exists();
        }

        return $user->can('verify articles');
    }
}
