<x-filament-panels::page>
    <x-filament-panels::header :title="'Importar Blackboard'" />
    <!-- 
        <div class="mb-6 overflow-hidden rounded-3xl border border-slate-200 bg-gradient-to-r from-amber-50 via-white to-orange-50 shadow-sm">
            <div class="grid gap-6 px-6 py-6 lg:grid-cols-[1.4fr,1fr] lg:px-8">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-orange-600">Flujo recomendado</p>
                    <h2 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">Carga tus archivos en tres pasos para evitar inconsistencias.</h2>
                    <p class="mt-3 max-w-2xl text-sm leading-6 text-slate-600">
                        Empieza por alumnos, continua con secciones y termina con calificaciones. Asi garantizas que el sistema ya tenga creados los catalogos y relaciones operativas.
                    </p>
                </div>

                <div class="grid gap-3 sm:grid-cols-3 lg:grid-cols-1">
                    <div class="rounded-2xl border border-orange-100 bg-white/80 p-4">
                        <p class="text-sm font-semibold text-slate-900">1. Alumnos</p>
                        <p class="mt-1 text-xs leading-5 text-slate-600">Matricula, nombre y usuario o correo institucional.</p>
                    </div>
                    <div class="rounded-2xl border border-orange-100 bg-white/80 p-4">
                        <p class="text-sm font-semibold text-slate-900">2. Secciones</p>
                        <p class="mt-1 text-xs leading-5 text-slate-600">Crea grupos, materias y secciones del periodo operativo.</p>
                    </div>
                    <div class="rounded-2xl border border-orange-100 bg-white/80 p-4">
                        <p class="text-sm font-semibold text-slate-900">3. Calificaciones</p>
                        <p class="mt-1 text-xs leading-5 text-slate-600">Importa al final y siempre vinculando una seccion existente.</p>
                    </div>
                </div>
            </div>
        </div> -->

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm ring-1 ring-slate-950/5">
            <h3 class="mb-2 text-lg font-semibold text-slate-900">Alumnos</h3>
            <p class="mb-4 text-sm text-slate-600">Importa o actualiza alumnos por matricula.</p>
            {{ $this->importStudents }}
        </div>

        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm ring-1 ring-slate-950/5">
            <h3 class="mb-2 text-lg font-semibold text-slate-900">Calificaciones</h3>
            <p class="mb-4 text-sm text-slate-600">Importa calificaciones para una seccion existente.</p>
            {{ $this->importGrades }}
        </div>
    </div>
</x-filament-panels::page>
