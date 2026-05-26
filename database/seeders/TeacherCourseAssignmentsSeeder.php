<?php

namespace Database\Seeders;

use App\Models\AcademicPeriod;
use App\Models\CourseSection;
use App\Models\Group;
use App\Models\Program;
use App\Models\Subject;
use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class TeacherCourseAssignmentsSeeder extends Seeder
{
    public function run(): void
    {
        Role::findOrCreate('teacher', 'web');

        $academicPeriods = AcademicPeriod::query()->get();

        foreach ($this->assignments() as $assignment) {
            $program = $this->resolveProgram($assignment['class']);
            $academicPeriod = $this->resolveAcademicPeriodForClass($assignment['class'], $academicPeriods);
            $group = $this->resolveGroup($academicPeriod, $program, $assignment['class']);
            $subject = $this->resolveSubject($assignment['subject']);
            $teacher = $this->resolveTeacher($assignment['teacher']);

            CourseSection::query()->updateOrCreate(
                [
                    'group_id' => $group->id,
                    'subject_id' => $subject->id,
                ],
                [
                    'teacher_id' => $teacher?->id,
                    'code' => $group->code.'-'.$subject->code,
                    'blackboard_course_name' => $group->code.' - '.$subject->name,
                    'status' => 'active',
                    'starts_at' => $academicPeriod->start_date,
                    'ends_at' => $academicPeriod->end_date,
                    'session_length_hours' => $assignment['length'],
                    'periods_per_week' => $assignment['periods_per_week'],
                ],
            );
        }
    }

    protected function resolveAcademicPeriodForClass(string $classCode, Collection $academicPeriods): AcademicPeriod
    {
        static $selectedPeriods = [];

        if (isset($selectedPeriods[$classCode])) {
            return $selectedPeriods[$classCode];
        }

        $selectedPeriods[$classCode] = $academicPeriods->random();

        return $selectedPeriods[$classCode];
    }

    protected function resolveProgram(string $classCode): Program
    {
        $prefix = strtoupper((string) preg_replace('/[^A-Z].*/', '', Str::upper($classCode)));
        $prefix = $prefix !== '' ? $prefix : 'GEN';

        return Program::query()->firstOrCreate(
            ['code' => 'TEMP-'.$prefix],
            [
                'name' => 'Programa temporal '.$prefix,
                'level' => 'operacion',
                'modality' => 'escolar',
                'is_active' => true,
            ],
        );
    }

    protected function resolveGroup(AcademicPeriod $academicPeriod, Program $program, string $classCode): Group
    {
        return Group::query()->updateOrCreate(
            [
                'academic_period_id' => $academicPeriod->id,
                'program_id' => $program->id,
                'code' => $classCode,
            ],
            [
                'name' => $classCode,
                'is_active' => true,
            ],
        );
    }

    protected function resolveSubject(string $subjectName): Subject
    {
        $normalizedName = Str::of($subjectName)
            ->ascii()
            ->squish()
            ->upper()
            ->value();

        $code = 'TMP-'.strtoupper(substr(md5($normalizedName), 0, 8));

        return Subject::query()->firstOrCreate(
            ['code' => $code],
            [
                'name' => Str::title(Str::lower($normalizedName)),
                'credits' => 20,
                'is_active' => true,
            ],
        );
    }

    protected function resolveTeacher(string $teacherName): ?User
    {
        $normalizedName = Str::of($teacherName)
            ->ascii()
            ->squish()
            ->upper()
            ->value();

        if ($normalizedName === '' || $normalizedName === 'POR ASIGNAR') {
            return null;
        }

        $email = $this->teacherEmail($normalizedName);
        $defaultPassword = env('FILAMENT_ADMIN_PASSWORD', 'Password123!');

        $teacher = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $normalizedName,
                'password' => $defaultPassword,
                'email_verified_at' => now(),
            ],
        );

        if ($teacher->name !== $normalizedName) {
            $teacher->update(['name' => $normalizedName]);
        }

        $teacher->assignRole('teacher');

        TeacherProfile::query()->firstOrCreate(
            ['user_id' => $teacher->id],
            [
                'department' => 'Carga docente temporal',
                'is_active' => true,
            ],
        );

        return $teacher;
    }

    protected function teacherEmail(string $teacherName): string
    {
        $slug = Str::of($teacherName)
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '.')
            ->trim('.')
            ->limit(40, '')
            ->value();

        return $slug.'.'.substr(md5($teacherName), 0, 4).'@teachers.local';
    }

    protected function assignments(): array
    {
        return [
            ['teacher' => 'CRUZ GALINDEZ GUIEDANI', 'class' => 'AH12', 'subject' => 'LIDERAZGO PARA EL DESARROLLO ESTRATEGICO', 'length' => 2, 'periods_per_week' => 4],
            ['teacher' => 'ACEVEDO ROJAS AGUSTIN', 'class' => 'AH12', 'subject' => 'ESTANDARES INTERNACIONALES DE HOTELERIA', 'length' => 2, 'periods_per_week' => 4],
            ['teacher' => 'SANTANA MENDEZ ALMA LUCINA', 'class' => 'AH12', 'subject' => 'ORGANIZACION DE CONGRESOS, GRUPOS Y CONVENCIONES', 'length' => 2, 'periods_per_week' => 4],
            ['teacher' => 'SANCHEZ SEGUNDO NESTOR ALEJANDRO', 'class' => 'AH12', 'subject' => 'VENTAS EN TURISMO', 'length' => 2, 'periods_per_week' => 4],
            ['teacher' => 'CORONEL VIVANCO NADIA', 'class' => 'AH12', 'subject' => 'TURISMO SUSTENTABLE', 'length' => 2, 'periods_per_week' => 4],
            ['teacher' => 'POR ASIGNAR', 'class' => 'AH12', 'subject' => 'OPTATIVA IX', 'length' => 2, 'periods_per_week' => 4],
            ['teacher' => 'CISNEROS CABRERA IRVIN RADAMANTIS', 'class' => 'AH13', 'subject' => 'EMPRENDEDORES', 'length' => 2, 'periods_per_week' => 4],
            ['teacher' => 'HC INFORMATICA TURISMO', 'class' => 'AH13', 'subject' => 'INFORMATICA APLICADA A LA HOSPITALIDAD', 'length' => 2, 'periods_per_week' => 4],
            ['teacher' => 'BARRALES ANAYA JONATHAN GIOVANNI', 'class' => 'AH13', 'subject' => 'ENOLOGIA Y MARIDAJE', 'length' => 2, 'periods_per_week' => 4],
            ['teacher' => 'CASTRO DAVILA MARIA JUANITA', 'class' => 'AH13', 'subject' => 'FINANZAS', 'length' => 2, 'periods_per_week' => 4],
            ['teacher' => 'CRUZ GALINDEZ GUIEDANI', 'class' => 'AH13', 'subject' => 'CAPTACION DEL TALENTO', 'length' => 2, 'periods_per_week' => 3],
            ['teacher' => 'SANCHEZ SEGUNDO NESTOR ALEJANDRO', 'class' => 'AH13', 'subject' => 'ESTRATEGIAS DE SERVICIOS AL CLIENTE', 'length' => 2, 'periods_per_week' => 4],
            ['teacher' => 'LOPEZ FLORES GALDINO ISAAC', 'class' => 'AH13', 'subject' => 'INGLES V', 'length' => 2, 'periods_per_week' => 4],
            ['teacher' => 'OJEDA LEON JUAN SALVADOR', 'class' => 'AH14', 'subject' => 'HERRAMIENTAS TECNOLOGICAS PARA LA PRODUCTIVIDAD', 'length' => 2, 'periods_per_week' => 4],
            ['teacher' => 'SANCHEZ SEGUNDO NESTOR ALEJANDRO', 'class' => 'AH14', 'subject' => 'ESTRUCTURA Y ORGANIZACION HOTELERA', 'length' => 2, 'periods_per_week' => 4],
            ['teacher' => 'AVALOS SANCHEZ HUGO', 'class' => 'AH14', 'subject' => 'MATEMATICAS BASICAS', 'length' => 2, 'periods_per_week' => 4],
            ['teacher' => 'VILLORIA TORRALBA VALERIA', 'class' => 'AH14', 'subject' => 'MANEJO HIGIENICO DE ALIMENTOS', 'length' => 2, 'periods_per_week' => 4],
            ['teacher' => 'CORONEL VIVANCO NADIA', 'class' => 'AH14', 'subject' => 'PATRIMONIO TURISTICO', 'length' => 2, 'periods_per_week' => 4],
            ['teacher' => 'ROSAS DE LA LLAVE KARINA', 'class' => 'AH14', 'subject' => 'INGLES II', 'length' => 4, 'periods_per_week' => 4],
            ['teacher' => 'QUIROGA JIMENEZ ROSALIA', 'class' => 'AQ01', 'subject' => 'ARQUITECTURA MESOAMERICANA', 'length' => 2, 'periods_per_week' => 4],
            ['teacher' => 'GOMEZ SALDANA MARIANA', 'class' => 'AQ01', 'subject' => 'REPRESENTACION GRAFICA', 'length' => 2, 'periods_per_week' => 4],
        ];
    }
}
