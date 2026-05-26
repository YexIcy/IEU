# Sistema de Gestión Académica - Documentación Completa

## Guía básica de instalación (local)

Prerrequisitos: PHP 8.2+, Composer, Node.js/npm, Git.

Pasos rápidos:

```bash
git clone <url-del-repositorio>
cd Saul-MX-project
composer install
npm install
cp .env.example .env
php artisan key:generate
# Crear SQLite (opcional para desarrollo)
mkdir -p database
touch database/database.sqlite
php artisan migrate --seed
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Acceso admin (si se ejecutó `db:seed`): `http://localhost:8000/admin` — `admin@academic.local` / `Password123!`


## 📚 Visión General

Este es un **Sistema de Gestión Académica** completo construido con **Laravel 12** y **Filament 5**, diseñado para administrar instituciones educativas de manera integral. El sistema permite gestionar estudiantes, profesores, cursos, calificaciones, asistencias y ofrece integración completa con plataformas como Blackboard Learn.

### 🎯 Propósito del Sistema

El sistema está diseñado para:
- **Administrar el ciclo completo académico**: Desde la planificación curricular hasta la evaluación final
- **Facilitar la gestión administrativa**: Automatizar procesos repetitivos y reducir errores
- **Proporcionar integración**: Con plataformas educativas existentes como Blackboard
- **Ofrecer reportes y análisis**: Para toma de decisiones basada en datos

---

## 🏗️ Arquitectura y Lógica del Sistema

### 📊 Modelo de Datos Académico

El sistema se basa en una **jerarquía académica estructurada** que refleja la realidad educativa:

```
🏫 INSTITUCIÓN
├── 👥 USUARIOS (Admin, Coordinadores, Profesores)
├── 📚 PROGRAMAS ACADÉMICOS
│   ├── 📖 ASIGNATURAS
│   └── 👨‍🎓 ESTUDIANTES
├── 👥 GRUPOS
│   └── 👨‍🎓 ESTUDIANTES (membresías)
├── 📚 SECCIONES DE CURSO
│   ├── 👨‍🏫 PROFESOR
│   ├── 📖 ASIGNATURA
│   ├── 👥 GRUPO
│   └── 👨‍🎓 ESTUDIANTES (inscripciones)
├── 📊 PERÍODOS DE CALIFICACIÓN
│   └── ⚖️ COMPONENTES DE CALIFICACIÓN
│       └── 📝 ENTRADAS DE CALIFICACIÓN
└── 📅 SESIONES DE ASISTENCIA
    └── 📝 REGISTROS DE ASISTENCIA
```

### 🔗 Relaciones Clave

#### 1. **Jerarquía Académica Básica**
```
PROGRAMA → ASIGNATURAS → SECCIONES DE CURSO → INSCRIPCIONES → ESTUDIANTES
```

#### 2. **Organización por Grupos**
```
PROGRAMA → GRUPOS → ESTUDIANTES (membresías) → SECCIONES DE CURSO
```

#### 3. **Evaluación Académica**
```
SECCIÓN DE CURSO → PERÍODOS DE CALIFICACIÓN → COMPONENTES → ENTRADAS DE CALIFICACIÓN
```

#### 4. **Control de Asistencia**
```
SECCIÓN DE CURSO → SESIONES DE ASISTENCIA → REGISTROS DE ASISTENCIA
```

### 🎯 Lógica de Negocio Principal

#### **Creación de Materias (Asignaturas)**
1. **Asignaturas** son las materias base del currículo
2. Se crean primero los **Programas Académicos**
3. Las **Asignaturas** se asocian a uno o más programas
4. Cada asignatura tiene: código, nombre, descripción, créditos

#### **Instanciación de Cursos (Secciones de Curso)**
1. Una **Sección de Curso** es una instancia específica de una asignatura
2. Combina: **Asignatura** + **Grupo** + **Profesor** + **Periodo**
3. Ejemplo: "Matemáticas 101 - Grupo A - 2024" es una sección de curso

#### **Matrícula de Estudiantes**
1. **Estudiantes** pertenecen a **Grupos** (membresías)
2. Los **Grupos** están asociados a **Programas**
3. **Inscripciones** conectan estudiantes con secciones de curso
4. Una inscripción requiere: estudiante + sección de curso + membresía de grupo

#### **Sistema de Calificaciones**
1. **Periodos de Calificación** dividen el curso (Parcial 1, Final, etc.)
2. **Componentes de Calificación** son elementos evaluables (exámenes, tareas)
3. **Entradas de Calificación** registran puntajes individuales
4. Cálculos automáticos de promedios y calificaciones finales

