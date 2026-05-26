<x-filament-widgets::widget>
    <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-gradient-to-br from-slate-950 via-slate-900 to-orange-900 text-white shadow-2xl">
        <div class="grid gap-6 px-6 py-7 lg:grid-cols-[1.5fr,1fr] lg:px-8">
            <div>

                <div class="mt-6 flex flex-wrap gap-3">
                    <a
                        href="{{ \App\Filament\Resources\Programs\ProgramResource::getUrl() }}"
                        class="inline-flex items-center rounded-full bg-white px-4 py-2 text-sm font-medium text-slate-900 transition hover:bg-orange-100"
                    >
                        Ver programas
                    </a>
                    <a
                        href="{{ \App\Filament\Resources\CourseSections\CourseSectionResource::getUrl() }}"
                        class="inline-flex items-center rounded-full border border-white/20 bg-white/10 px-4 py-2 text-sm font-medium text-white transition hover:bg-white/20"
                    >
                        Revisar secciones
                    </a>
                    <a
                        href="{{ \App\Filament\Pages\ImportBlackboard::getUrl() }}"
                        class="inline-flex items-center rounded-full border border-orange-300/40 bg-orange-400/20 px-4 py-2 text-sm font-medium text-orange-50 transition hover:bg-orange-400/30"
                    >
                        Importar Blackboard
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
