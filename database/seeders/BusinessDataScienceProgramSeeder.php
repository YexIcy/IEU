<?php

namespace Database\Seeders;

use Database\Seeders\Support\SeedsProgramCurriculum;
use Illuminate\Database\Seeder;

class BusinessDataScienceProgramSeeder extends Seeder
{
    use SeedsProgramCurriculum;

    public function run(): void
    {
        $this->seedProgramCurriculum(
            'LCDN',
            'Licenciatura en Ciencias de Datos para Negocios',
            $this->subjectsByQuarter(),
        );
    }

    protected function subjectsByQuarter(): array
    {
        return [
            1 => [
                ['code' => 'ELCDN2201', 'name' => 'Fundamentos de Estadistica'],
                ['code' => 'ELCDN2202', 'name' => 'Big Data Empresarial'],
                ['code' => 'ELCDN2203', 'name' => 'Lenguajes de Programacion'],
                ['code' => 'ETLRL01', 'name' => 'Razonamiento Logico Matematico'],
                ['code' => 'ETLTG01', 'name' => 'Tecnologia y Gestion de la Informacion'],
                ['code' => 'ELCDN2204', 'name' => 'Computo Distribuido'],
            ],
            2 => [
                ['code' => 'ELCDN2205', 'name' => 'Estadistica Computacional'],
                ['code' => 'ELCDN2206', 'name' => 'Mineria y Analisis de Datos'],
                ['code' => 'RETLMA01', 'name' => 'Matematicas'],
                ['code' => 'ETPLC01', 'name' => 'Pensamiento Critico y Creativo'],
                ['code' => 'ELCDN2207', 'name' => 'Problemas Socioeconomicos de Mexico'],
                ['code' => 'ELCDN2208', 'name' => 'Gestion de Proyectos'],
            ],
            3 => [
                ['code' => 'ELCDN2209', 'name' => 'Estadistica Multivariada y Datos Categoricos'],
                ['code' => 'ELCDN2210', 'name' => 'Metodos Numericos y Optimizacion'],
                ['code' => 'ETLMA02', 'name' => 'Matematicas Avanzadas'],
                ['code' => 'ESLTH2201', 'name' => 'Taller de Habilidades de Comunicacion'],
                ['code' => 'ELCDN2211', 'name' => 'Sistemas Operativos Avanzados'],
                ['code' => 'ELCDN2212', 'name' => 'Econometria'],
            ],
            4 => [
                ['code' => 'ETLPE01', 'name' => 'Probabilidad y Estadistica'],
                ['code' => 'ESLTD2201', 'name' => 'Toma de Decisiones para la Mejora Continua'],
                ['code' => 'ETLDM01', 'name' => 'Derecho Mercantil'],
                ['code' => 'ELCDN2213', 'name' => 'Sistemas de Informacion Internacional'],
                ['code' => 'ELCDN2214', 'name' => 'Aprendizaje de Maquina'],
                ['code' => 'ELCDN2215', 'name' => 'Modelos de Regresion Aplicada'],
            ],
            5 => [
                ['code' => 'ELCDN2216', 'name' => 'Estrategia de Datos'],
                ['code' => 'ELCDN2217', 'name' => 'Sistemas Complejos Adaptativos'],
                ['code' => 'ELCDN2218', 'name' => 'Investigacion de Negocios'],
                ['code' => 'ELCDN2219', 'name' => 'Analisis de Algoritmos'],
                ['code' => 'ESLTI2201', 'name' => 'Taller de Inteligencia Emocional'],
                ['code' => 'ETLCA01', 'name' => 'Calidad'],
            ],
            6 => [
                ['code' => 'ELCDN2220', 'name' => 'Metodos de Gran Escala'],
                ['code' => 'ELCDN2221', 'name' => 'Desarrollo de Negocios de Alta Tecnologia'],
                ['code' => 'ESLED2201', 'name' => 'Etica para el Desarrollo Profesional'],
                ['code' => 'ELCDN2222', 'name' => 'Sistemas de Investigacion de Mercados Cuantitativa'],
                ['code' => 'ETLTC01', 'name' => 'Trabajo Colaborativo'],
                ['code' => 'ELCDN2223', 'name' => 'Tecnicas Avanzadas de Analisis de Datos'],
            ],
            7 => [
                ['code' => 'ELCDN2224', 'name' => 'Formulacion y Evaluacion de Proyectos Mercadologicos'],
                ['code' => 'ELCDN2225', 'name' => 'Informacion Financiera'],
                ['code' => 'ESLIP2201', 'name' => 'Implementacion Plan de Negocios'],
                ['code' => 'ELCDN2226', 'name' => 'Sistemas de Investigacion de Mercados Cualitativa'],
                ['code' => 'ETLI01', 'name' => 'Liderazgo'],
                ['code' => 'ELCDN2227', 'name' => 'Analisis de Datos Temporales Financieros'],
            ],
            8 => [
                ['code' => 'ELCDN2228', 'name' => 'Mercadotecnia de Servicios Internacionales'],
                ['code' => 'RETLAC01', 'name' => 'Analisis del Comportamiento del Consumidor'],
                ['code' => 'ETLMN01', 'name' => 'Mercados Financieros'],
                ['code' => 'ETLPI01', 'name' => 'Proyecto de Intervencion 1'],
                ['code' => 'ETLSI2201', 'name' => 'Seminario de Induccion a la Vida Profesional'],
                ['code' => 'ELCDN2229', 'name' => 'Visualizacion de Datos'],
            ],
            9 => [
                ['code' => 'ELCDN2230', 'name' => 'Estrategia de Negocios'],
                ['code' => 'ELCDN2231', 'name' => 'Proyectos de Inversion'],
                ['code' => 'ETLPI02', 'name' => 'Proyecto de Intervencion 2'],
                ['code' => 'ELCDN2232', 'name' => 'Formulacion de Estrategias Empresariales'],
                ['code' => 'ELCDN2233', 'name' => 'Simulador de Negocios'],
                ['code' => 'ELCDN2234', 'name' => 'Privacidad y Seguridad en Relacion a Big Data'],
            ],
        ];
    }
}