---

## 🚀 Instalación y Configuración

### Prerrequisitos

- **PHP 8.2+**
- **Composer**
- **Node.js y npm**
- **Base de datos**: SQLite, MySQL, PostgreSQL

### Pasos de Instalación

1. **Clonar repositorio**:
   ```bash
   git clone <url-del-repositorio>
   cd Saul-MX-project
   ```

2. **Instalar dependencias PHP**:
   ```bash
   composer install
   ```

3. **Instalar dependencias Node.js**:
   ```bash
   npm install
   ```

4. **Configurar entorno**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

5. **Configurar base de datos**:
   ```env
   DB_CONNECTION=sqlite
   DB_DATABASE=/absolute/path/to/database/database.sqlite
   ```

6. **Ejecutar migraciones**:
   ```bash
   php artisan migrate
   ```

7. **Ejecutar seeders** (datos iniciales):
   ```bash
   php artisan db:seed
   ```

8. **Compilar assets**:
   ```bash
   npm run build
   ```

9. **Iniciar servidor**:
   ```bash
   php artisan serve
   ```

### Acceso Inicial

- **URL**: `http://localhost:8000/admin`
- **Usuario**: admin@academic.local
- **Contraseña**: Password123!
- **Rol**: Administrador completo

---

## 👥 Gestión de Usuarios y Permisos

### Sistema de Roles

El sistema utiliza **Spatie Laravel Permission** para control de acceso granular:

#### Roles Predefinidos

| Rol | Descripción | Permisos Típicos |
|-----|-------------|------------------|
| **admin** | Acceso completo | Todos los permisos |
| **coordinator** | Coordinador académico | Gestión de cursos, estudiantes, reportes |
| **teacher** | Profesor | Sus cursos, calificaciones, asistencias |

### Gestión de Permisos

#### Crear y Asignar Roles

1. **Crear rol**: `Admin > Roles > Crear`
2. **Asignar permisos**: Seleccionar permisos específicos
3. **Asignar a usuario**: `Usuarios > [usuario] > Asignar rol`

#### Permisos del Sistema

- **Usuarios**: `view_users`, `create_users`, `edit_users`, `delete_users`
- **Estudiantes**: `view_students`, `manage_students`
- **Académico**: `manage_courses`, `manage_grades`, `manage_attendance`
- **Reportes**: `view_reports`, `export_data`

---

## 📚 Flujo de Trabajo Académico

### Fase 1: Configuración Inicial

#### 1. Crear Programas Académicos
```
Admin > Programas > Crear
- Código: LIC101
- Nombre: Licenciatura en Informática
- Descripción: Programa de 4 años
```

#### 2. Crear Asignaturas
```
Admin > Asignaturas > Crear
- Código: MATH101
- Nombre: Matemáticas Básicas
- Créditos: 4
- Programa: LIC101
```

#### 3. Crear Grupos
```
Admin > Grupos > Crear
- Código: 2024A
- Nombre: Grupo A 2024
- Programa: LIC101
- Año: 2024
```

#### 4. Registrar Estudiantes
```
Admin > Estudiantes > Crear
- ID Estudiante: 2024001
- Nombre: María Jiménez
- Email: maria.jimenez@university.edu
- Grupo: 2024A (membresía)
```

#### 5. Crear Profesores
```
Admin > Profesores > Crear
- Número Empleado: PROF001
- Usuario: juan.perez@university.edu
- Departamento: Matemáticas
```

### Fase 2: Configuración de Cursos

#### 1. Crear Secciones de Curso
```
Admin > Secciones de Curso > Crear
- Código: MATH101-2024A
- Asignatura: MATH101 - Matemáticas Básicas
- Grupo: 2024A - Grupo A 2024
- Profesor: Juan Pérez
- Fechas: 2024-01-15 al 2024-05-30
```

#### 2. Inscribir Estudiantes
```
Sección MATH101-2024A > Inscripciones > Crear
- Estudiante: María Jiménez (2024001)
- Membresía Grupo: 2024A
- Estado: Activo
```

#### 3. Configurar Periodos de Calificación
```
Sección MATH101-2024A > Periodos > Crear
- Nombre: Parcial 1
- Peso: 30%
- Fechas: 2024-02-01 al 2024-02-28
```

#### 4. Crear Componentes de Calificación
```
Periodo "Parcial 1" > Componentes > Crear
- Nombre: Examen Teórico
- Código: EXAM1
- Peso: 70%
- Puntaje Máximo: 100
```

### Fase 3: Operaciones Diarias

