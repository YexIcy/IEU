<?php

namespace App\Imports;

use App\Models\Student;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class StudentsImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            $row = $this->normalizeRow($row->toArray());

            if (empty($row['student_id'])) {
                continue;
            }

            $fullName = trim(($row['first_name'] ?? '').' '.($row['last_name'] ?? ''));
            $username = $row['username'] ?? $row['student_id'];
            $institutionalEmail = str_contains($username, '@') ? $username : null;

            Student::updateOrCreate(
                ['matricula' => $row['student_id']],
                [
                    'full_name' => $fullName ?: $row['student_id'],
                    'institutional_email' => $institutionalEmail,
                    'blackboard_username' => $row['username'] ?? null,
                    'notification_channel' => 'email',
                    'is_active' => true,
                ]
            );
        }
    }

    protected function normalizeRow(array $row): array
    {
        return [
            'student_id' => $row['student_id'] ?? $row['id_de_estudiante'] ?? $row['id_estudiante'] ?? $row['matricula'] ?? null,
            'first_name' => $row['first_name'] ?? $row['nombre'] ?? null,
            'last_name' => $row['last_name'] ?? $row['apellidos'] ?? null,
            'username' => $row['nombre_de_usuario'] ?? $row['usuario'] ?? $row['email'] ?? null,
            'email' => $row['email'] ?? null,
            'phone' => $row['phone'] ?? $row['telefono'] ?? null,
        ];
    }
}
