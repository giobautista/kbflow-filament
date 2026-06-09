<?php

namespace App\Observers;

use App\Models\Article;

class ArticleObserver
{
    public function updating(Article $article): void
    {
        if (auth()->check()) {
            $article->updated_by_id = auth()->id();
        }
    }
}