#### Registro de Asistencia
```
Profesor > Secciones > MATH101-2024A > Sesiones > Crear
- Título: Clase 1 - Introducción
- Fecha: 2024-01-15
- Tipo: Teórica

Luego > Registros de Asistencia > Marcar presente/ausente
```

#### Registro de Calificaciones
```
Profesor > Secciones > MATH101-2024A > Calificaciones > Crear
- Estudiante: María Jiménez
- Componente: Examen Teórico
- Puntaje: 85
- Enviado: Sí
```

---

## 📊 Módulos del Sistema - Guía Detallada

### 🏫 Catálogos Base

#### **Programas Académicos**
**Propósito**: Definir las carreras o programas de estudio
**Campos clave**:
- Código único (ej: LIC101)
- Nombre completo
- Descripción
- Estado activo/inactivo

**Relaciones**:
- → Asignaturas (1:N)
- → Grupos (1:N)

#### **Asignaturas**
**Propósito**: Materias del currículo académico
**Campos clave**:
- Código único (ej: MATH101)
- Nombre completo
- Descripción detallada
- Créditos (número de unidades)
- Estado activo

**Relaciones**:
- ← Programas (N:1)
- → Secciones de Curso (1:N)

#### **Grupos**
**Propósito**: Organizar estudiantes por cohortes
**Campos clave**:
- Código único (ej: 2024A)
- Nombre descriptivo
- Programa académico
- Año de ingreso
- Estado activo

**Relaciones**:
- ← Programas (N:1)
- → Membresías de Grupo (1:N)
- → Secciones de Curso (1:N)

#### **Estudiantes**
**Propósito**: Gestionar información de estudiantes
**Campos clave**:
- ID Estudiante único
- Nombre completo
- Emails (institucional, personal)
- Teléfono
- Usuario Blackboard
- Canal de notificación preferido
- Estado activo

**Relaciones**:
- → Membresías de Grupo (1:N)
- → Inscripciones (1:N)

#### **Profesores**
**Propósito**: Gestionar docentes
**Campos clave**:
- Número de empleado único
- Usuario del sistema
- Departamento
- Estado activo

**Relaciones**:
- ← Usuarios (1:1)
- → Secciones de Curso (1:N)

### 📚 Operaciones Académicas

#### **Secciones de Curso**
**Propósito**: Instancias específicas de cursos
**Lógica**: Combinación de Asignatura + Grupo + Profesor + Periodo

**Campos clave**:
- Código único (ej: MATH101-2024A)
- Asignatura
- Grupo
- Profesor
- Código Blackboard
- Fechas inicio/fin
- Estado

**Relaciones**:
- ← Asignaturas (N:1)
- ← Grupos (N:1)
- ← Profesores (N:1)
- → Inscripciones (1:N)
- → Periodos de Calificación (1:N)
- → Sesiones de Asistencia (1:N)

#### **Inscripciones**
**Propósito**: Matricular estudiantes en cursos
**Lógica**: Conectar estudiante con sección de curso

**Campos clave**:
- Estudiante
- Sección de curso
- Membresía de grupo
- Fecha de inscripción
- Fuente (manual, Blackboard, etc.)
- Estado (activo, retirado, etc.)
- Notas adicionales

**Relaciones**:
- ← Estudiantes (N:1)
- ← Secciones de Curso (N:1)
- ← Membresías de Grupo (N:1)
- → Entradas de Calificación (1:N)
- → Registros de Asistencia (1:N)

#### **Periodos de Calificación**
**Propósito**: Dividir cursos en etapas evaluables
**Lógica**: Estructura temporal de evaluación

**Campos clave**:
- Nombre (Parcial 1, Final, etc.)
- Slug único
- Secuencia (orden)
- Porcentaje de peso
- Fechas inicio/fin

**Relaciones**:
- ← Secciones de Curso (N:1)
- → Componentes de Calificación (1:N)

#### **Componentes de Calificación**
**Propósito**: Elementos evaluables específicos
**Lógica**: Tipos de evaluación con pesos

**Campos clave**:
- Nombre (Examen, Tarea, Proyecto)
- Código único
- Porcentaje de peso
- Puntaje máximo
- Calificación mínima aprobatoria

**Relaciones**:
- ← Periodos de Calificación (N:1)
- → Entradas de Calificación (1:N)

#### **Entradas de Calificación**
**Propósito**: Registrar calificaciones individuales
**Lógica**: Puntajes específicos por estudiante y componente

**Campos clave**:
- Inscripción (estudiante + curso)
- Componente de calificación
- Puntaje obtenido
- Estado de envío
- Fecha de envío
- Retroalimentación

