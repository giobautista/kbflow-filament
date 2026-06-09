# Knowledge Base Management System

A help desk knowledge base management system built with Laravel and Filament. Agents create, categorize, search, and manage self-service articles with a verification workflow. Content is stored in Markdown for future RAG (retrieval-augmented generation) compatibility.

**Audience:** Agents only. Customers read articles via a separate interface (out of scope).

## Features

- **Article Management** — Create, edit, archive, and soft-delete articles with Markdown content and inline image support
- **Verification Workflow** — Creator or group can verify articles; users can request verification from another user or group
- **Verification Expiry** — Configurable limits (3 months, 6 months, yearly) with automatic expiry handling
- **Role-Based Access** — Spatie Laravel Permission with granular permissions and roles
- **User Management** — Filament resources for Users, Roles, and Permissions (CRUD, assign roles/groups to users, assign permissions to roles)
- **Groups/Teams** — Users belong to groups (teams/departments) that can verify articles
- **Hierarchical Categories** — Organize articles in nested categories

## Tech Stack

- **Laravel 12** — PHP framework
- **Filament 5** — Admin panel and resources
- **Spatie Laravel Permission** — Roles and permissions
- **Livewire 4** — Reactive UI components

## Implementations

### Models

- **Group** — Teams/departments; many-to-many with users via `group_user` pivot
- **Category** — Hierarchical; `parent_id` for nesting, `sort_order` for display order
- **Article** — Title, slug, content (Markdown), excerpt, category, author; status (`draft`|`published`|`archived`); verification status (`unverified`|`pending_verification`|`verified`|`expired`); polymorphic `verifiedBy` and `requestedVerifier` (User or Group); `verification_limit` and `verification_expires_at`; soft deletes; full-text index on MySQL for `title`, `content`, `excerpt`

### Enums

- **ArticleStatus** — `draft`, `published`, `archived`
- **VerificationStatus** — `unverified`, `pending_verification`, `verified`, `expired`
- **VerificationLimit** — `three_months`, `six_months`, `yearly`

### Filament Resources

- **GroupResource** — Form (name, description), table with users count, infolist, relation manager for users; nav group "Knowledge Base"
- **CategoryResource** — Form with auto-slug from name, parent select, sort order; hierarchical table; nav group "Knowledge Base"
- **ArticleResource** — MarkdownEditor for content (file attachments in `articles/`), sections (Content, Organization, Verification); reactive `requested_verifier_id` based on `requested_verifier_type`; filters for status, verification_status, category, trashed; full-text search on MySQL; soft deletes
- **UserResource** — List/create/edit users; form: name, email, password (required on create, optional on edit), roles (multi-select), groups (multi-select); table with role/group badges; filters by role and group; nav group "User Management"; requires `manage users`
- **RoleResource** — List/create/edit Spatie roles; form: name, guard_name (default `web`), permissions (checkbox list); table with permissions count; nav group "User Management"; requires `manage roles`
- **PermissionResource** — List/create/edit Spatie permissions; form: name, guard_name (default `web`); nav group "User Management"; requires `manage permissions`

### Verification Actions

- **Verify** — Visible when status is `pending_verification`, `unverified`, or `expired`; user must be creator, requested verifier, or have `verify articles` permission; modal selects verification limit; sets `verified_at`, `verified_by`, `verification_expires_at`
- **Request Verification** — Visible when status is `unverified` or `expired`; modal selects User or Group as verifier; sets `verification_status` to `pending_verification`

### Permissions & Roles

| Permission            | Description                |
|-----------------------|----------------------------|
| `view articles`       | View article list/details  |
| `create articles`     | Create articles            |
| `update articles`     | Edit articles              |
| `delete articles`     | Delete/restore articles    |
| `verify articles`     | Verify any article         |
| `manage categories`   | Full category CRUD         |
| `manage groups`       | Full group CRUD            |
| `manage users`        | Full user CRUD in Filament |
| `manage roles`        | Full role CRUD in Filament |
| `manage permissions`  | Full permission CRUD       |

**Roles:** `agent` (view, create, update, verify), `editor` (+ delete, manage categories), `admin` (all permissions). Users with `manage users`, `manage roles`, or `manage permissions` can access the admin panel.

### Verification Expiry

Scheduled command `articles:expire-verifications` runs daily; sets `verification_status` to `expired` when `verification_expires_at` is past.

## Managing Users, Groups & Roles

### User Management (Filament)

Users, roles, and permissions are managed in the admin panel under **Admin → User Management**:

- **Users** — List, create, edit users. Form: name, email, password (required on create; optional on edit), roles (multi-select), groups (multi-select). Table: name, email, roles, groups, created_at; filters by role and group. Requires `manage users`.
- **Roles** — List, create, edit Spatie roles. Form: name, guard_name (default `web`), permissions (checkbox list). Table: name, guard_name, permissions count. Requires `manage roles`.
- **Permissions** — List, create, edit Spatie permissions. Form: name, guard_name (default `web`). Requires `manage permissions`.

Panel access: `User::canAccessPanel()` allows users who have any of `view articles`, `create articles`, `manage categories`, `manage groups`, `manage users`, `manage roles`, or `manage permissions`.

### Groups

Groups (teams/departments) are managed in the admin panel:

- **Admin → Knowledge Base → Groups** — List, create, edit groups
- **Create/Edit Group** — Set name and description
- **View/Edit Group → Users tab** — Attach or detach users to the group via the relation manager

Users in a group can verify articles when requested as the group verifier.

### Programmatic role/permission assignment

You can still assign roles or permissions via code (e.g. seeders, tinker):

```php
$user = User::find(1);
$user->assignRole('agent');                    // assign a role
$user->syncRoles(['editor']);                  // replace all roles
$user->givePermissionTo('verify articles');    // assign direct permission
```

Roles and permissions are seeded by `KnowledgeBasePermissionSeeder`: roles `agent`, `editor`, `admin`; all permissions including `manage users`, `manage roles`, `manage permissions` (admin has all).

## Verification Flow

```
Article Created → Unverified → Request Verification → Pending Verification
                                                              ↓
                                               User/Group Verifies → Verified
                                                              ↓
                                               Set expiry (3mo/6mo/1yr)
                                                              ↓
                                               Time Passes → Expired → Reverify → Verified
```

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan storage:link
```

Run the dev stack:

```bash
composer run dev
```

Or separately: `php artisan serve`, `npm run dev`, etc.

**Default admin:** `test@example.com` / `password` (after seeding)

## Testing

```bash
php artisan test
```

Tests cover authorization, validation, verification actions, table filters, and user management (User, Role, Permission resources).

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
