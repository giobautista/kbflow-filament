<?php

namespace Tests\Feature;

use App\Filament\Resources\Groups\GroupResource;
use App\Filament\Resources\Groups\Pages\CreateGroup;
use App\Filament\Resources\Groups\Pages\ListGroups;
use App\Models\Group;
use App\Models\User;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;

beforeEach(function () {
    $this->seed(\Database\Seeders\KnowledgeBasePermissionSeeder::class);
});

it('users without manage groups permission cannot access list page', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('manage users');

    actingAs($user)
        ->get(GroupResource::getUrl('index'))
        ->assertForbidden();
});

it('users with manage groups permission can access list page', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('manage groups');

    actingAs($user)
        ->get(GroupResource::getUrl('index'))
        ->assertSuccessful();
});

it('users without manage groups permission cannot access create page', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('manage users');

    actingAs($user)
        ->get(GroupResource::getUrl('create'))
        ->assertForbidden();
});

it('users with manage groups permission can create a group', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('manage groups');

    Livewire::actingAs($user)
        ->test(CreateGroup::class)
        ->fillForm([
            'name' => 'Test Group',
            'description' => 'A test group description',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas('groups', [
        'name' => 'Test Group',
        'description' => 'A test group description',
    ]);
});
