<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Crear permisos básicos
        $permissions = [
            // Usuarios
            'view_users',
            'create_users',
            'edit_users',
            'delete_users',

            // Estudiantes
            'view_students',
            'create_students',
            'edit_students',
            'delete_students',

            // Profesores
            'view_teachers',
            'create_teachers',
            'edit_teachers',
            'delete_teachers',

            // Programas
            'view_programs',
            'create_programs',
            'edit_programs',
            'delete_programs',

            // Asignaturas
            'view_subjects',
            'create_subjects',
            'edit_subjects',
            'delete_subjects',

            // Grupos
            'view_groups',
            'create_groups',
            'edit_groups',
            'delete_groups',

            // Cursos y secciones
            'view_course_sections',
            'create_course_sections',
            'edit_course_sections',
            'delete_course_sections',

            // Inscripciones
            'view_enrollments',
            'create_enrollments',
            'edit_enrollments',
            'delete_enrollments',

            // Calificaciones
            'view_grades',
            'manage_grades',
            'create_grades',
            'edit_grades',
            'delete_grades',

            // Asistencia
            'view_attendance',
            'manage_attendance',
            'create_attendance',
            'edit_attendance',
            'delete_attendance',

            // Reportes y exportaciones
            'view_reports',
            'export_reports',
            'export_blackboard',

            // Administración del sistema
            'view_roles',
            'create_roles',
            'edit_roles',
            'delete_roles',

            'view_permissions',
            'create_permissions',
            'edit_permissions',
            'delete_permissions',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // Asignar todos los permisos al rol admin
        $adminRole = Role::where('name', 'admin')->first();
        if ($adminRole) {
            $adminRole->syncPermissions($permissions);
        }
    }
}
