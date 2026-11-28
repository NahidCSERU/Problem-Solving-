# Problem & Solution Management System

A Laravel application for recording problems, the image that shows them, and the solution that resolved each one — with role-based accounts and per-employee learning progress tracking.

See [PROJECT_OVERVIEW.md](PROJECT_OVERVIEW.md) for the architecture, key files, conventions, and do/don't guidelines.

## Features

### Problems
- Create, view, edit, and delete problem records with confirmation before deletion.
- Secure image uploads (JPG, JPEG, PNG, WebP; max 2 MB) with old files removed on replace/delete.
- Rich text descriptions and solutions (Quill editor), sanitized server-side before saving.
- Search by problem ID or title from the navbar; sortable table by problem ID, created date, and edited date, 10 rows per page.
- Blog-style problem detail page with a full-size image viewer, author and learner count.
- View / Edit / Delete actions appear only for employees holding the matching permission.

### Projects
- Project dashboard with total, pending, in-progress, completed and on-hold counters, plus search, status and category filters.
- Each project has a name, active-only category, rich text description, status, start date, expected end date, computed duration and multiple image/PDF attachments (5 MB each, up to 10 per upload).
- Project-specific responsibilities (UI/UX Designer, Frontend Developer, Backend Developer, Mobile App Developer, Project Manager, plus custom roles) are stored separately from the global login roles. An employee can hold several responsibilities and belong to many projects.
- Projects can be created without members; members and roles can be added, reassigned or removed later from the project page by employees with the member-management permission.
- Project categories support active/inactive status; inactive categories remain on existing projects but cannot be chosen for new ones.
- Problems can be linked to a project when they are created or edited. Project members can submit problems under their project, and the project page lists them.
- Every project has an activity history: creation, detail/status/category changes, role creation/renaming/deletion, member assignments/removals, attachment uploads/deletions and linked problems, each with the acting employee and timestamp.

### Accounts and access control
- Login with an office email address and password; optional `OFFICE_EMAIL_DOMAIN` restriction.
- Deactivated accounts cannot sign in.
- Roles bundle permissions; employees can also receive individual permissions directly.
- Administrators can create, edit and delete custom roles and custom permissions, and assign both to employees.
- Built-in roles and core permissions used by the application cannot be deleted.

### Dashboard, profile and learned list
- Dashboard with learned count, progress percentage, personal submissions, recent problems and recent learning activity.
- Administrators additionally see active employees, total learned records, average progress and top learners.
- Personal profile page with employee details, learned problems, submitted problems and progress; employees can edit their own name, email, phone, bio and password.
- Any problem can be added to a personal learned list and removed again; duplicates are prevented by a unique database constraint.
- Learned problems render separately in the profile and progress is tracked as `learned / total problems`.

### Admin and employee management
- Employee list with search, role filter, learned count, progress and status.
- Individual employee profile showing roles, contact details, last login, learned problems, submitted problems and progress.
- Create employees with roles, direct permissions and an optional employee code, designation and department.
- Administrators cannot change their own roles, deactivate themselves or delete their own account.

## Tech stack

- Laravel 13 / PHP 8.3+
- MySQL 8
- Bootstrap 5 and Bootstrap Icons (CDN)
- Quill 2 rich text editor (CDN)

## Getting started

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configure the database in `.env` (`DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`), then:

```bash
php artisan migrate
php artisan db:seed          # permissions, roles and the first administrator
php artisan storage:link
php artisan serve
```

The app is served at <http://127.0.0.1:8000>. Uploaded problem images live in `storage/app/public/problems`; project attachments live in `storage/app/public/projects`.

### First login

`php artisan db:seed` creates an administrator from `config/psms.php`, which reads these environment values:

| Variable | Default |
| --- | --- |
| `ADMIN_NAME` | `System Administrator` |
| `ADMIN_EMAIL` | `admin@psms.local` |
| `ADMIN_PASSWORD` | `password` |

Sign in with that account and change the password from **My profile**. Create employee accounts from **Employees → Add employee**.

### Optional office email restriction

Set `OFFICE_EMAIL_DOMAIN=your-company.com` in `.env` to restrict employee creation and login to that domain. Leave it empty to accept any valid email address.

## Tests

```bash
php artisan test
```

The suite runs against a dedicated MySQL database (`psms_testing`, configured in `phpunit.xml`) and never touches the development data. Create it once if it does not exist:

```bash
php artisan tinker --execute="DB::statement('CREATE DATABASE IF NOT EXISTS psms_testing')"
```

## Timezone

Times are rendered in the application timezone, configured with `APP_TIMEZONE` in `.env` (defaults to `Asia/Dhaka`, GMT+6 in this project).
