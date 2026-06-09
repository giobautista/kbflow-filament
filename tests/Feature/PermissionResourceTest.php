<?php

namespace Tests\Feature;

use App\Filament\Resources\Permissions\Pages\CreatePermission;
use App\Filament\Resources\Permissions\Pages\ListPermissions;
use App\Filament\Resources\Permissions\PermissionResource;
use App\Models\User;
use Spatie\Permission\Models\Permission;

use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;

beforeEach(function () {
    $this->seed(\Database\Seeders\KnowledgeBasePermissionSeeder::class);
});

it('users without manage permissions permission cannot access list page', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('manage users');

    actingAs($user)
        ->get(PermissionResource::getUrl('index'))
        ->assertForbidden();
});

it('users with manage permissions permission can access list page', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('manage permissions');

    actingAs($user)
        ->get(PermissionResource::getUrl('index'))
        ->assertSuccessful();
});

it('users without manage permissions permission cannot access create page', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('manage roles');

    actingAs($user)
        ->get(PermissionResource::getUrl('create'))
        ->assertForbidden();
});

it('users with manage permissions permission can create a permission', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('manage permissions');

    Livewire::actingAs($user)
        ->test(CreatePermission::class)
        ->fillForm([
            'name' => 'test permission',
            'guard_name' => 'web',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas('permissions', [
        'name' => 'test permission',
        'guard_name' => 'web',
    ]);
});

it('validates permission form data', function (array $data, array $errors) {
    $user = User::factory()->create();
    $user->givePermissionTo('manage permissions');

    Livewire::actingAs($user)
        ->test(CreatePermission::class)
        ->fillForm([
            'name' => 'valid permission',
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

it('list page shows permission name as searchable', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('manage permissions');
    $permission = Permission::firstOrCreate(['name' => 'view articles', 'guard_name' => 'web']);

    Livewire::actingAs($user)
        ->test(ListPermissions::class)
        ->assertCanSeeTableRecords([$permission])
        ->searchTable('view articles')
        ->assertCanSeeTableRecords([$permission]);
});
