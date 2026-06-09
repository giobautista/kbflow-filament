---
name: User Management Blueprint
overview: "A Filament Blueprint for a full user management system: User resource (CRUD, assign roles and groups), Role resource (CRUD, assign permissions), and Permission resource (CRUD), with Spatie Laravel Permission, policies, new permissions, and Pest tests."
todos: []
isProject: false
---

# Filament Blueprint: User Management System

## Context

- **Panel**: Admin panel (`admin`), existing. Resources live under `App\Filament\Resources` with structure: `{Models}\{Model}Resource`, Schemas (`Schemas\{Model}Form`, `Schemas\{Model}Infolist`), Tables (`Tables\{Model}Table`), Pages (List, Create, View, Edit).
- **Auth**: Spatie Laravel Permission (roles, permissions, `model_has_roles`, `role_has_permissions`). Guard: `web`. User model uses `HasRoles` and `groups()` BelongsToMany.
- **Existing**: [app/Models/User.php](app/Models/User.php) (fillable: name, email, password; casts password to hashed). [database/seeders/KnowledgeBasePermissionSeeder.php](database/seeders/KnowledgeBasePermissionSeeder.php) seeds roles (agent, editor, admin) and permissions (articles, categories, groups). No User, Role, or Permission Filament resources yet.
- **Convention**: No View page or Infolist unless needed; use `UserResource::getUrl()` in tests; `Livewire::test(Class)` for Pest; Enum for any status-like fields; run `vendor/bin/pint --dirty --format agent` before finalizing.

---

## 1. Commands

Run in this order (each separately, no chaining):

```bash
php artisan make:filament-resource User --no-interaction
php artisan make:filament-resource "Spatie\Permission\Models\Role" --no-interaction
php artisan make:filament-resource "Spatie\Permission\Models\Permission" --no-interaction
```

Then create schema/table classes to match existing pattern (GroupResource uses `GroupForm`, `GroupInfolist`, `GroupsTable`):

- `php artisan make:filament-form UserResource user --no-interaction` (or manual: create `App\Filament\Resources\Users\Schemas\UserForm`)
- `php artisan make:filament-table UserResource users --no-interaction` (or manual: create `App\Filament\Resources\Users\Tables\UsersTable`)
- Same idea for Role and Permission: create `RoleForm`, `RolesTable`, `PermissionForm`, `PermissionsTable` under `App\Filament\Resources\Roles` and `App\Filament\Resources\Permissions`.

No `--view` and no `--soft-deletes` for User, Role, or Permission. No `--generate` so forms/tables are built per spec below.

---

## 2. Models

### User (existing – no migration)

- **Model**: `App\Models\User`
- **Table**: `users` (unchanged)
- **Attributes**: id, name, email, email_verified_at, password, remember_token, created_at, updated_at
- **Relationships**: `roles()` (Spatie), `groups()` BelongsToMany via `group_user`
- **Change**: Ensure `User` can sync roles and groups from Filament (Spatie syncs via `roles()`; groups via `groups()`). No new fillable; roles/groups are synced in the resource or form lifecycle, not mass-assigned.

### Role (Spatie – no new model)

- **Class**: `Spatie\Permission\Models\Role`
- **Table**: `roles` (id, name, guard_name, created_at, updated_at)
- **Relationships**: `permissions()` BelongsToMany
- **Usage**: Reference in RoleResource and User form (role assignment).

### Permission (Spatie – no new model)

- **Class**: `Spatie\Permission\Models\Permission`
- **Table**: `permissions` (id, name, guard_name, created_at, updated_at)
- **Usage**: Reference in PermissionResource and Role form (permission assignment).

---

## 3. Resources

### UserResource

