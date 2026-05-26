<?php

namespace Database\Seeders;

use Database\Seeders\Support\SeedsProgramCurriculum;
use Illuminate\Database\Seeder;

class AccountingAndFinanceProgramSeeder extends Seeder
{
    use SeedsProgramCurriculum;

    public function run(): void
    {
        $this->seedProgramCurriculum(
            'LCFI',
            'Licenciatura en Contaduria y Finanzas',
            $this->subjectsByQuarter(),
        );
    }

    protected function subjectsByQuarter(): array
    {
        return [
            1 => [
                ['code' => 'ELCP2401', 'name' => 'Contabilidad I'],
                ['code' => 'ETLTA2401', 'name' => 'Teoria de la Administracion'],
                ['code' => 'ETLFE2401', 'name' => 'Fundamentos de Economia'],
                ['code' => 'ETLMB2401', 'name' => 'Matematicas Basicas'],
                ['code' => 'ELCFI2402', 'name' => 'Derecho Privado'],
                ['code' => 'ESLTG2401', 'name' => 'Tecnologia y Gestion de la Informacion'],
                ['code' => 'ETLIN2301', 'name' => 'Ingles 1'],
            ],
            2 => [
                ['code' => 'ELCFI2403', 'name' => 'Contabilidad II'],
                ['code' => 'ETLMC2401', 'name' => 'Microeconomia'],
                ['code' => 'ETLMF2401', 'name' => 'Matematicas Financieras'],
                ['code' => 'ELCFI2404', 'name' => 'Derecho Publico'],
                ['code' => 'ETLBE2401', 'name' => 'Bases Epistemologicas del Conocimiento'],
                ['code' => 'ESLLC2301', 'name' => 'Liderazgo y Comunicacion'],
                ['code' => 'ETLIN2302', 'name' => 'Ingles 2'],
            ],
            3 => [
                ['code' => 'ELCFI2405', 'name' => 'Contabilidad III'],
                ['code' => 'ELCFI2406', 'name' => 'Responsabilidad Legal del Contador'],
                ['code' => 'ETLMR2401', 'name' => 'Macroeconomia'],
                ['code' => 'ETLES2401', 'name' => 'Estadistica'],
                ['code' => 'ETLRH2401', 'name' => 'Recursos Humanos'],
                ['code' => 'ESLDI2301', 'name' => 'Diversidad e Inclusion'],
                ['code' => 'ETLIN2303', 'name' => 'Ingles 3'],
            ],
            4 => [
                ['code' => 'ETLCS2401', 'name' => 'Costos I'],
                ['code' => 'ETLFN2401', 'name' => 'Finanzas I'],
                ['code' => 'ELCFI2407', 'name' => 'Contabilidad Estrategica de Sociedades'],
                ['code' => 'ELCFI2408', 'name' => 'Auditoria I'],
                ['code' => 'ELCFI2409', 'name' => 'Paquetes Computacionales'],
                ['code' => 'ETLPR2401', 'name' => 'Presupuestos'],
                ['code' => 'ETLIN2304', 'name' => 'Ingles 4'],
            ],
            5 => [
                ['code' => 'ETLCS2402', 'name' => 'Costos II'],
                ['code' => 'ELCFI2410', 'name' => 'Finanzas II'],
                ['code' => 'ETLIM2401', 'name' => 'Impuestos I'],
                ['code' => 'ELCFI2411', 'name' => 'Auditoria II'],
                ['code' => 'ETLDF2401', 'name' => 'Derecho Fiscal'],
                ['code' => 'ELCFI2412', 'name' => 'Administracion Financiera'],
            ],
            6 => [
                ['code' => 'ELCFI2413', 'name' => 'Costos III'],
                ['code' => 'ETLDS2401', 'name' => 'Derecho de la Seguridad Social'],
                ['code' => 'ETLIM2402', 'name' => 'Impuestos II'],
                ['code' => 'ELCFI2414', 'name' => 'Contabilidades Especiales I'],
                ['code' => 'ELCFI2415', 'name' => 'Mercados Financieros'],
                ['code' => 'ESLES2301', 'name' => 'Economia Sustentable'],
            ],
            7 => [
                ['code' => 'ELCFI2416', 'name' => 'Tendencias Financieras'],
                ['code' => 'ELCFI2417', 'name' => 'Planeacion Estrategica Financiera'],
                ['code' => 'ELCFI2418', 'name' => 'Contencioso Fiscal'],
                ['code' => 'ELCFI2419', 'name' => 'Contabilidades Especiales II'],
                ['code' => 'ELCFI2420', 'name' => 'Auditoria Gubernamental'],
                ['code' => 'ESLEP2301', 'name' => 'Etica y Practica Profesional'],
            ],
            8 => [
                ['code' => 'ELCFI2421', 'name' => 'Estrategia y Control de Riesgo Financiero'],
                ['code' => 'ELCFI2422', 'name' => 'Reexpresion de Estados Financieros'],
                ['code' => 'ETLCD2401', 'name' => 'Comportamiento y Desarrollo Organizacional'],
                ['code' => 'ETLAP2401', 'name' => 'Aplicacion de Plan de Negocios'],
                ['code' => 'ELCFI2423', 'name' => 'Derecho Empresarial'],
                ['code' => 'ETLSI2301', 'name' => 'Seminario de Investigacion I'],
            ],
            9 => [
                ['code' => 'ELCFI2424', 'name' => 'Estrategias Financieras en PYMES'],
                ['code' => 'ELCFI2425', 'name' => 'Simuladores Financieros'],
                ['code' => 'ELCFI2426', 'name' => 'Problematica Contemporanea'],
                ['code' => 'ETLFP2401', 'name' => 'Formulacion y Evaluacion de Proyectos de Inversion con Financiamiento'],
                ['code' => 'ELCFI2427', 'name' => 'Analisis e Interpretacion de Estados Financieros'],
                ['code' => 'ETLSI2302', 'name' => 'Seminario de Investigacion II'],
            ],
        ];
    }
}
