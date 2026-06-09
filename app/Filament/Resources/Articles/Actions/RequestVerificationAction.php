<?php

namespace App\Filament\Resources\Articles\Actions;

use App\Enums\VerificationStatus;
use App\Models\Article;
use App\Models\Group;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;

class RequestVerificationAction
{
    public static function make(): Action
    {
        return Action::make('requestVerification')
            ->modalWidth('md')
            ->label('Request Verification')
            ->icon('heroicon-o-arrow-path')
            ->color('warning')
            ->visible(fn (Article $record): bool => self::canRequest($record))
            ->form([
                Select::make('requested_verifier_type')
                    ->label('Request from')
                    ->options([
                        'user' => 'User',
                        'group' => 'Group',
                    ])
                    ->required()
                    ->live(),
                Select::make('requested_verifier_id')
                    ->label('Verifier')
                    ->options(fn (Get $get): array => match ($get('requested_verifier_type')) {
                        'user' => User::pluck('name', 'id')->all(),
                        'group' => Group::pluck('name', 'id')->all(),
                        default => [],
                    })
                    ->searchable()
                    ->required()
                    ->live(),
            ])
            ->action(function (Article $record, array $data): void {
                $record->update([
                    'requested_verifier_type' => $data['requested_verifier_type'],
                    'requested_verifier_id' => $data['requested_verifier_id'],
                    'verification_status' => VerificationStatus::PendingVerification,
                ]);

                Notification::make()
                    ->title('Verification requested')
                    ->success()
                    ->send();
            });
    }

    public static function canRequest(Article $record): bool
    {
        $status = $record->verification_status;

        return $status === VerificationStatus::Unverified || $status === VerificationStatus::Expired;
    }
}
