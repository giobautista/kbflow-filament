---
name: Knowledge Base Blueprint
overview: A Filament Blueprint for a help desk knowledge base management system where agents create, categorize, search, and manage self-service articles with a verification workflow (creator/group verification, verification requests, expiry limits), Markdown content with inline image support (RAG-ready), and role-based access via Spatie Laravel Permission.
todos: []
isProject: false
---

# Knowledge Base Management System - Filament Blueprint

## Context

- **Audience**: Agents only. Customers read articles via a separate interface (out of scope).
- **Auth**: Spatie Laravel Permission for roles and permissions.
- **Groups**: Separate Group model; users belong to groups (teams/departments).
- **Verification**: Creator or group can verify; users can request verification from another user or group. Verification expires based on configurable limit (3 months, 6 months, yearly).
- **Content format**: Markdown for article body—plain text with standard markdown syntax. Chosen for future RAG (retrieval-augmented generation) compatibility, as markdown is easier to chunk, embed, and process than HTML.

---

## 1. Commands

Run in this order before writing code:

```bash
# Install Spatie Laravel Permission
composer require spatie/laravel-permission --no-interaction

# Publish and run migrations for Spatie
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider" --no-interaction
php artisan migrate --no-interaction

# Create models with migrations and factories
php artisan make:model Group -mf --no-interaction
php artisan make:model Category -mf --no-interaction
php artisan make:model Article -mf --no-interaction

# Add pivot for user-group (many-to-many)
php artisan make:migration create_group_user_table --no-interaction

# Create Filament resources
php artisan make:filament-resource Group --generate --view --no-interaction
php artisan make:filament-resource Category --generate --view --no-interaction
php artisan make:filament-resource Article --generate --view --soft-deletes --no-interaction
```

---

## 2. Models

### Model: Group

- **Table**: `groups`
- **Attributes**:
  - `id`: bigint, primary
  - `name`: string, required
  - `description`: text, nullable
  - `created_at`: timestamp
  - `updated_at`: timestamp
- **Relationships**:
  - `belongsToMany`: User via `group_user` (users)
- **Use case**: Teams/departments that can verify articles.

### Model: Category

- **Table**: `categories`
- **Attributes**:
  - `id`: bigint, primary
  - `name`: string, required
  - `slug`: string, required, unique
  - `description`: text, nullable
  - `parent_id`: bigint, nullable, foreign(categories.id)
  - `sort_order`: integer, default 0
  - `created_at`: timestamp
  - `updated_at`: timestamp
- **Relationships**:
  - `belongsTo`: Category via parent_id (parent)
  - `hasMany`: Category via parent_id (children)
  - `hasMany`: Article via category_id
- **Use case**: Hierarchical categorization of articles.

### Model: Article

- **Table**: `articles`
- **Attributes**:
  - `id`: bigint, primary
  - `title`: string, required
  - `slug`: string, required, unique
  - `content`: longtext, required (Markdown format for RAG compatibility)
  - `excerpt`: text, nullable
  - `category_id`: bigint, nullable, foreign(categories.id)
  - `author_id`: bigint, required, foreign(users.id)
  - `status`: enum(draft|published|archived), default draft
  - `verification_status`: enum(unverified|pending_verification|verified|expired), default unverified
  - `verified_at`: timestamp, nullable
  - `verified_by_type`: string, nullable (morph: User or Group)
  - `verified_by_id`: bigint unsigned, nullable
  - `verification_limit`: enum(three_months|six_months|yearly), nullable
  - `verification_expires_at`: timestamp, nullable
  - `requested_verifier_type`: string, nullable (user or group)
  - `requested_verifier_id`: bigint unsigned, nullable
  - `created_at`: timestamp
  - `updated_at`: timestamp
  - `deleted_at`: timestamp, nullable
- **Relationships**:
  - `belongsTo`: User via author_id (author)
  - `belongsTo`: Category via category_id
  - `morphTo`: verifiedBy (verified_by_type, verified_by_id) — User or Group
  - `morphTo`: requestedVerifier (requested_verifier_type, requested_verifier_id) — User or Group
- **Traits**: `SoftDeletes`
- **Full-text index**: Composite on `title`, `content`, `excerpt` for search.

### Migration: group_user

- **Table**: `group_user`
- **Columns**: `group_id`, `user_id`, `created_at`, `updated_at`
- **Primary**: composite (group_id, user_id)

### Update User model

- **Add**: `belongsToMany`: Group via `group_user` (groups)
- **Add**: Spatie `HasRoles` trait

