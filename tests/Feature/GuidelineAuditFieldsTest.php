<?php

use App\Enums\GuidelineStatus;
use App\Models\Guideline;
use App\Models\User;

use function Pest\Laravel\actingAs;

it('assigns created_by_id and updated_by_id when creating under auth', function () {
    $user = User::factory()->create();

    actingAs($user);

    $guideline = Guideline::create([
        'title' => 'Test Guideline',
        'content' => 'Body content here.',
        'status' => GuidelineStatus::Draft,
    ]);

    expect($guideline->created_by_id)->toBe($user->id)
        ->and($guideline->updated_by_id)->toBe($user->id);
});

it('sets updated_by_id when another user updates while preserving created_by_id', function () {
    $creator = User::factory()->create();
    $editor = User::factory()->create();

    actingAs($creator);
    $guideline = Guideline::create([
        'title' => 'Original',
        'content' => 'Content',
        'status' => GuidelineStatus::Draft,
    ]);

    actingAs($editor);
    $guideline->update(['content' => 'Updated content']);

    $guideline->refresh();

    expect($guideline->created_by_id)->toBe($creator->id)
        ->and($guideline->updated_by_id)->toBe($editor->id);
});
