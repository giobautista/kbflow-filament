<?php

namespace App\Observers;

use App\Models\Guideline;

class GuidelineObserver
{
    public function creating(Guideline $guideline): void
    {
        if (! auth()->check()) {
            return;
        }

        if ($guideline->created_by_id === null) {
            $guideline->created_by_id = auth()->id();
        }

        if ($guideline->updated_by_id === null) {
            $guideline->updated_by_id = auth()->id();
        }
    }

    public function updating(Guideline $guideline): void
    {
        if (auth()->check()) {
            $guideline->updated_by_id = auth()->id();
        }
    }
}
