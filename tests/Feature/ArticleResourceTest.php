<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Enums\VerificationLimit;
use App\Enums\VerificationStatus;
use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Filament\Resources\Articles\Pages\ViewArticle;
use App\Models\Article;
use App\Models\Category;
use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Str;

use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;

beforeEach(function () {
    $this->seed(\Database\Seeders\KnowledgeBasePermissionSeeder::class);
});

it('users without view articles permission cannot access list page', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('create articles');
    $user->revokePermissionTo('view articles');

    actingAs($user)
        ->get(ArticleResource::getUrl('index'))
        ->assertForbidden();
});

it('users with view articles permission can access list page', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('view articles');

    actingAs($user)
        ->get(ArticleResource::getUrl('index'))
        ->assertSuccessful();
});

it('can load article view page and displays article data', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('view articles');
    $article = Article::factory()->create([
        'author_id' => $user->id,
        'title' => 'Test Article Title',
        'content' => '# Heading',
    ]);

    Livewire::actingAs($user)
        ->test(ViewArticle::class, ['record' => $article->id])
        ->assertOk()
        ->assertSchemaStateSet([
            'title' => 'Test Article Title',
            'content' => '# Heading',
        ], 'infolist');
});

it('users without create articles permission cannot access create page', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('view articles');

    actingAs($user)
        ->get(\App\Filament\Resources\Articles\ArticleResource::getUrl('create'))
        ->assertForbidden();
});

it('users with create articles permission can create an article', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('view articles', 'create articles');
    $category = Category::factory()->create();

    Livewire::actingAs($user)
        ->test(CreateArticle::class)
        ->fillForm([
            'title' => 'Test Article',
            'slug' => 'test-article',
            'content' => '# Hello',
            'category_id' => $category->id,
            'status' => ArticleStatus::Published->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas(Article::class, [
        'title' => 'Test Article',
        'slug' => 'test-article',
        'author_id' => $user->id,
    ]);
});

it('validates article form data', function (array $data, array $errors) {
    $user = User::factory()->create();
    $user->givePermissionTo('view articles', 'create articles');
    $category = Category::factory()->create();

    Livewire::actingAs($user)
        ->test(CreateArticle::class)
        ->fillForm([
            'title' => 'Valid Title',
            'slug' => 'valid-slug',
            'content' => 'Some content',
            'category_id' => $category->id,
            'status' => ArticleStatus::Draft->value,
            ...$data,
        ])
        ->call('create')
        ->assertHasFormErrors($errors)
        ->assertNotNotified();
})->with([
    'title is required' => [['title' => null], ['title' => 'required']],
    'title max 255 characters' => [['title' => Str::random(256)], ['title' => 'max']],
    'content is required' => [['content' => null], ['content' => 'required']],
    'slug is required' => [['slug' => null], ['slug' => 'required']],
]);

it('verify action sets verified_at and verification_expires_at', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('view articles', 'update articles', 'verify articles');
    $article = Article::factory()->create([
        'author_id' => $user->id,
        'verification_status' => VerificationStatus::PendingVerification,
    ]);

    Livewire::actingAs($user)
        ->test(EditArticle::class, ['record' => $article->id])
        ->callAction('verify', data: [
            'verification_limit' => 'three_months',
        ])
        ->assertNotified();

    $article->refresh();
    expect($article->verified_at)->not->toBeNull()
        ->and($article->verification_expires_at)->not->toBeNull()
        ->and($article->verification_status)->toBe(VerificationStatus::Verified);
});

it('unverify action clears verification fields', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('view articles', 'update articles', 'verify articles');
    $article = Article::factory()->create([
        'author_id' => $user->id,
        'verification_status' => VerificationStatus::Verified,
        'verified_at' => now(),
        'verified_by_type' => 'user',
        'verified_by_id' => $user->id,
        'verification_limit' => VerificationLimit::ThreeMonths,
        'verification_expires_at' => now()->addMonths(3),
    ]);

    Livewire::actingAs($user)
        ->test(EditArticle::class, ['record' => $article->id])
        ->callAction('unverify')
        ->assertNotified();

    $article->refresh();
    expect($article->verification_status)->toBe(VerificationStatus::Unverified)
        ->and($article->verified_at)->toBeNull()
        ->and($article->verified_by_type)->toBeNull()
        ->and($article->verified_by_id)->toBeNull()
        ->and($article->verification_limit)->toBeNull()
        ->and($article->verification_expires_at)->toBeNull();
});

it('request verification action sets pending_verification', function () {
    $user = User::factory()->create();
    $verifier = User::factory()->create();
    $user->givePermissionTo('view articles', 'update articles');
    $article = Article::factory()->create([
        'author_id' => $user->id,
        'verification_status' => VerificationStatus::Unverified,
    ]);

    Livewire::actingAs($user)
        ->test(EditArticle::class, ['record' => $article->id])
        ->callAction('requestVerification', data: [
            'requested_verifier_type' => 'user',
            'requested_verifier_id' => $verifier->id,
        ])
        ->assertNotified();

    $article->refresh();
    expect($article->verification_status)->toBe(VerificationStatus::PendingVerification)
        ->and($article->requested_verifier_type)->toBe('user')
        ->and($article->requested_verifier_id)->toBe($verifier->id);
});

it('status filter filters articles correctly', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('view articles');
    $draft = Article::factory()->create(['status' => ArticleStatus::Draft]);
    $published = Article::factory()->create(['status' => ArticleStatus::Published]);

    Livewire::actingAs($user)
        ->test(ListArticles::class)
        ->assertCanSeeTableRecords([$draft, $published])
        ->filterTable('status', ArticleStatus::Draft->value)
        ->assertCanSeeTableRecords([$draft])
        ->assertCanNotSeeTableRecords([$published]);
});
