# Project Overview — Problem & Solution Management System

A Laravel application for recording problems, the image that shows them, and the solution that resolved each one. Accounts are role-based, every employee keeps a personal learned list, and administrators track employee learning progress. This document is the working brief: read it before changing code, and update it when behavior changes.

- Repository root: this folder
- Git branch: `main`, no remote configured
- Status: feature complete (auth, roles/permissions, dashboard, profiles, learned list, admin employee management, problem CRUD)
- Snapshot date: 2026-11-20

## Stack and environment

| Item | Value |
| --- | --- |
| Framework | Laravel 13.42, PHP 8.3+ (this machine runs PHP 8.5.4) |
| Database | MySQL 8.4 on `127.0.0.1:3306`, database `psms`; tests use `psms_testing` |
| UI | Blade, Bootstrap 5.3.3 + Bootstrap Icons 1.11.3 (CDN), Inter from Google Fonts |
| Rich text | Quill 2.0.3 (CDN) |
| Build step | None required for the UI; Vite/Tailwind scaffolding exists but is unused |
| Local server | `php artisan serve --host=127.0.0.1 --port=8000` |
| Timezone | `APP_TIMEZONE=Asia/Dhaka` (GMT+6), configured in `.env` |
| Secrets | `.env` holds the DB password; it is git-ignored. Never print, copy, or commit it |

Session, cache, and queue drivers are `database`; migrations create those tables. `php artisan storage:link` has been run and must exist for uploaded images to render.

### Environment gotchas

- The system MySQL service (port 3306) is the only usable server here. AppArmor blocks `mysqld` from using a data directory inside this project, so do not try to start a project-local MySQL instance; use the running service.
- `pdo_sqlite` is **not** installed, so `phpunit.xml` uses MySQL (`psms_testing`) instead of `:memory:`. Create that database once with `php artisan tinker --execute="DB::statement('CREATE DATABASE IF NOT EXISTS psms_testing')"`.
- All UI styling, fonts, icons, and the editor load from CDNs. Without internet the app still functions but loses styling and the rich text toolbar.
- Changing `.env` values requires `php artisan config:clear` only if config was cached; the dev server re-reads env per request.

## Project structure

```
app/
  Http/Controllers/
    Auth/LoginController.php                 # login, logout, deactivated accounts
    DashboardController.php                  # personal + administrative overview
    ProfileController.php                    # own profile show/edit/update
    LearnedProblemController.php             # add/remove learned problems
    ProblemController.php                    # CRUD, search/sort, image lifecycle
    Admin/UserController.php                 # employee list, profiles, create/edit/delete
    Admin/RoleController.php                 # custom roles + permission assignment
    Admin/PermissionController.php           # custom permissions
  Http/Middleware/EnsureUserHasPermission.php # `permission:` route middleware
  Http/Requests/
    Auth/LoginRequest.php                    # credentials + rate limiting
    ProfileUpdateRequest.php                 # own details, password change
    Admin/{StoreUserRequest,UpdateUserRequest,RoleRequest,PermissionRequest}.php
    ProblemRequest.php                       # shared rules + sanitizing + messages
    StoreProblemRequest.php / UpdateProblemRequest.php
  Models/{User,Problem,Role,Permission}.php
  Rules/OfficeEmail.php                      # optional office domain restriction
  Providers/AppServiceProvider.php           # Paginator::useBootstrapFive()
  Support/HtmlSanitizer.php                  # allowlist HTML cleaner + blank detector
config/psms.php                              # office domain + seeded administrator
database/migrations/                         # problems, users, roles/permissions, learned_problems
database/seeders/{Permission,Role,AdminUser}Seeder.php
resources/views/
  layouts/app.blade.php                      # navbar, user menu, flash, all custom CSS
  auth/login.blade.php
  dashboard.blade.php
  profile/{show,edit}.blade.php
  partials/{profile-header,learned-table,progress}.blade.php
  problems/{index,show,create,edit,_form}.blade.php
  projects/{index,show,create,edit,_form}.blade.php
  admin/project-categories/{index,create,edit,_form}.blade.php
  admin/users/{index,show,create,edit,_form}.blade.php
  admin/roles/{index,create,edit,_form}.blade.php
  admin/permissions/{index,create,edit,_form}.blade.php
routes/web.php
tests/Feature/*.php                          # 67 feature tests
```

