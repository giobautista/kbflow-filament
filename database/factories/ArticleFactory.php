<?php

namespace Database\Factories;

use App\Enums\ArticleStatus;
use App\Enums\VerificationStatus;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    protected $model = Article::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence();

        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'content' => implode("\n\n", fake()->paragraphs(3)),
            'excerpt' => fake()->optional()->paragraph(),
            'category_id' => Category::factory(),
            'author_id' => User::factory(),
            'status' => ArticleStatus::Draft,
            'verification_status' => VerificationStatus::Unverified,
            'verified_at' => null,
            'verified_by_type' => null,
            'verified_by_id' => null,
            'verification_limit' => null,
            'verification_expires_at' => null,
            'requested_verifier_type' => null,
            'requested_verifier_id' => null,
        ];
    }
}