- **Command**: `php artisan make:filament-resource User --no-interaction`
- **Location**: `App\Filament\Resources\Users\UserResource`
- **Docs**: [https://filamentphp.com/docs/5.x/panels/resources/overview](https://filamentphp.com/docs/5.x/panels/resources/overview)
- **Pages**: List, Create, Edit only (no View page, no Infolist).
- **Record title**: `name`.
- **Navigation**: Group `User Management`, Icon `Heroicon::OutlinedUsers`, Sort so it appears first in that group (e.g. `navigationSort: 1`).
- **Global search**: `getGloballySearchableAttributes(): ['name', 'email']`.

**Form** (via `UserForm` schema class, single column layout):

- **name**
  - Component: `Filament\Forms\Components\TextInput`
  - Docs: [https://filamentphp.com/docs/5.x/forms/text-input](https://filamentphp.com/docs/5.x/forms/text-input)
  - Validation: required, string, max:255
  - Config: none extra
- **email**
  - Component: `Filament\Forms\Components\TextInput`
  - Docs: [https://filamentphp.com/docs/5.x/forms/text-input](https://filamentphp.com/docs/5.x/forms/text-input)
  - Validation: required, email, max:255, unique:users,email (Filament v4+ ignores current record on edit)
  - Config: ->email()
- **password**
  - Component: `Filament\Forms\Components\TextInput`
  - Docs: [https://filamentphp.com/docs/5.x/forms/text-input](https://filamentphp.com/docs/5.x/forms/text-input) (and Filament “Auto-hashing password field”)
  - Validation: required on create; nullable on edit. When present: string, min:8, confirmed (use password_confirmation with ->saved(false)).
  - Config: ->password(), ->visibleOn(Operation::Create) for required; on edit show optional password field with ->visibleOn(Operation::Edit), ->dehydrateStateUsing(fn ($state) => filled($state) ? Hash::make($state) : null), ->dehydrated(fn ($state) => filled($state)), ->required(fn (string $operation) => $operation === Operation::Create). If using single field without confirmation, omit confirmed rule; if using confirmation field, add password_confirmation with ->saved(false).
- **roles** (Spatie – assign roles to user)
  - Component: `Filament\Forms\Components\Select`
  - Docs: [https://filamentphp.com/docs/5.x/forms/select](https://filamentphp.com/docs/5.x/forms/select)
  - Validation: nullable, array
  - Config: ->relationship(\Spatie\Permission\Models\Role::class, 'name', fn ($query) => $query->where('guard_name', 'web')), ->multiple(), ->searchable(), ->preload(). Save via form lifecycle (e.g. after save sync roles on User model).
- **groups** (existing BelongsToMany)
  - Component: `Filament\Forms\Components\Select`
  - Docs: [https://filamentphp.com/docs/5.x/forms/select](https://filamentphp.com/docs/5.x/forms/select)
  - Validation: nullable, array
  - Config: ->relationship('groups', 'name'), ->multiple(), ->searchable(), ->preload()

Form layout: use `Filament\Schemas\Components\Section` for “Account” (name, email, password) and “Assignments” (roles, groups). Columns: 1 for form.

**Table** (via `UsersTable`):

- **name**: `Filament\Tables\Columns\TextColumn`, ->searchable(), ->sortable()
- **email**: `Filament\Tables\Columns\TextColumn`, ->searchable(), ->sortable()
- **roles**: show role names (e.g. TextColumn from `roles.name` or badge list); ->badge() if desired
- **groups**: show group names or count (e.g. TextColumn)
- **created_at**: `Filament\Tables\Columns\TextColumn`, ->dateTime(), ->sortable()

**Filters**:

- Filter by role: `Filament\Tables\Filters\SelectFilter`, relationship/query on roles (e.g. ->relationship('roles', 'name') or ->query(fn ($q) => $q->whereHas('roles', ...))).
- Filter by group: `Filament\Tables\Filters\SelectFilter`, ->relationship('groups', 'name').

**Actions**: Use Filament’s built-in Create, Edit, Delete (no custom actions required). Ensure table row actions use ->authorize() for update/delete per UserPolicy.

**Authorization**: Policy `App\Policies\UserPolicy`; all abilities require `manage users` permission (viewAny, view, create, update, delete, restore, forceDelete as applicable). Register policy for `User::class`.

---

### RoleResource

- **Command**: `php artisan make:filament-resource "Spatie\Permission\Models\Role" --no-interaction`
- **Location**: `App\Filament\Resources\Roles\RoleResource` (model: `Spatie\Permission\Models\Role`).
- **Pages**: List, Create, Edit only (no View).
- **Record title**: `name`.
- **Navigation**: Group `User Management`, Icon `Heroicon::OutlinedShieldCheck`, Sort after Users (e.g. 2).

**Form** (RoleForm):

- **name**: TextInput, required, string, max:255
- **guard_name**: TextInput or Select (options: ['web']), required, default 'web'
- **permissions**: Either CheckboxList with ->relationship('permissions', titleAttribute: 'name') (Spatie Role has permissions() BelongsToMany), or Select ->multiple() from Permission::where('guard_name', $get('guard_name') ?? 'web')->pluck('name','id'), and sync in form lifecycle. Specify: Component `Filament\Forms\Components\CheckboxList`, ->relationship('permissions', titleAttribute: 'name'). Ensure permissions shown match guard (e.g. filter by guard_name if needed via query).

**Table** (RolesTable):

- **name**: TextColumn, ->searchable(), ->sortable()
- **guard_name**: TextColumn
- **permissions**: e.g. TextColumn listing permission names or count
- **created_at**: TextColumn ->dateTime(), ->sortable()

**Filters**: SelectFilter on guard_name if multiple guards later.

**Authorization**: Policy `App\Policies\RolePolicy` (create policy for `Spatie\Permission\Models\Role`). Abilities require `manage roles` permission. Register in AuthServiceProvider or via Gate::policy.

---

### PermissionResource

- **Command**: `php artisan make:filament-resource "Spatie\Permission\Models\Permission" --no-interaction`
- **Location**: `App\Filament\Resources\Permissions\PermissionResource`
- **Pages**: List, Create, Edit only (no View).
- **Record title**: `name`.
- **Navigation**: Group `User Management`, Icon `Heroicon::OutlinedKey`, Sort after Roles (e.g. 3).

**Form** (PermissionForm):

- **name**: TextInput, required, string, max:255
- **guard_name**: TextInput or Select, required, default 'web'

**Table** (PermissionsTable):

- **name**: TextColumn, ->searchable(), ->sortable()
- **guard_name**: TextColumn
- **created_at**: TextColumn ->dateTime(), ->sortable()

**Authorization**: Policy for `Spatie\Permission\Models\Permission`; abilities require `manage permissions` permission.

---

## 4. Authorization

- **New permissions**: Add to `KnowledgeBasePermissionSeeder` (or a dedicated UserManagementPermissionSeeder): `manage users`, `manage roles`, `manage permissions`. Assign all three to existing `admin` role.
- **Policies**:
  - **UserPolicy**: viewAny, view, create, update, delete, restore, forceDelete → allow only if `auth()->user()->can('manage users')`.
  - **RolePolicy**: same for Role model → `auth()->user()->can('manage roles')`.
  - **PermissionPolicy**: same for Permission model → `auth()->user()->can('manage permissions')`.
- Register: `User::class => UserPolicy::class`, `\Spatie\Permission\Models\Role::class => RolePolicy::class`, `\Spatie\Permission\Models\Permission::class => PermissionPolicy::class` (e.g. in AuthServiceProvider or bootstrap).
- **Panel access**: Update `User::canAccessPanel()` in [app/Models/User.php](app/Models/User.php) to also allow when user has `manage users`, `manage roles`, or `manage permissions` (so managers can log into admin panel).

---

## 5. Widgets

None required for this blueprint.

---

## 6. Tests (Pest)

- **UserResource**
  - Authorization: user without `manage users` cannot access list/create/edit; user with `manage users` can.
  - Validation (dataset-style): name required/max:255; email required/email/max:255/unique; password required on create, optional on edit; roles/groups nullable.
  - Component/config: password field visible on create and edit with correct config; roles and groups Select multiple present.
  - Table: name and email columns searchable/sortable; filters for role and group applied correctly.
- **RoleResource**
  - Authorization: user without `manage roles` cannot access; with `manage roles` can.
  - Validation: name required, guard_name required.
  - Table: name searchable, permissions displayed.
- **PermissionResource**
  - Authorization: user without `manage permissions` cannot access; with `manage permissions` can.
  - Validation: name required, guard_name required.
  - Table: name searchable.

Use `Livewire::test(ListUsers::class)` etc., and `UserResource::getUrl('index')` (and create/edit) for URLs. Create users with roles/permissions via factories and seeders as needed; authorize test user with appropriate permission (e.g. assign `manage users` for User tests).

---

## 7. File Summary


| Item                  | Path / Action                                                                      |
| --------------------- | ---------------------------------------------------------------------------------- |
| User resource         | App\Filament\Resources\Users\UserResource                                          |
| User form schema      | App\Filament\Resources\Users\Schemas\UserForm                                      |
| User table            | App\Filament\Resources\Users\Tables\UsersTable                                     |
| Role resource         | App\Filament\Resources\Roles\RoleResource                                          |
| Role form/table       | App\Filament\Resources\Roles\Schemas\RoleForm, Tables\RolesTable                   |
| Permission resource   | App\Filament\Resources\Permissions\PermissionResource                              |
| Permission form/table | App\Filament\Resources\Permissions\Schemas\PermissionForm, Tables\PermissionsTable |
| Policies              | UserPolicy, RolePolicy, PermissionPolicy (register for User, Role, Permission)     |
| Seeder                | Add manage users/roles/permissions and assign to admin                             |
| Panel access          | User::canAccessPanel() include manage users/roles/permissions                      |
| Tests                 | Feature tests for User, Role, Permission resources (auth, validation, table)       |


---

## 8. Implementation Notes

- **Password on edit**: Either one optional field that hashes when filled and is not saved when empty, or separate “new password” + “confirm” with confirmation not saved. Model already casts `password` to hashed.
- **Role/Permission models**: Use FQCN `Spatie\Permission\Models\Role` and `Spatie\Permission\Models\Permission` in resource `$model` and in form/table (e.g. Select options). Filament resource discovery will work with vendor models.
- **Navigation group**: Create a single group “User Management” and place Users, Roles, Permissions in it with distinct icons and sort order.
- **Relation saving**: User’s roles and groups: use Filament’s form mount/save to sync (e.g. in form after save, or use Select/CheckboxList with proper relationship name so Filament syncs). Spatie’s Role uses `syncPermissions()`; User uses `syncRoles()` and `groups()->sync()`.

