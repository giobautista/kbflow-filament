<?php

namespace App\Filament\Resources\Articles\Actions;

use App\Enums\VerificationLimit;
use App\Enums\VerificationStatus;
use App\Models\Article;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;

class VerifyArticleAction
{
    public static function make(): Action
    {
        return Action::make('verify')
            ->modalWidth('md')
            ->label('Verify')
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->visible(fn (Article $record): bool => self::canVerify($record))
            ->form([
                Select::make('verification_limit')
                    ->label('Verification valid for')
                    ->options(VerificationLimit::class)
                    ->required(),
            ])
            ->action(function (Article $record, array $data): void {
                $limit = $data['verification_limit'] instanceof VerificationLimit
                    ? $data['verification_limit']
                    : VerificationLimit::from($data['verification_limit']);
                $expiresAt = now()->addMonths($limit->toMonths());

                $record->update([
                    'verified_at' => now(),
                    'verified_by_type' => 'user',
                    'verified_by_id' => auth()->id(),
                    'verification_status' => VerificationStatus::Verified,
                    'verification_limit' => $limit,
                    'verification_expires_at' => $expiresAt,
                ]);

                Notification::make()
                    ->title('Article verified successfully')
                    ->success()
                    ->send();
            });
    }

    public static function canVerify(Article $record): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        $status = $record->verification_status;
        if ($status !== VerificationStatus::PendingVerification
            && $status !== VerificationStatus::Unverified
            && $status !== VerificationStatus::Expired) {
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