### Enum: ArticleStatus

- **Implements**: HasLabel, HasColor
- **Cases**: draft, published, archived

### Enum: VerificationStatus

- **Implements**: HasLabel, HasColor
- **Cases**: unverified, pending_verification, verified, expired

### Enum: VerificationLimit

- **Implements**: HasLabel
- **Cases**: three_months (3 months), six_months (6 months), yearly (1 year)

---

## 3. Resources

### Resource: GroupResource

- **Command**: `php artisan make:filament-resource Group --generate --view --no-interaction`
- **Location**: `App\Filament\Resources\Groups\GroupResource`
- **Docs**: [https://filamentphp.com/docs/5.x/panels/resources/overview](https://filamentphp.com/docs/5.x/panels/resources/overview)
- **Navigation**: Group "Knowledge Base", Icon `Heroicon::OutlinedUserGroup`, Sort 1
- **Form**: name (TextInput, required), description (Textarea, nullable)
- **Table**: id, name, description, users count
- **Infolist**: name, description, users list
- **Authorization**: Policy — viewAny/create: `create articles` or `manage groups`; update/delete: `manage groups`

### Resource: CategoryResource

- **Command**: `php artisan make:filament-resource Category --generate --view --no-interaction`
- **Location**: `App\Filament\Resources\Categories\CategoryResource`
- **Navigation**: Group "Knowledge Base", Icon `Heroicon::OutlinedFolder`, Sort 2
- **Form**:
  - name: `Filament\Forms\Components\TextInput`, required, max:255
  - slug: `Filament\Forms\Components\TextInput`, required, unique:categories,slug, `->live(onBlur: true)->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug($state)))`
  - description: `Filament\Forms\Components\Textarea`, nullable
  - parent_id: `Filament\Forms\Components\Select`, nullable, `->relationship('parent', 'name')`
  - sort_order: `Filament\Forms\Components\TextInput`, `->numeric()->default(0)`
- **Table**: id, name, slug, parent.name, articles count, sort_order
- **Infolist**: name, slug, description, parent, sort_order
- **Authorization**: Policy — viewAny: `view articles`; create/update/delete: `manage categories`

### Resource: ArticleResource

- **Command**: `php artisan make:filament-resource Article --generate --view --soft-deletes --no-interaction`
- **Location**: `App\Filament\Resources\Articles\ArticleResource`
- **RecordTitleAttribute**: title
- **GloballySearchableAttributes**: [title, excerpt]
- **Navigation**: Group "Knowledge Base", Icon `Heroicon::OutlinedDocumentText`, Sort 3
- **Form** (Columns: 1):
  - **Section: Content** (ColumnSpan: full)
    - title: `Filament\Forms\Components\TextInput`, required, max:255
    - slug: `Filament\Forms\Components\TextInput`, required, unique:articles,slug, reactive from title
    - excerpt: `Filament\Forms\Components\Textarea`, nullable, rows 3
    - content: `Filament\Forms\Components\MarkdownEditor`, required
      - Component: Filament\Forms\Components\MarkdownEditor
      - Docs: [https://filamentphp.com/docs/5.x/forms/markdown-editor](https://filamentphp.com/docs/5.x/forms/markdown-editor)
      - Validation: required
      - Config: `->fileAttachmentsDirectory('articles')`, `->toolbarButtons(['attachFiles', 'bold', 'italic', 'strike', 'link', 'bulletList', 'orderedList', 'codeBlock', 'preview'])` (attachFiles enables image drag-and-drop)
      - Rationale: Markdown storage enables future RAG system compatibility; images embedded as `![](url)` in markdown
  - **Section: Organization** (ColumnSpan: full)
    - category_id: `Filament\Forms\Components\Select`, nullable, `->relationship('category', 'name')->searchable()`
    - status: `Filament\Forms\Components\Select`, required, `->options(ArticleStatus::class)`
  - **Section: Verification** (ColumnSpan: full, Collapsible)
    - requested_verifier_type: `Filament\Forms\Components\Select`, nullable, options: [user => 'User', group => 'Group']
    - requested_verifier_id: `Filament\Forms\Components\Select`, nullable, `->live()`, options from User or Group based on requested_verifier_type
  - **Hidden on create**: author_id (set to `auth()->id()` in mutateFormDataBeforeCreate)
- **Table**:
  - id: sortable
  - title: searchable
  - category.name: searchable
  - author.name
  - status: badge
  - verification_status: badge
  - verified_at: dateTime, sortable
  - verification_expires_at: dateTime, sortable
  - created_at: dateTime, sortable
- **Filters**: status, verification_status, category, TrashedFilter
- **Infolist**: title, slug, excerpt, content (TextEntry with `->markdown()` to render stored Markdown; Filament sanitizes output by default—see [https://filamentphp.com/docs/5.x/forms/markdown-editor#security](https://filamentphp.com/docs/5.x/forms/markdown-editor#security)), category, author, status, verification_status, verified_at, verification_expires_at, requested verifier, created_at, updated_at
- **Authorization**: Policy — viewAny: `view articles`; create: `create articles`; update: `update articles`; delete: `delete articles`

### Article custom actions

**Action: Verify**

- **Component**: `Filament\Actions\Action`
- **Location**: table row, header (View page)
- **Visibility**: when verification_status is pending_verification or unverified, AND user is creator OR in requested verifier (user/group)
- **Authorization**: user can verify (creator, or requested user, or member of requested group)
- **Modal**:
  - verification_limit: `Filament\Forms\Components\Select`, required, `->options(VerificationLimit::class)`
- **Behavior**: Set verified_at, verified_by (current user or user's primary group), verification_limit, verification_expires_at (computed from limit)
- **Notification**: "Article verified successfully"

**Action: Request Verification**

- **Component**: `Filament\Actions\Action`
- **Location**: table row, header (View page)
- **Visibility**: when verification_status is unverified or expired
- **Modal**: requested_verifier_type, requested_verifier_id (User or Group select)
- **Behavior**: Set requested_verifier_type, requested_verifier_id, verification_status = pending_verification
- **Notification**: "Verification requested"

**Action: Reverify** (after expiry): Same as Verify, visible when verification_status is expired.

---

## 4. Permissions and Roles (Spatie)

Create permissions via seeder:

- `view articles`
- `create articles`
- `update articles`
- `delete articles`
- `verify articles`
- `manage categories`
- `manage groups`

Roles (example): `agent` (view, create, update, verify), `editor` (+ delete, manage categories), `admin` (all).

---

## 5. Full-Text Search

- Add full-text index in articles migration: `$table->fullText(['title', 'content', 'excerpt']);`
- In ArticleResource table: `->modifyQueryUsing(fn (Builder $query) => $query->when($search, fn ($q) => $q->whereFullText(['title','content','excerpt'], $search)))` — or use Filament's built-in search with `->searchable()` on columns; for true full-text, extend the resource's `getTableQuery()` or use a custom filter. Specify: use Laravel `whereFullText` when search is provided by wrapping the default search logic.

---

## 6. Reactive Fields (Request Verifier)

- `requested_verifier_id` options depend on `requested_verifier_type`.
- Use `Get` and `Set` from `Filament\Schemas\Components\Utilities\Get` and `Set`.
- Config: `->options(fn (Get $get) => match($get('requested_verifier_type')) { 'user' => User::pluck('name','id'), 'group' => Group::pluck('name','id'), default => [] })`, `->live()`

---

## 7. Tests

- **ArticleResource Authorization**: users without `view articles` cannot access list; users without `create articles` cannot create; verify action visible only to creator or requested verifier.
- **Validation**: title required, content required, slug unique, status in enum.
- **Actions**: Verify sets verified_at and verification_expires_at; Request Verification sets pending_verification.
- **Filters**: status, verification_status filter correctly.

---

## 8. Pre-Implementation Checklist

- Spatie Permission migrations run; User has HasRoles
- Group-User pivot exists
- Article polymorphic columns for verified_by and requested_verifier
- MarkdownEditor configured for image uploads (default disk: public, directory: articles); content stored as raw Markdown
- Verification expiry: scheduled command or model observer to set verification_status = expired when verification_expires_at < now

---

## 9. Verification Expiry Logic

Add `VerificationExpiryObserver` or scheduled command: when `verification_expires_at` is past and `verification_status` is `verified`, set to `expired`. Run daily via scheduler.

---

## Diagram: Verification Flow

```mermaid
flowchart TD
    A[Article Created] --> B{Status}
    B -->|draft| C[Unverified]
    B -->|published| C
    C --> D[Request Verification]
    D --> E[Pending Verification]
    E --> F{Verifier Acts}
    F -->|User/Group Verifies| G[Verified]
    G --> H[Set Expiry 3mo/6mo/1yr]
    H --> I{Time Passes}
    I -->|Expired| J[Expired]
    J --> K[Reverify]
    K --> G
```