**Relaciones**:
- ← Inscripciones (N:1)
- ← Componentes de Calificación (N:1)

#### **Sesiones de Asistencia**
**Propósito**: Definir clases o sesiones
**Lógica**: Instancias de tiempo de clase

**Campos clave**:
- Sección de curso
- Periodo de calificación
- Título descriptivo
- Fecha y hora
- Semana del curso
- Día de la semana
- Contado para asistencia

**Relaciones**:
- ← Secciones de Curso (N:1)
- ← Periodos de Calificación (N:1)
- → Registros de Asistencia (1:N)

#### **Registros de Asistencia**
**Propósito**: Marcar asistencia individual
**Lógica**: Estado de presencia por sesión

**Campos clave**:
- Sesión de asistencia
- Inscripción
- Estado (Presente, Ausente, Tarde, Justificado)
- Puntaje de asistencia
- Notas

**Relaciones**:
- ← Sesiones de Asistencia (N:1)
- ← Inscripciones (N:1)

---

## 🔄 Integración Blackboard

### Filosofía de Integración

El sistema está diseñado para **complementar** Blackboard Learn, no reemplazarlo:
- **Blackboard** como plataforma de aprendizaje principal
- **Este sistema** como herramienta administrativa avanzada
- **Sincronización bidireccional** de datos

### Importación de Datos

#### **Flujo de Importación**
1. **Exportar desde Blackboard** → CSV/XLSX
2. **Subir al sistema** → Procesamiento automático
3. **Crear/Actualizar entidades** → Base de datos
4. **Validar integridad** → Reportes de errores

#### **Importar Estudiantes**
**Archivo requerido**: CSV con encabezados
```csv
student_id,first_name,last_name,email,phone
2024001,María,Jiménez,maria.jimenez@university.edu,555-0101
```

**Proceso**:
1. Busca estudiante por `student_id`
2. Si existe → actualiza
3. Si no existe → crea nuevo
4. Valida formato de email

#### **Importar Secciones de Curso**
```csv
course_id,subject_code,subject_name,group_code,group_name,teacher_email
MATH101-A,MATH101,Matemáticas Básicas,2024A,Grupo A 2024,prof.martinez@university.edu
```

**Proceso**:
1. Busca/crea **Asignatura** por `subject_code`
2. Busca/crea **Grupo** por `group_code`
3. Busca **Profesor** por `teacher_email`
4. Crea **Sección de Curso** con código único

#### **Importar Calificaciones**
```csv
student_id,course_id,grade_item,score
2024001,MATH101-A,Examen Parcial 1,85.5
```

**Proceso**:
1. Busca **Estudiante** por `student_id`
2. Busca **Sección de Curso** por `course_id`
3. Crea **Inscripción** si no existe
4. Busca/crea **Componente de Calificación**
5. Registra **Entrada de Calificación**

### Archivos de Ejemplo

Ubicación: `samples/`
- `students_sample.csv`
- `course_sections_sample.csv`
- `grades_sample.csv`

---

## ⚡ Funcionalidades Avanzadas

### Cálculos Automáticos

#### **Calificación Final por Periodo**
```
CF_Periodo = Σ(Componente_Puntaje × Componente_Peso) / Σ(Componente_Peso)
```

#### **Calificación Final del Curso**
```
CF_Curso = Σ(Periodo_CF × Periodo_Peso) / 100
```

#### **Porcentaje de Asistencia**
```
Asistencia_% = (Sesiones_Presente / Sesiones_Totales) × 100
```

### Sistema de Notificaciones

#### Canales Disponibles
- **Email**: Correos institucionales y personales
- **Teléfono**: SMS
- **WhatsApp**: Mensajes directos
- **Plataforma**: Notificaciones internas
- **Ninguno**: Sin notificaciones

#### Eventos Automáticos
- Nueva calificación registrada
- Falta de asistencia
- Recordatorios de evaluaciones
- Cambios en el curso

---

## 🛠️ Desarrollo y Mantenimiento

### Comandos Útiles

```bash
# Desarrollo
composer run dev          # Servidor + Queue + Vite
php artisan test          # Ejecutar tests
vendor/bin/pint           # Linting código

# Base de datos
php artisan migrate       # Ejecutar migraciones
php artisan db:seed       # Datos iniciales
php artisan optimize:clear # Limpiar cachés

# Permisos
php artisan permission:show # Ver permisos
```

### Estructura del Proyecto