## Routes

All application routes except login require authentication; every problems/admin route also requires a permission.

| Method | URI | Name | Requirement |
| --- | --- | --- | --- |
| GET | `/` | — | Redirects to dashboard or login |
| GET/POST | `/login` | `login`, `login.store` | guest |
| POST | `/logout` | `logout` | auth |
| GET | `/dashboard` | `dashboard` | auth |
| GET | `/profile` | `profile.show` | auth |
| GET | `/profile/edit`, PUT `/profile` | `profile.edit`, `profile.update` | auth |
| POST | `/problems/{problem}/learned` | `problems.learn` | `problems.learn` |
| DELETE | `/problems/{problem}/learned` | `problems.unlearn` | `problems.learn` |
| GET | `/problems` | `problems.index` | `problems.view` |
| GET | `/problems/create` | `problems.create` | `problems.create` |
| POST | `/problems` | `problems.store` | `problems.create` |
| GET | `/problems/{problem}` | `problems.show` | `problems.view` |
| GET | `/problems/{problem}/edit` | `problems.edit` | `problems.edit` |
| PUT/PATCH | `/problems/{problem}` | `problems.update` | `problems.edit` |
| DELETE | `/problems/{problem}` | `problems.destroy` | `problems.delete` |
| GET | `/admin/users` | `admin.users.index` | `users.view` |
| GET | `/admin/users/{user}` | `admin.users.show` | `users.view` |
| GET/POST | `/admin/users/create`, `/admin/users` | `admin.users.create`, `admin.users.store` | `users.manage` |
| GET/PUT | `/admin/users/{user}/edit`, `/admin/users/{user}` | `admin.users.edit`, `admin.users.update` | `users.manage` |
| DELETE | `/admin/users/{user}` | `admin.users.destroy` | `users.manage` |
| resource | `/admin/roles` | `admin.roles.*` | `roles.manage` |
| resource | `/admin/permissions` | `admin.permissions.*` | `roles.manage` |
| GET | `/projects` | `projects.index` | auth (scoped to membership unless `projects.view`) |
| GET/POST | `/projects/create`, `/projects` | `projects.create`, `projects.store` | `projects.create` |
| GET | `/projects/{project}` | `projects.show` | `projects.view` or project membership |
| GET/PUT/DELETE | `/projects/{project}/edit`, `/projects/{project}` | `projects.edit`, `projects.update`, `projects.destroy` | `projects.edit` / `projects.delete` |
| POST/PUT/DELETE | `/projects/{project}/members`, `/members/{member}` | `projects.members.*` | `projects.members` + membership or `projects.edit` |
| POST/PUT/DELETE | `/projects/{project}/roles`, `/roles/{role}` | `projects.roles.*` | same as members |
| POST/DELETE | `/projects/{project}/attachments`, `/attachments/{attachment}` | `projects.attachments.*` | `projects.edit` |
| resource | `/admin/project-categories` | `admin.project-categories.*` | `projects.categories` |

## Data model

