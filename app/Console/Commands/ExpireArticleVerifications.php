<?php

namespace App\Console\Commands;

use App\Enums\VerificationStatus;
use App\Models\Article;
use Illuminate\Console\Command;

class ExpireArticleVerifications extends Command
{
    protected $signature = 'articles:expire-verifications';

    protected $description = 'Set verification_status to expired for articles past verification_expires_at';

    public function handle(): int
    {
        $count = Article::query()
            ->where('verification_status', VerificationStatus::Verified)
            ->whereNotNull('verification_expires_at')
            ->where('verification_expires_at', '<', now())
            ->update(['verification_status' => VerificationStatus::Expired]);

        $this->info("Expired {$count} article verification(s).");

        return self::SUCCESS;
    }
}