```
app/
├── Filament/Resources/     # Panel de administración
├── Models/                 # Modelos Eloquent
├── Imports/                # Clases de importación
└── Http/Controllers/       # Controladores web

database/
├── migrations/             # Estructura BD
├── factories/              # Datos de prueba
└── seeders/                # Datos iniciales

resources/
├── views/                  # Vistas Blade
└── css/js/                 # Assets frontend

tests/                      # Tests automatizados
├── Feature/                # Tests de funcionalidad
└── Unit/                   # Tests unitarios
```

### Variables de Entorno

```env
# Base de datos
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite

# Usuario admin por defecto
FILAMENT_ADMIN_EMAIL=admin@academic.local
FILAMENT_ADMIN_PASSWORD=Password123!
FILAMENT_ADMIN_NAME=Administrador

# Aplicación
APP_NAME="Sistema Académico"
APP_URL=http://localhost
```

---

## 📋 Guía de Uso por Roles

### 👑 Administrador

#### Tareas Diarias
1. **Gestionar usuarios** y asignar roles
2. **Crear programas** y asignaturas
3. **Configurar grupos** y estudiantes
4. **Monitorear sistema** y generar reportes

#### Tareas Periódicas
1. **Importar datos** desde Blackboard
2. **Revisar permisos** y accesos
3. **Actualizar catálogos** (programas, asignaturas)

### 👨‍🏫 Coordinador Académico

#### Tareas Diarias
1. **Crear secciones de curso** para nuevos periodos
2. **Asignar profesores** a cursos
3. **Gestionar inscripciones** masivas
4. **Revisar reportes** de rendimiento

#### Tareas Periódicas
1. **Configurar periodos** de calificación
2. **Aprobar componentes** de evaluación
3. **Generar reportes** académicos

### 👨‍🎓 Profesor

#### Tareas Diarias
1. **Registrar asistencia** en clases
2. **Ingresar calificaciones** de evaluaciones
3. **Gestionar componentes** de calificación
4. **Comunicarse** con estudiantes

#### Tareas Periódicas
1. **Crear sesiones** de asistencia
2. **Configurar evaluaciones** por periodo
3. **Revisar promedios** de clase

---

## 🔍 Solución de Problemas

### Errores Comunes

#### **Error de permisos**
```
Solución: Verificar roles asignados en Admin > Usuarios
```

#### **Datos no aparecen en Blackboard**
```
Solución: Verificar formato de exportación y mapeo de campos
```

#### **Cálculos incorrectos**
```
Solución: Revisar configuración de pesos en periodos/componentes
```

### Logs y Debugging

```bash
# Ver logs de aplicación
tail -f storage/logs/laravel.log

# Ver logs de importación
grep "import" storage/logs/laravel.log

# Limpiar cachés
php artisan optimize:clear
```

---

## 📈 Escalabilidad y Rendimiento

### Optimizaciones Implementadas

- **Índices de base de datos** en campos de búsqueda
- **Caché de consultas** frecuentes
- **Lazy loading** en relaciones Eloquent
- **Paginación** en listados grandes

### Recomendaciones para Grandes Instituciones

1. **Base de datos dedicada** (PostgreSQL/MySQL)
2. **Servidor de caché** (Redis)
3. **Queue system** para procesos pesados
4. **CDN** para assets estáticos
5. **Backup automático** diario

---

## 🤝 Contribución y Desarrollo

### Estándares de Código

- **PHP**: PSR-12
- **JavaScript**: ESLint
- **CSS**: Stylelint
- **Commits**: Conventional commits

### Proceso de Desarrollo

1. **Crear rama** feature/nombre
2. **Desarrollar** funcionalidad
3. **Escribir tests**
4. **Pull request** con descripción detallada
5. **Code review** y merge

---

## 📞 Soporte

Para soporte técnico:
- **Email**: soporte@academic.local
- **Documentación**: Este README
- **Issues**: GitHub repository

---

*Última actualización: Abril 2026*
├── Http/Controllers/       # Controladores
database/
├── migrations/             # Migraciones de BD
├── seeders/               # Seeders
resources/
├── views/                 # Vistas Blade
├── css/                   # Estilos
├── js/                    # JavaScript
routes/
├── web.php                # Rutas web
├── filament.php           # Rutas Filament
```

## Contribución

1. Fork el proyecto
2. Crea una rama para tu feature (`git checkout -b feature/AmazingFeature`)
3. Commit tus cambios (`git commit -m 'Add some AmazingFeature'`)
4. Push a la rama (`git push origin feature/AmazingFeature`)
5. Abre un Pull Request

## Licencia

Este proyecto está bajo la Licencia MIT. Ver el archivo `LICENSE` para más detalles.

## Soporte

Para soporte técnico, por favor contacta al equipo de desarrollo o abre un issue en el repositorio.

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
