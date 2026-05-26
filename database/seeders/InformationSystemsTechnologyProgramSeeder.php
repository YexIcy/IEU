<?php

namespace Database\Seeders;

use Database\Seeders\Support\SeedsProgramCurriculum;
use Illuminate\Database\Seeder;

class InformationSystemsTechnologyProgramSeeder extends Seeder
{
    use SeedsProgramCurriculum;

    public function run(): void
    {
        $this->seedProgramCurriculum(
            'LISTI',
            'Licenciatura en Ingenieria en Sistemas y Tecnologias de la Informacion',
            $this->subjectsByQuarter(),
        );
    }

    protected function subjectsByQuarter(): array
    {
        return [
            1 => [
                ['code' => 'ELIST2401', 'name' => 'Logica Matematica'],
                ['code' => 'ELIST2402', 'name' => 'Pre Calculo'],
                ['code' => 'ELIST2403', 'name' => 'Introduccion a la Programacion'],
                ['code' => 'ELIST2404', 'name' => 'Principios de Electronica'],
                ['code' => 'ELIST2405', 'name' => 'Sistemas de Informacion'],
                ['code' => 'ESLTG2401', 'name' => 'Tecnologia y Gestion de la Informacion'],
                ['code' => 'ETLIN2301', 'name' => 'Ingles 1'],
            ],
            2 => [
                ['code' => 'ELIST2406', 'name' => 'Calculo Diferencial'],
                ['code' => 'ELIST2407', 'name' => 'Programacion Estructurada'],
                ['code' => 'ELIST2408', 'name' => 'Arquitectura de Computadoras'],
                ['code' => 'ELIST2409', 'name' => 'Sistemas Digitales'],
                ['code' => 'ELIST2410', 'name' => 'Fundamentos de Sistemas Operativos'],
                ['code' => 'ESLLC2301', 'name' => 'Liderazgo y Comunicacion'],
                ['code' => 'ETLIN2302', 'name' => 'Ingles 2'],
            ],
            3 => [
                ['code' => 'ELIST2411', 'name' => 'Calculo Integral'],
                ['code' => 'ELIST2412', 'name' => 'Programacion Orientada a Objetos'],
                ['code' => 'ELIST2413', 'name' => 'Electronica Analogica'],
                ['code' => 'ELIST2414', 'name' => 'Modelado y Diseno de Bases de Datos'],
                ['code' => 'ELIST2415', 'name' => 'Administracion de Sistemas Operativos'],
                ['code' => 'ESLES2301', 'name' => 'Economia Sustentable'],
                ['code' => 'ETLIN2303', 'name' => 'Ingles 3'],
            ],
            4 => [
                ['code' => 'ELIST2416', 'name' => 'Algebra Lineal'],
                ['code' => 'ELIST2417', 'name' => 'Estructura de Datos'],
                ['code' => 'ELIST2418', 'name' => 'Principios de Redes y Comunicaciones'],
                ['code' => 'ELIST2419', 'name' => 'Administradores de Base de Datos'],
                ['code' => 'ELIST2420', 'name' => 'Tipos de Sistemas Operativos'],
                ['code' => 'ELIST2421', 'name' => 'Desarrollo de Interfaces para Computadora'],
                ['code' => 'ETLIN2304', 'name' => 'Ingles 4'],
            ],
            5 => [
                ['code' => 'ELIST2422', 'name' => 'Metodos Numericos'],
                ['code' => 'ELIST2423', 'name' => 'Interfaces Web'],
                ['code' => 'ELIST2424', 'name' => 'Servicios Basados en Redes de Datos'],
                ['code' => 'ELIST2425', 'name' => 'Administracion y Organizacion de Datos'],
                ['code' => 'ELIST2426', 'name' => 'Sistemas Abiertos de Software'],
                ['code' => 'ELIST2427', 'name' => 'Ingenieria de Software'],
            ],
            6 => [
                ['code' => 'ELIST2428', 'name' => 'Bases de Datos Distribuidas'],
                ['code' => 'ELIST2429', 'name' => 'Desarrollo de Aplicaciones Web'],
                ['code' => 'ELIST2430', 'name' => 'Ciberseguridad'],
                ['code' => 'ELIST2431', 'name' => 'Ingenieria de Software Orientada a Objetos'],
                ['code' => 'ELIST2432', 'name' => 'Sistemas de Informacion Empresariales'],
                ['code' => 'ESLDI2301', 'name' => 'Diversidad e Inclusion'],
            ],
            7 => [
                ['code' => 'ELIST2433', 'name' => 'Topicos Avanzados de Bases de Datos'],
                ['code' => 'ELIST2434', 'name' => 'Analisis y Diseno de Sistemas de Informacion'],
                ['code' => 'ELIST2435', 'name' => 'Graficado por Computadora en 2D'],
                ['code' => 'ELIST2436', 'name' => 'Administracion de Proyectos'],
                ['code' => 'ELIST2437', 'name' => 'Sistemas Distribuidos'],
                ['code' => 'ESLEP2301', 'name' => 'Etica y Practica Profesional'],
            ],
            8 => [
                ['code' => 'ELIST2438', 'name' => 'Programacion para Dispositivos Moviles'],
                ['code' => 'ELIST2439', 'name' => 'Inteligencia Artificial'],
                ['code' => 'LISTI-OPT1', 'name' => 'Optativa I'],
                ['code' => 'ELIST2440', 'name' => 'Computacion en la Nube'],
                ['code' => 'ELIST2441', 'name' => 'Nuevos Paradigmas de Programacion'],
                ['code' => 'ETLSI2301', 'name' => 'Seminario de Investigacion I'],
            ],
            9 => [
                ['code' => 'ELIST2442', 'name' => 'Internet de las Cosas'],
                ['code' => 'ELIST2443', 'name' => 'Sistemas de Administracion de Contenidos'],
                ['code' => 'LISTI-OPT2', 'name' => 'Optativa II'],
                ['code' => 'ELIST2444', 'name' => 'Topicos Selectos de TI'],
                ['code' => 'ELIST2445', 'name' => 'Sistemas Empresariales Web'],
                ['code' => 'ETLSI2302', 'name' => 'Seminario de Investigacion II'],
            ],
        ];
    }
}
