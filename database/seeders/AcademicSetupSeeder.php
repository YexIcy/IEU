<?php

namespace Database\Seeders;

use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class AcademicSetupSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['admin', 'coordinator', 'teacher'] as $roleName) {
            Role::findOrCreate($roleName, 'web');
        }

        if (! app()->environment('local')) {
            return;
        }

        $adminEmail = env('FILAMENT_ADMIN_EMAIL', 'admin@academic.local');
        $adminPassword = env('FILAMENT_ADMIN_PASSWORD', 'Password123!');
        $adminName = env('FILAMENT_ADMIN_NAME', 'Administrador Académico');

        $admin = User::query()->firstOrCreate(
            ['email' => $adminEmail],
            [
                'name' => $adminName,
                'password' => $adminPassword,
                'email_verified_at' => now(),
            ],
        );

        $admin->assignRole('admin');

        TeacherProfile::query()->firstOrCreate(
            ['user_id' => $admin->id],
            [
                'department' => 'Coordinación Académica',
                'is_active' => true,
            ],
        );

        // Ejecutar el seeder de permisos
        $this->call(PermissionSeeder::class);
    }
}
