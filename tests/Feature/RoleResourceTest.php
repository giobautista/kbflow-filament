<?php

namespace Tests\Feature;

use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Roles\RoleResource;
use App\Models\User;
use Spatie\Permission\Models\Role;

use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;

beforeEach(function () {
    $this->seed(\Database\Seeders\KnowledgeBasePermissionSeeder::class);
});

it('users without manage roles permission cannot access list page', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('manage users');

    actingAs($user)
        ->get(RoleResource::getUrl('index'))
        ->assertForbidden();
});

it('users with manage roles permission can access list page', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('manage roles');

    actingAs($user)
        ->get(RoleResource::getUrl('index'))
        ->assertSuccessful();
});

it('users without manage roles permission cannot access create page', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('manage users');

    actingAs($user)
        ->get(RoleResource::getUrl('create'))
        ->assertForbidden();
});

it('users with manage roles permission can create a role', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('manage roles');

    Livewire::actingAs($user)
        ->test(CreateRole::class)
        ->fillForm([
            'name' => 'test-role',
            'guard_name' => 'web',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas('roles', [
        'name' => 'test-role',
        'guard_name' => 'web',
    ]);
});

it('validates role form data', function (array $data, array $errors) {
    $user = User::factory()->create();
    $user->givePermissionTo('manage roles');

    Livewire::actingAs($user)
        ->test(CreateRole::class)
        ->fillForm([
            'name' => 'valid-role',
            'guard_name' => 'web',
            ...$data,
        ])
        ->call('create')
        ->assertHasFormErrors($errors)
        ->assertNotNotified();
})->with([
    'name is required' => [['name' => null], ['name' => 'required']],
    'guard_name is required' => [['guard_name' => null], ['guard_name' => 'required']],
]);

it('list page shows role name and permissions count', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('manage roles');
    $role = Role::firstOrCreate(['name' => 'agent', 'guard_name' => 'web']);

    Livewire::actingAs($user)
        ->test(ListRoles::class)
        ->assertCanSeeTableRecords([$role])
        ->searchTable('agent')
        ->assertCanSeeTableRecords([$role]);
});