- `users`: `name`, `email` (unique, office email), `employee_code` (nullable unique), `designation`, `department`, `phone`, `bio`, `is_active`, `last_login_at`, plus the standard auth columns.
- `roles`: `name` (machine key, unique), `label`, `description`, `is_system`. Seeded: `admin` (Administrator, all permissions) and `employee` (view/create/edit problems + learned list).
- `permissions`: `name` (dotted key, unique), `label`, `group`. Core keys are listed in `Permission::CORE`: `problems.view|create|edit|delete|learn`, `users.view|manage`, `roles.manage`, `projects.view|create|edit|delete|members|categories`.
- Pivots: `role_user`, `permission_role`, `permission_user` (direct grants), all unique per pair and cascading on delete.
- `problems`: `id`, `user_id` (nullable author, indexed, cleared when the employee is deleted), `title`, `description` (sanitized HTML), `image_path`, `solution` (sanitized HTML), timestamps.
- `learned_problems`: `user_id`, `problem_id`, `learned_at`, timestamps, unique(`user_id`,`problem_id`) — the database enforces "no duplicates".
- `project_categories`: `name` (unique), `description`, `is_active`; only active categories are selectable for new projects.
- `projects`: `name`, `project_category_id` (nullable, null on delete), `description` (sanitized HTML), `status` (`pending|in_progress|completed|on_hold`), `start_date`, `expected_end_date`, `created_by`. Duration is computed from the dates and never stored.
- `project_roles`: `project_id`, `name`, unique(`project_id`,`name`) — project-specific responsibilities, deliberately separate from the global `roles` (they carry no permissions).
- `project_members`: `project_id`, `project_role_id`, `user_id`, `assigned_by`, unique(`project_id`,`project_role_id`,`user_id`) — one row per responsibility, so one employee can hold several roles in a project and belong to many projects.
- `project_attachments`: `project_id`, `path`, `original_name`, `mime_type`, `size`, `uploaded_by`.
- `project_activities`: `project_id`, `user_id`, `type`, `description`, `changes` (JSON), timestamps — an append-only audit trail rendered on the project page.
- `problems.project_id`: nullable FK with null-on-delete, so deleting a project never removes its problems and every existing problem stays available.

Current database state: the original three problem records (`1 First`, `2 second`, `3 third`) with their images, now owned by `System Administrator`, plus one seeded administrator account. These are the user's records: do not delete, edit, or renumber them during testing. Use clearly named temporary rows and remove only those, or verify with HTTP GETs that do not write.

Timestamps are stored and rendered in Dhaka local time. They were migrated from UTC to local on 2026-11-16 by adding six hours to the two older rows; do not change `APP_TIMEZONE` without converting existing rows, or stored values will be misinterpreted.

## Behavior details

### Authentication and authorization
- Login accepts the office email and password, supports "keep me signed in", and throttles after 5 failed attempts per email+IP (cached `RateLimiter`, 60s lockout).
- `is_active = false` blocks login; the request is logged out and the form returns an error.
- Successful login stores `last_login_at`, regenerates the session and redirects to the dashboard (or the intended URL).
- Permissions are resolved per request: `User::permissionNames()` merges role permissions and direct grants, memoized on the model instance. `User::hasPermission()` / `hasAnyPermission()` read that cache.
- Route protection uses the `permission` middleware alias (registered in `bootstrap/app.php`); it aborts with 403.
- Blade checks use `auth()->user()->hasPermission(...)` to hide actions the employee cannot perform.
- Administrators cannot change their own roles/permissions, deactivate themselves, or delete their own account — this prevents locking the last admin out. They may still edit their own name, email and password.
- Deleting an employee removes their learned entries (cascade) and sets `problems.user_id` to null so no problem record is lost.

### Dashboard (`/dashboard`)
- Stat cards: learned count vs total problems, progress percentage (bar), problems submitted by the user, current role.
- Administrators (or anyone with `users.view`) also see active employee count, total learned records, average progress across all employees, and the top five learners.
- Recent problems (latest 5) include a one-click "add to learned list" action; recent learning shows the last 5 learned problems.

### Profile (`/profile`)
- Header partial shows avatar initials, roles, office email, employee code, designation, department, phone, join date, last login and bio.
- Stat cards: learned problems, solved progress, submissions.
- Learned problems and submitted problems are two independently paginated tables (`learned_page`, `submitted_page`).
- Employees may update their own name, email, phone and bio, and change their password (current password required). Roles, employee code and status remain admin-controlled.

