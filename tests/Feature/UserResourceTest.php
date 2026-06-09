<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\Group;
use App\Models\User;
use Spatie\Permission\Models\Role;

use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;

use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(\Database\Seeders\KnowledgeBasePermissionSeeder::class);
});

it('users without manage users permission cannot access list page', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('view articles');

    actingAs($user)
        ->get(UserResource::getUrl('index'))
        ->assertForbidden();
});

it('users with manage users permission can access list page', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('manage users');

    actingAs($user)
        ->get(UserResource::getUrl('index'))
        ->assertSuccessful();
});

it('users without manage users permission cannot access create page', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('manage roles');

    actingAs($user)
        ->get(UserResource::getUrl('create'))
        ->assertForbidden();
});

it('users with manage users permission can access create page', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('manage users');

    actingAs($user)
        ->get(UserResource::getUrl('create'))
        ->assertSuccessful();
});

it('users without manage users permission cannot access edit page', function () {
    $user = User::factory()->create();
    $target = User::factory()->create();
    $user->givePermissionTo('manage roles');

    actingAs($user)
        ->get(UserResource::getUrl('edit', ['record' => $target]))
        ->assertForbidden();
});

it('users with manage users permission can create a user', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('manage users');
    $role = Role::where('guard_name', 'web')->first();

    Livewire::actingAs($user)
        ->test(CreateUser::class)
        ->fillForm([
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'roles' => $role ? [$role->id] : [],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas(User::class, [
        'name' => 'New User',
        'email' => 'newuser@example.com',
    ]);
});

it('validates user form data', function (array $data, array $errors) {
    $user = User::factory()->create();
    $user->givePermissionTo('manage users');

    Livewire::actingAs($user)
        ->test(CreateUser::class)
        ->fillForm([
            'name' => 'Valid Name',
            'email' => 'valid@example.com',
            'password' => 'password123',
            ...$data,
        ])
        ->call('create')
        ->assertHasFormErrors($errors)
        ->assertNotNotified();
})->with([
    'name is required' => [['name' => null], ['name' => 'required']],
    'name max 255 characters' => [['name' => Str::random(256)], ['name' => 'max']],
    'email is required' => [['email' => null], ['email' => 'required']],
    'email must be valid' => [['email' => 'not-an-email'], ['email' => 'email']],
    'email max 255 characters' => [['email' => Str::random(256).'@x.com'], ['email' => 'max']],
]);

it('list page shows name and email columns as searchable', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('manage users');
    $target = User::factory()->create(['name' => 'Unique List User', 'email' => 'unique-list@example.com']);

    Livewire::actingAs($user)
        ->test(ListUsers::class)
        ->assertCanSeeTableRecords([$target])
        ->searchTable('Unique List User')
        ->assertCanSeeTableRecords([$target]);
});

it('role filter filters users correctly', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('manage users');
    $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
    $withRole = User::factory()->create();
    $withRole->assignRole($adminRole);
    $withoutRole = User::factory()->create();

    Livewire::actingAs($user)
        ->test(ListUsers::class)
        ->filterTable('roles', (string) $adminRole->id)
        ->assertCanSeeTableRecords([$withRole]);
});
