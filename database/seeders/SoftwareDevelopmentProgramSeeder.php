<?php

namespace Database\Seeders;

use Database\Seeders\Support\SeedsProgramCurriculum;
use Illuminate\Database\Seeder;

class SoftwareDevelopmentProgramSeeder extends Seeder
{
    use SeedsProgramCurriculum;

    public function run(): void
    {
        $this->seedProgramCurriculum(
            'LIC306',
            'Licenciatura en Desarrollo de Software',
            $this->subjectsByQuarter(),
            'licenciatura',
            null,
        );
    }

    protected function subjectsByQuarter(): array
    {
        return [
            1 => [
                ['code' => 'ELDSO2501', 'name' => 'Sistemas Electricos y Electronicos'],
                ['code' => 'ELDSO2502', 'name' => 'Matematicas Basicas para la Computacion'],
                ['code' => 'ELIST2402', 'name' => 'Precalculo'],
                ['code' => 'ELDSO2503', 'name' => 'Algoritmos'],
                ['code' => 'ESLTG2401', 'name' => 'Tecnologia y Gestion de la Informacion'],
                ['code' => 'ETLIN2301', 'name' => 'Ingles 1'],
            ],
            2 => [
                ['code' => 'ELDSO2230', 'name' => 'Sistemas Embebidos'],
                ['code' => 'ELIST2212', 'name' => 'Calculo Diferencial e Integral'],
                ['code' => 'ELIST1903', 'name' => 'Introduccion a la Programacion'],
                ['code' => 'ELIST2410', 'name' => 'Fundamentos de Sistemas Operativos'],
                ['code' => 'ESLLC2301', 'name' => 'Liderazgo y Comunicacion'],
                ['code' => 'ETLIN2302', 'name' => 'Ingles 2'],
            ],
            3 => [
                ['code' => 'ELDSO2504', 'name' => 'Estadistica Descriptiva'],
                ['code' => 'ELIST2412', 'name' => 'Programacion Orientada a Objetos'],
                ['code' => 'ELDSO2505', 'name' => 'Plataformas Distribuidas para IoT'],
                ['code' => 'ELIST2414', 'name' => 'Modelado y Diseno de Bases de Datos'],
                ['code' => 'ESLES2301', 'name' => 'Economia Sustentable'],
                ['code' => 'ETLIN2303', 'name' => 'Ingles 3'],
            ],
            4 => [
                ['code' => 'ELIST2442', 'name' => 'Internet de las Cosas'],
                ['code' => 'ELIST2416', 'name' => 'Algebra Lineal'],
                ['code' => 'ELIST2417', 'name' => 'Estructura de Datos'],
                ['code' => 'ELIST2426', 'name' => 'Sistemas Abiertos de Software'],
                ['code' => 'ELIST2419', 'name' => 'Administracion de Bases de Datos'],
                ['code' => 'ETLIN2304', 'name' => 'Ingles 4'],
            ],
            5 => [
                ['code' => 'ELDSO2506', 'name' => 'Infraestructura Computacional para Ciencia de Datos e IA'],
                ['code' => 'ELIST2421', 'name' => 'Desarrollo de Interfaces para Computadora'],
                ['code' => 'ELIST2422', 'name' => 'Metodos Numericos'],
                ['code' => 'ELDSO2507', 'name' => 'Ingenieria y Programacion de Sistemas Inteligentes'],
                ['code' => 'ELIST2418', 'name' => 'Principios de Redes y Comunicaciones'],
                ['code' => 'ELDSO2508', 'name' => 'Adquisicion y Procesamiento de Datos'],
            ],
            6 => [
                ['code' => 'ELDSO2509', 'name' => 'Introduccion a la Gobernanza de la Seguridad Informatica'],
                ['code' => 'ELDSO2510', 'name' => 'Estadistica Inferencial'],
                ['code' => 'ELDSO2511', 'name' => 'Frameworks de Desarrollo'],
                ['code' => 'ELDSO2512', 'name' => 'Administracion de Redes'],
                ['code' => 'ELDSO2513', 'name' => 'Bases de Datos Avanzadas y Mineria de Datos'],
                ['code' => 'ESLDI2301', 'name' => 'Diversidad e Inclusion'],
            ],
            7 => [
                ['code' => 'ELDCG2226', 'name' => 'Modelado y Animacion 3D'],
                ['code' => 'ELDSO2514', 'name' => 'Teoria de la Informacion y Entropia'],
                ['code' => 'ELDSO2515', 'name' => 'Introduccion a la Programacion de Dispositivos Moviles'],
                ['code' => 'ELIST2424', 'name' => 'Servicios Basados en Redes de Datos'],
                ['code' => 'ELDSO2516', 'name' => 'Visualizacion y Desarrollo de Dashboards Inteligentes'],
                ['code' => 'ESLEP2301', 'name' => 'Etica y Practica Profesional'],
            ],
            8 => [
                ['code' => 'ELDSO2517', 'name' => 'Programacion Avanzada de Dispositivos Moviles'],
                ['code' => 'ELIST2430', 'name' => 'Ciberseguridad'],
                ['code' => 'ELDSO2518', 'name' => 'Administracion de Servidores'],
                ['code' => 'ELIST2439', 'name' => 'Inteligencia Artificial'],
                ['code' => 'LIC306-OPT1', 'name' => 'Optativa 1'],
                ['code' => 'ETLPI01', 'name' => 'Proyecto de Investigacion 1'],
            ],
            9 => [
                ['code' => 'ELDSO2519', 'name' => 'Sistemas de Automatizacion'],
                ['code' => 'ELIST2440', 'name' => 'Computacion en la Nube'],
                ['code' => 'ELIST2441', 'name' => 'Nuevos Paradigmas de la Programacion'],
                ['code' => 'ELDSO25120', 'name' => 'Programacion Inteligente'],
                ['code' => 'LIC306-OPT2', 'name' => 'Optativa 2'],
                ['code' => 'ETLPI02', 'name' => 'Proyecto de Intervencion 2'],
            ],
        ];
    }
}