### Learned list
- `POST /problems/{problem}/learned` uses `syncWithoutDetaching` with `learned_at = now()`, so a repeat submission is a no-op with an informative message; the unique index is the final guard against duplicates.
- `DELETE /problems/{problem}/learned` detaches only the current employee's entry.
- Progress is `learned / total problems * 100`, rounded, capped at 100 for display; it is never stored.
- The problems list and detail page mark learned entries; the detail page shows how many employees learned the problem.

### Problem list (`/problems`)
- Default listing: `created_at` descending, 10 per page, `withQueryString()` so search/sort survive pagination.
- Sortable columns: `sort=id|created|edited` mapped to `id|created_at|updated_at`; `direction=asc|desc`; anything else falls back to created desc.
- Search (`?search=`): title `LIKE %term%` (with `%`, `_`, `\` escaped) plus exact ID match when the term is all digits.
- Table columns: Problem ID, Problem (thumbnail, title, author, learned badge, truncated description), Created, Edited, Actions. Created/Edited are hidden below 768px with a mobile alternative.
- Below 768px a compact sort bar sits above the table; the table uses `table-layout: fixed` with `.col-id`/`.col-date`/`.col-actions` widths, which keeps it inside 320px screens. Keep those widths in mind when adding columns.
- Actions are permission-gated: View always (view permission), Edit needs `problems.edit`, Delete needs `problems.delete`.

### Create / edit / delete
- Fields in order: Problem title, Problem description, Problem image, Solution description.
- Validation (`ProblemRequest`): title required ≤255; description and solution required ≤20000 after sanitizing; image required on create, optional on update; image must be an image, mime jpg/jpeg/png/webp, ≤2 MB.
- Description and solution use Quill with the hidden-textarea sync; the server-side empty check still applies if JS fails.
- On update a new image replaces and deletes the old file; delete removes the file too. `user_id` is set from the authenticated user, never from request input.

### Admin screens
- Employee list: search across name/email/employee code, role filter, per-row learned count, progress bar, status badge; mobile rows show code-free compact progress under the name.
- Employee profile: header, stats, learned table (read-only), submitted problems, and a delete card (hidden for your own account).
- Employee form: identity fields, password (required on create, optional on update), active switch, role checkboxes, grouped direct-permission checkboxes. When editing yourself the access fields are disabled and ignored by the controller.
- Roles: list with permission/user counts, create/edit with a grouped permission matrix, delete guarded by `is_system` and by existing assignments.
- Permissions: create/edit with dotted-key validation (`regex:/^[a-z0-9_]+(\.[a-z0-9_]+)+$/`), grouped in the form; core permissions cannot be deleted.
- Role machine keys are derived once from the label (`Str::slug($label, '_')`, uniquified) and never change afterwards, so filters and code stay stable.

### Project module
- Listing (`/projects`): employees holding `projects.view` see every project; everybody else sees only the projects they hold a membership in (`Project::scopeVisibleTo`). The five counters are computed from the same scoped query, so they always match the list.
- Create/edit form: name, active category, status, start and expected end date (end must be on or after start), sanitized Quill description, up to 10 image/PDF attachments (5 MB each) and — on create only — an optional members repeater (employee plus a role name, matched case-insensitively or created as a custom project role).
- `StoreProjectRequest` only accepts active categories; `UpdateProjectRequest` also accepts the project's current category after it has been deactivated.
- Every new project receives the five `Project::DEFAULT_ROLES`; they are ordinary project roles and can be renamed or deleted. Role names are unique per project.
- Project page (`/projects/{project}`): description, attachments (preview, upload, delete), team grouped by responsibility, related problems and the paginated activity history. Member and role forms are rendered only for `projects.members` holders that manage the project (`projects.edit` or a member themselves); uploads and attachment deletion need `projects.edit`.
- Assignments are one row per responsibility (`project_members`), so one employee can hold several roles in a project; the unique key blocks duplicates and removing a member deletes just that row.
- `ProjectController@update` diffs the model: status and category changes get their own activity rows with from/to values in `changes`, other edits produce one `updated` row listing the changed fields, and every uploaded file gets an `attachment_uploaded` row. Deleting a project removes its attachment files and cascades roles, members and activity; its problems keep their rows with `project_id = null`.
- Problems: the create/edit form offers an optional project select limited to the projects the employee can access (`Project::accessibleFor`); the controller re-checks that scope and aborts with 403 otherwise, then logs `problem_linked`.
- Categories (`/admin/project-categories`): CRUD guarded by `projects.categories`; a category that still has projects cannot be deleted and inactive ones are hidden from the project form.

### Seeding
- `PermissionSeeder` creates the fourteen core permissions (five `problems.*`, three account/administration entries and six `projects.*` entries).
- `ProjectCategorySeeder` seeds the default categories (`Web Application`, `Mobile Application`, `Data & Analytics`, `Infrastructure`, `Internal Tools`).
- `RoleSeeder` creates/refreshes the built-in `admin` (all permissions) and `employee` roles. The employee role intentionally has no `projects.*` permission, so project visibility stays membership-based.
- `AdminUserSeeder` creates the administrator from `config/psms.php` (`ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`) and is idempotent (`firstOrCreate`).
- `DatabaseSeeder` calls all four, so `php artisan db:seed` is safe to re-run.

## Rich text and security

- `HtmlSanitizer::clean()` strips `<script>`/`<style>` blocks, applies a tag allowlist (`p, br, strong, b, em, i, u, s, ul, ol, li, a, h1–h4, blockquote, code, pre, hr`), drops all attributes except safe `href` and Quill's `data-list`, and forces `target="_blank" rel="noopener noreferrer"` on links.
- `ProblemRequest::prepareForValidation()` sanitizes both rich-text fields and converts visually empty HTML to `''` so `required` rejects it.
- Rendering sanitized HTML with `{!! !!}` is intentional. Never render unsanitized input this way.
- CSRF protection applies to all mutations through Blade forms; do not disable it. Delete uses `@method('DELETE')`.
- Passwords use the `hashed` cast; login is rate limited; permission checks are server-side (hiding a button is never the only guard).
- `.env` and credentials stay out of git. Office email enforcement is optional via `OFFICE_EMAIL_DOMAIN`.

## UI system and responsive rules

- Light gray page (`#f6f7f9`), white navbar, Bootstrap defaults, Inter everywhere (including Quill).
- Navbar: brand → dashboard (or login for guests), "All problems" button, search form, user dropdown (dashboard, profile, all problems, employees, roles, permissions, log out). Search/all-problems only appear with `problems.view`.
- Custom classes live in `layouts/app.blade.php`: `.brand-mark`, `.thumb*`, `.article-*`, `.section-accent*`, `.meta`, `.problem-snippet`, `.problem-dates`, `.col-id`, `.col-date`, `.col-actions`, `.action-group`, `.nav-search`, `.nav-user`, `.rich-editor`, `.modal-full-image`, `.avatar-circle`/`.avatar-sm`/`.avatar-lg`, `.stat-card`, `.stat-value`, `.stat-icon`, `.progress-thin`, `.auth-shell`, `.permission-group-title`.
- Breakpoints: 576px (compact/expanded controls), 768px (table date/progress columns and inline dates), 1280px (desktop sanity check).
- Verify at 320, 375, 768, and 1280 CSS px. Acceptance bar: `document.documentElement.scrollWidth <= innerWidth` and `table-responsive.scrollWidth <= clientWidth`.

## Verification workflow

`php artisan test` runs 39 feature tests against `psms_testing` (MySQL):

- `AuthenticationTest` — guest redirects, login, invalid credentials, deactivated accounts, logout, `/` redirects.
- `ProblemAccessTest` — list/create/edit/delete permission enforcement, authorship and image storage, employee role defaults.
- `LearnedProblemsTest` — add/remove, duplicate prevention, learn permission, profile progress (75% case), learned badge on detail.
- `AdminEmployeeManagementTest` — employee list access, employee creation with roles/direct permissions, progress views, self-deactivation/deletion guards, author clearing on delete.
- `RolePermissionManagementTest` — custom role and permission CRUD, inheritance by assigned users, built-in/core/assigned deletion guards, employee 403s.
- `DashboardProfileTest` — dashboard stats and admin snapshot, profile view/update, password change with current password, no cross-profile leakage.

Manual checks used so far:

```bash
php artisan serve --host=127.0.0.1 --port=8000
curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8000/login          # 200
curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8000/problems       # 302 -> /login for guests
# log in with a cookie jar, then: dashboard, problems, admin/users, admin/roles,
# admin/permissions, profile, profile/edit, problems/create all return 200
```

- Check `storage/logs/laravel.log` after changes; it should stay empty of errors.
- For UI work, check the rendered browser at the widths above.

## Do

- Keep controllers thin; validation in FormRequests, permission logic on the `User` model and `permission:` middleware.
- Sanitize new rich-text input before saving and render only sanitized fields with `{!! !!}`.
- Whitelist sortable columns and use bound/Eloquent queries; escape `LIKE` wildcards.
- Check permissions on the server for every state-changing action, then reflect that in the UI.
- Keep pagination at 10 per page with `withQueryString()`.
- Display times through Carbon using the app timezone; never hardcode `+06:00`.
- Delete orphaned files when replacing/deleting problems; clear `problems.user_id` when deleting an employee.
- Use `route()`/`asset()` rather than hardcoded paths or ports.
- Provide a mobile equivalent whenever a table column is hidden.
- Update this document and the README when behavior or setup changes.

## Don't

- Don't run `php artisan migrate:fresh` (or truncate tables) on the `psms` database; it destroys the user's records. Use targeted, reversible checks and temporary rows instead.
- Don't point tests (or any command) at `psms`; they must use `psms_testing`.
- Don't delete, edit, renumber, or "clean up" existing problem records or their images during testing.
- Don't commit `.env`, credentials, `vendor/`, `node_modules/`, uploaded images, or SQLite files.
- Don't weaken the sanitizer allowlist or render unsanitized HTML.
- Don't treat a hidden button as authorization; the route middleware is the boundary.
- Don't let an administrator remove their own roles, deactivate themselves, or delete their own account.
- Don't delete `Permission::CORE` entries or built-in roles; they are referenced by routes and code.
- Don't switch the problems table back to auto layout or remove the fixed column widths.
- Don't hardcode URLs, ports, timezones, page sizes, or file paths in views.
- Don't introduce a JS framework or a required CSS build for the UI.
- Don't remove the Quill hidden-textarea sync or the server-side empty check.

## Common commands

```bash
php artisan serve            # http://127.0.0.1:8000
php artisan migrate          # apply schema changes
php artisan db:seed          # permissions, roles, administrator (idempotent)
php artisan storage:link     # publish uploads (already done)
php artisan config:clear     # after changing env/config
php artisan test             # 39 feature tests against psms_testing
php artisan route:list --path=admin
```

## Known limitations / possible next work

- No self-service registration or password reset by email (`MAIL_MAILER=log`); administrators create accounts and set passwords.
- No image optimization or thumbnails.
- Numeric search matches both the ID and titles containing the number.
- Rich text supports a limited tag set (no images, tables, or embedded media inside content).
- Learning progress is a simple learned/total ratio; there is no per-problem difficulty, quiz or certification concept.
- Auditing is limited to `last_login_at`, author and learned timestamps.
