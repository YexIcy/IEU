# AGENTS.md

## Stack
- Laravel 12 + Filament 5 (admin panel en `/admin`)
- Spatie Laravel Permission (roles: `admin`, `coordinator`, `teacher`)
- Vite (TailwindCSS + Alpine.js)
- PHPUnit (tests usan SQLite in-memory)
- Default DB: SQLite (`database/database.sqlite`)

## Developer Commands

```bash
# Full dev environment (server + queue + logs + vite)
composer run dev

# Run tests
composer run test
# or: php artisan test

# Single test
php artisan test --filter=TestClassName

# Lint
vendor/bin/pint

# Clear all caches
php artisan optimize:clear
```

## Setup Order
1. `composer install`
2. `npm install`
3. `cp .env.example .env` + `php artisan key:generate`
4. `php artisan migrate`
5. `php artisan db:seed` — crea roles, permisos y usuario admin
6. `npm run build` (o `npm run dev` para HMR)

## Default Admin
- Email: `admin@academic.local` / Password: `Password123!`
- Configurable via `FILAMENT_ADMIN_EMAIL`, `FILAMENT_ADMIN_PASSWORD`, `FILAMENT_ADMIN_NAME` env vars
- Admin user solo se crea en ambiente `local` (ver `AcademicSetupSeeder:19`)

## Architecture

### Entry Points
- **Admin panel**: `app/Providers/Filament/AdminPanelProvider.php` — panel `admin` en ruta `/admin`, auto-descubre recursos en `app/Filament/Resources/`
- **Web routes**: `routes/web.php` — Breeze auth + profile management
- **Auth routes**: `routes/auth.php` — Laravel Breeze auth flow

### Models (16 en `app/Models/`)
Catalog: `User`, `Student`, `TeacherProfile`, `Program`, `Subject`, `Group`, `GroupMembership`
Operations: `CourseSection`, `Enrollment`, `GradingPeriod`, `GradingComponent`, `GradeEntry`, `AttendanceSession`, `AttendanceRecord`, `AcademicPeriod`, `BlackboardExport`

### Filament Resources (en `app/Filament/Resources/`)
One resource per model + `RoleResource` y `PermissionResource` para gestión de roles/permisos desde el panel.

### Blackboard Import Flow (pieza central del sistema)
- El CSV exportado de Blackboard es la fuente principal de datos: crea alumnos, secciones de curso y calificaciones de un solo archivo
- Importers en `app/Imports/`: `StudentsImport`, `CourseSectionsImport`, `GradesImport` (usando `maatwebsite/excel`)
- Formato del CSV: columnas en español (`"Apellidos"`, `"Nombre"`, `"ID de estudiante"`, etc.) + columnas de calificación con sufijo `|<blackboard_id>` (ej: `"P2-Actividad individual [Puntos totales: 20 Puntuación] |3496358"`)
- Los archivos CSV subidos se guardan en `storage/app/public/`
- Las importaciones hacen upsert: crean automáticamente subjects, groups, teachers y enrollments si no existen
- Archivos de ejemplo en `samples/`

### Seeders
- `DatabaseSeeder` → `AcademicSetupSeeder` → `PermissionSeeder`
- `AcademicSetupSeeder` crea los 3 roles y el usuario admin, luego llama `PermissionSeeder`
- `PermissionSeeder` crea todos los permisos CRUD por módulo y los asigna al rol `admin`

## Testing
- PHPUnit config en `phpunit.xml` — SQLite in-memory (`:memory:`)
- Tests en `tests/Feature/` y `tests/Unit/`
- Base test class: `tests/TestCase.php`

## Key Conventions
- Filament resources auto-discovered — no registrar manualmente
- Permisos se crean con `Spatie\Permission\Models\Permission::findOrCreate()`
- Roles se asignan via `$user->assignRole('role_name')`
- Los imports de Blackboard hacen upsert (actualizan si existen, crean si no)
