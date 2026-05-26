# Manual de Usuario, Logica de Negocio y Panorama de Base de Datos

Fecha de analisis: 2026-04-22

Este documento fue construido leyendo el codigo real del proyecto Laravel 12 + Filament 5. La idea es que sirva como manual de uso y tambien como radiografia tecnica del sistema actual.

## 1. Vision general

El sistema es un panel administrativo academico montado en `/admin`. Su objetivo es:

- administrar cuentas y permisos
- registrar catalogos academicos
- importar alumnos, secciones y calificaciones desde Blackboard
- calcular calificaciones y asistencia por alumno
- dejar rastro de exportaciones a Blackboard

La aplicacion mezcla dos capas:

1. Panel administrativo visible en Filament.
2. Logica de negocio en modelos, migraciones e importadores.

## 2. Como entrar al sistema

- URL principal del panel: `/admin`
- Login del panel: `/admin/login`
- Usuario admin por defecto: `admin@academic.local`
- Password por defecto: `Password123!`

Notas importantes:

- El admin por defecto solo se crea en ambiente `local`.
- El acceso al panel se habilita para usuarios con rol `admin`, `coordinator` o `teacher`.
- En ambiente `local`, cualquier usuario autenticado puede entrar al panel aunque no tenga rol, porque `User::canAccessPanel()` lo permite.

## 3. Modulos visibles y modulos reales

### Modulos visibles en navegacion

- Periodos academicos
- Programas
- Materias
- Alumnos
- Docentes
- Secciones
- Sesiones de asistencia
- Asistencia
- Calificaciones
- Exportaciones
- Importar Blackboard
- Cuentas
- Roles
- Permisos

### Modulos existentes en base de datos pero no terminados en el panel

- Grupos
- Membresias de grupo
- Inscripciones
- Periodos de calificacion
- Componentes de calificacion

Estos modulos existen como tablas y modelos, pero sus recursos Filament estan practicamente vacios o escondidos de la navegacion. Eso afecta mucho el flujo operativo real.

## 4. Flujo operativo recomendado hoy

Con el codigo actual, el flujo mas realista es este:

1. Crear cuentas de usuarios y asignar roles.
2. Crear periodos academicos, programas, materias y docentes.
3. Importar alumnos desde Blackboard o crearlos manualmente.
4. Importar secciones desde Blackboard.
5. Importar calificaciones para una seccion.
6. Registrar sesiones de asistencia.
7. Registrar asistencia por alumno.
8. Registrar exportaciones a Blackboard si se desea dejar evidencia.

## 5. Logica de negocio por modulo

### 5.1 Cuentas

**Objetivo**

Administrar usuarios del sistema.

**Logica**

- Un `User` representa una cuenta para entrar al sistema.
- El usuario puede tener uno o varios roles.
- Un usuario tambien puede estar ligado a un `TeacherProfile`.
- Las secciones de curso apuntan al `User` del docente, no al `TeacherProfile`.

**Que hace el modulo**

- crear usuarios
- editar nombre, correo y password
- asignar roles

**Ejemplo**

Si creas a `juan.perez@escuela.local` con rol `teacher`, despues puedes asignarlo como docente de una seccion de curso.

### 5.2 Roles y permisos

**Objetivo**

Controlar que puede hacer cada tipo de usuario.

**Logica**

- Se usa Spatie Laravel Permission.
- Los seeders crean 3 roles base: `admin`, `coordinator`, `teacher`.
- El rol `admin` recibe todos los permisos CRUD disponibles.
- Los permisos estan definidos por modulo, por ejemplo `view_students`, `create_students`, `edit_students`.

**Ejemplo**

Si a un usuario le asignas solo el rol `teacher`, en una version endurecida del panel deberia limitarse a operaciones docentes. Hoy la puerta de entrada del panel depende de rol o de ambiente local.

### 5.3 Periodos academicos

**Objetivo**

Representar ciclos o periodos institucionales.

**Logica**

- Tabla `academic_periods`.
- Cada periodo tiene clave, nombre, fecha inicial, fecha final y bandera `is_active`.
- Los grupos pertenecen a un periodo academico.

**Ejemplo**

Un periodo `2026-C1` con nombre `Ciclo 1 2026` puede agrupar todos los grupos activos del primer ciclo del anio.

### 5.4 Programas

**Objetivo**

Representar carreras o programas academicos.

**Logica**

- Tabla `programs`.
- Cada programa tiene `code`, `name`, `level`, `modality` y `is_active`.
- Los grupos pertenecen a un programa.
- Ojo: en la base real las materias no tienen `program_id`; la relacion programa -> materia que menciona el README no existe de forma directa.

**Ejemplo**

Puedes registrar `ING-SW` como programa de tipo `licenciatura` y modalidad `presencial`. Luego los grupos del programa apuntan a ese registro.

### 5.5 Materias

**Objetivo**

Guardar el catalogo de asignaturas.

**Logica**

- Tabla `subjects`.
- Campos principales: clave, nombre, creditos, clave Blackboard y estado.
- Una materia puede usarse en muchas secciones.
- La materia no esta ligada directamente a un programa en el esquema actual.

**Ejemplo**

Si creas la materia `MATH101 - Matematicas Basicas`, luego varias secciones diferentes pueden reutilizarla con distintos grupos o distintos docentes.

### 5.6 Alumnos

**Objetivo**

Concentrar la identidad academica del estudiante.

**Logica**

- Tabla `students`.
- La llave de negocio es `matricula`.
- Guarda nombre completo, correos, telefono, usuario Blackboard y canal de notificacion.
- El alumno puede pertenecer a grupos por medio de `group_memberships`.
- El alumno puede estar inscrito a secciones por medio de `enrollments`.

**Ejemplo**

Desde el importador de alumnos, una fila como:

```csv
student_id,first_name,last_name,email,phone
2024001,Maria,Jimenez,maria.jimenez@university.edu,555-0101
```

se transforma en un alumno con `matricula = 2024001`, nombre completo y correo institucional.

### 5.7 Docentes

**Objetivo**

Guardar el perfil academico o administrativo del profesor.

**Logica**

- Tabla `teacher_profiles`.
- El perfil docente depende de un `user_id`.
- Guarda numero de empleado, departamento, telefono, usuario Blackboard y estado.
- Las secciones de curso apuntan al `User`, pero el perfil docente enriquece esa cuenta.

**Ejemplo**

Puedes tener una cuenta `ana.gomez@escuela.local` y ligarla a un perfil docente con numero `EMP-102`, departamento `Matematicas`.

### 5.8 Secciones de curso

**Objetivo**

Representar la oferta concreta de una materia para un grupo y un docente.

**Logica**

- Tabla `course_sections`.
- Une grupo, materia y docente.
- Tambien almacena clave interna, clave Blackboard, nombre Blackboard, fechas y estado.
- Una seccion tiene muchas inscripciones, periodos de calificacion, sesiones de asistencia y exportaciones.
- El nombre mostrado se arma como `grupo - materia`.

**Ejemplo**

Una seccion puede quedar como:

- grupo: `2024A`
- materia: `Matematicas Basicas`
- docente: `Juan Perez`

y el sistema la mostrara como `2024A - Matematicas Basicas`.

### 5.9 Importacion de alumnos

**Objetivo**

Cargar o actualizar alumnos en lote.

**Logica**

- El recurso de alumnos permite subir CSV o XLSX.
- `StudentsImport` busca columnas equivalentes en espanol o ingles.
- La importacion hace `updateOrCreate` por `matricula`.
- Si el usuario Blackboard parece correo, tambien se usa como correo institucional.

**Ejemplo**

Si un alumno ya existe con matricula `2024001`, la importacion no duplica: actualiza sus datos.

### 5.10 Importacion de secciones

**Objetivo**

Crear o actualizar secciones de curso a partir de un archivo.

**Logica**

- `CourseSectionsImport` crea o reutiliza:
  - un periodo academico fijo del anio actual con codigo `YYYY-C1`
  - un programa fijo con codigo `DEFAULT`
  - la materia indicada en el archivo
  - el grupo indicado en el archivo
- Luego crea o actualiza la seccion.
- Si encuentra un usuario con el correo del docente, lo asigna como `teacher_id`.

**Ejemplo**

Fila de ejemplo:

```csv
course_id,subject_code,subject_name,group_code,group_name,teacher_email
MATH101-A,MATH101,Matematicas Basicas,2024A,Grupo A 2024,prof.martinez@university.edu
```

Resultado esperado:

- materia `MATH101`
- grupo `2024A`
- seccion `MATH101-A`
- docente ligado si el correo ya existe como usuario

### 5.11 Inscripciones

**Objetivo**

Conectar alumnos con secciones de curso.

**Logica**

- Tabla `enrollments`.
- Une `student_id` con `course_section_id`.
- Puede enlazarse opcionalmente con `group_membership_id`.
- Guarda fecha de inscripcion, origen, estado y notas.
- Las calificaciones y asistencias cuelgan de la inscripcion.

**Ejemplo**

Si el alumno `2024001` entra a la seccion `MATH101-A`, el sistema crea una inscripcion activa. Desde ahi sus calificaciones y asistencias ya quedan separadas por curso.

### 5.12 Periodos de calificacion

**Objetivo**

Dividir una seccion en bloques evaluables.

**Logica**

- Tabla `grading_periods`.
- Cada periodo pertenece a una seccion.
- Tiene nombre, `slug`, secuencia, porcentaje de peso, fechas y estado.
- Los componentes de calificacion cuelgan de un periodo.

**Ejemplo**

Para una seccion puedes tener:

- `Parcial 1` con peso 40
- `Parcial 2` con peso 60

La calificacion final combina ambos pesos.

### 5.13 Componentes de calificacion

**Objetivo**

Definir cada actividad evaluable.

**Logica**

- Tabla `grading_components`.
- Cada componente pertenece a un periodo.
- Guarda nombre, codigo, peso, puntaje maximo, calificacion aprobatoria y orden.

**Ejemplo**

Dentro de `Parcial 1` puedes tener:

- `Examen 1` con peso 70 y maximo 100
- `Tarea 1` con peso 30 y maximo 100

### 5.14 Calificaciones

**Objetivo**

Registrar el puntaje de un alumno en un componente.

**Logica**

- Tabla `grade_entries`.
- Cada registro une `enrollment_id` con `grading_component_id`.
- Guarda `score`, si fue enviado, fecha de envio y retroalimentacion.
- `Enrollment::calculatePeriodScore()` convierte cada puntaje en porcentaje ponderado.
- `Enrollment::calculateFinalGrade()` suma los periodos segun su peso.

**Ejemplo**

Si `Examen 1` pesa 70, el maximo es 100 y el alumno obtiene 80:

- aporte del componente = `(80 / 100) * 70 = 56`

Si `Tarea 1` pesa 30, maximo 100 y el alumno obtiene 90:

- aporte del componente = `(90 / 100) * 30 = 27`

Calificacion del periodo:

- `56 + 27 = 83`

### 5.15 Importacion de calificaciones

**Objetivo**

Cargar calificaciones por seccion desde Blackboard.

**Logica**

- `GradesImport` recibe una `course_section_id`.
- Crea un periodo sintetico llamado `Importado Blackboard`.
- Busca al alumno por matricula o por usuario Blackboard.
- Si no existe la inscripcion, la crea.
- Luego crea componentes y calificaciones.

**Ejemplo**

Archivo de ejemplo:

```csv
student_id,course_id,grade_item,score
2024001,MATH101-A,Examen Parcial 1,85.5
```

Con el codigo actual hay un problema importante:

- el importador no usa el valor de `grade_item` como nombre del componente
- mas bien trata cada columna que no reconoce como si fuera un componente

Eso significa que el archivo `grades_sample.csv` no coincide con la logica real del importador.

### 5.16 Sesiones de asistencia

**Objetivo**

Registrar cada clase o sesion evaluable.

**Logica**

- Tabla `attendance_sessions`.
- Cada sesion pertenece a una seccion y opcionalmente a un periodo de calificacion.
- Guarda fecha, titulo, semana, dia y si cuenta o no para asistencia.

**Ejemplo**

Puedes crear una sesion:

- seccion: `2024A - Matematicas Basicas`
- fecha: `2026-04-22`
- titulo: `Clase 5 - Ecuaciones lineales`
- `is_counted = true`

### 5.17 Registros de asistencia

**Objetivo**

Guardar la asistencia individual por alumno.

**Logica**

- Tabla `attendance_records`.
- Une una sesion con una inscripcion.
- Estados permitidos: `present`, `absent`, `late`, `justified`.
- `Enrollment::calculateAttendancePercentage()` cuenta como asistencia valida:
  - `present`
  - `late`
  - `justified`

**Ejemplo**

Si un alumno tiene 10 sesiones contadas y aparece:

- 7 `present`
- 1 `late`
- 1 `justified`
- 1 `absent`

el porcentaje de asistencia sera:

- `(9 / 10) * 100 = 90`

### 5.18 Exportaciones Blackboard

**Objetivo**

Guardar evidencia de archivos exportados hacia Blackboard.

**Logica**

- Tabla `blackboard_exports`.
- Guarda seccion, periodo, usuario que genero, tipo, nombre de archivo, cantidad de filas, estado y filtros.
- El sistema actual registra el recurso, pero no trae una logica de generacion automatica en el codigo revisado.

**Ejemplo**

Puedes registrar una exportacion de calificaciones:

- seccion: `2024A - Matematicas Basicas`
- tipo: `grades`
- archivo: `blackboard_grades_2026_c1.csv`
- filas exportadas: `35`

## 6. Panorama real de la base de datos

## 6.1 Tablas principales del dominio

### Catalogos

- `academic_periods`
- `programs`
- `subjects`

### Personas y organizacion

- `students`
- `teacher_profiles`
- `groups`
- `group_memberships`

### Operacion academica

- `course_sections`
- `enrollments`
- `grading_periods`
- `grading_components`
- `grade_entries`
- `attendance_sessions`
- `attendance_records`
- `blackboard_exports`

### Seguridad y framework

- `users`
- tablas de Spatie Permission
- `jobs`
- `cache`

## 6.2 Relaciones clave

Mapa simplificado:

```text
users -> teacher_profiles

academic_periods -> groups
programs -> groups
groups -> group_memberships -> students

subjects -> course_sections
groups -> course_sections
users -> course_sections (teacher_id)

students -> enrollments -> course_sections
group_memberships -> enrollments (opcional)

course_sections -> grading_periods -> grading_components -> grade_entries
enrollments -> grade_entries

course_sections -> attendance_sessions -> attendance_records
enrollments -> attendance_records

course_sections -> blackboard_exports
grading_periods -> blackboard_exports
users -> blackboard_exports (generated_by)
```

## 6.3 Reglas importantes del esquema

- `students.matricula` es unica.
- `teacher_profiles.user_id` es unico.
- `groups` es unico por combinacion `academic_period_id + code`.
- `course_sections` es unico por combinacion `group_id + subject_id`.
- `enrollments` es unico por combinacion `course_section_id + student_id`.
- `grading_periods` es unico por combinacion `course_section_id + slug`.
- `grading_components` es unico por combinacion `grading_period_id + code`.
- `grade_entries` es unico por combinacion `enrollment_id + grading_component_id`.
- `attendance_records` es unico por combinacion `attendance_session_id + enrollment_id`.

## 6.4 Diferencias entre la documentacion antigua y la DB real

Estas diferencias son importantes para no tomar decisiones sobre una idea incorrecta del sistema:

- No existe relacion directa `program -> subjects`.
- La seccion de curso apunta a `users.teacher_id`, no a `teacher_profiles`.
- La calificacion no cuelga directo de la seccion, sino de la inscripcion.
- La asistencia tampoco cuelga directo del alumno, sino de la inscripcion.

## 7. Errores y riesgos encontrados

### Error 1. El importador `BlackboardImport` esta roto contra el esquema actual

Archivo: `app/Imports/BlackboardImport.php`

Problemas detectados:

- crea `Group::firstOrCreate()` sin `program_id`, pero `groups.program_id` es obligatorio
- intenta crear `GradingComponent` con columnas que no existen:
  - `course_section_id`
  - `weight`
  - `max_score`
  - `min_score`
- el esquema real de `grading_components` usa:
  - `grading_period_id`
  - `weight_percentage`
  - `max_points`
  - `passing_score`

Impacto:

- si alguien intenta usar este importador, la importacion puede fallar o quedar inconsistente
- ademas el archivo parece no estar siendo usado en ninguna otra parte del proyecto

### Error 2. Hay modulos nucleares creados pero sin interfaz funcional

Archivos:

- `app/Filament/Resources/Groups/GroupResource.php`
- `app/Filament/Resources/GroupMemberships/GroupMembershipResource.php`
- `app/Filament/Resources/Enrollments/EnrollmentResource.php`
- `app/Filament/Resources/GradingPeriods/GradingPeriodResource.php`
- `app/Filament/Resources/GradingComponents/GradingComponentResource.php`

Problema:

- tienen formularios vacios
- tienen tablas vacias
- varios estan ocultos de la navegacion

Impacto:

- el esquema de datos existe, pero el usuario no puede operar esas piezas desde el panel
- eso bloquea la administracion manual de grupos, inscripciones, periodos y componentes
- tambien impide corregir facilmente pesos de evaluacion desde UI

### Error 3. La importacion de calificaciones no coincide con el archivo de ejemplo

Archivos:

- `app/Imports/GradesImport.php`
- `samples/grades_sample.csv`

Problema:

- el archivo de ejemplo usa formato de filas:
  - `student_id,course_id,grade_item,score`
- el importador real interpreta componentes por columnas, no por fila
- por tanto `grade_item` no se procesa como actividad individual

Impacto:

- el ejemplo actual induce a error
- el usuario puede pensar que importara actividades por fila, pero el codigo no hace eso

### Error 4. La importacion de calificaciones crea componentes con peso cero

Archivos:

- `app/Imports/GradesImport.php`
- `app/Models/Enrollment.php`

Problema:

- `GradesImport` crea `GradingComponent` con `weight_percentage = 0`
- `calculatePeriodScore()` y `calculateFinalGrade()` dependen de esos pesos

Impacto:

- puedes tener calificaciones guardadas, pero el calculo ponderado final puede dar `0`
- en terminos de negocio, la calificacion importada sirve como dato bruto, no como evaluacion final confiable

### Error 5. La importacion de secciones pierde contexto academico real

Archivo: `app/Imports/CourseSectionsImport.php`

Problema:

- siempre usa el periodo actual `YYYY-C1`
- siempre usa el programa `DEFAULT`
- actualiza secciones por `code` y no por estructura academica completa

Impacto:

- el importador simplifica demasiado el dominio
- se puede perder trazabilidad real de programa y periodo
- el mismo `course_id` podria sobreescribir una seccion previa si el negocio lo reutiliza

### Error 6. Las pruebas no corren en este entorno por falta del driver SQLite

Evidencia:

- `phpunit.xml` fuerza `DB_CONNECTION=sqlite` y `DB_DATABASE=:memory:`
- al ejecutar `php artisan test` fallaron 23 pruebas con `could not find driver`

Impacto:

- hoy no hay forma confiable de validar cambios en ambiente local sin instalar `pdo_sqlite`

### Error 7. El README tiene problemas de codificacion y mezcla documentacion vieja con nueva

Archivo: `README.md`

Problema:

- aparecen textos con caracteres corruptos
- describe relaciones que no coinciden con la base de datos real
- mezcla explicaciones validas con otras heredadas

Impacto:

- dificulta onboarding
- puede llevar a modelar procesos con supuestos incorrectos

## 8. Estado general del proyecto

### Lo que ya esta bien encaminado

- base de datos del dominio academico ya modelada
- panel Filament operativo para cuentas, catalogos principales, secciones, asistencia y calificaciones
- imports separados para alumnos, secciones y calificaciones
- metodos utiles para calcular calificacion final y asistencia
- control de roles y permisos integrado

### Lo que aun falta madurar

- interfaz de grupos, membresias, inscripciones, periodos y componentes
- alinear importadores con archivos reales de Blackboard
- corregir pesos y estructura de calificaciones importadas
- agregar pruebas del dominio academico
- limpiar documentacion y problemas de codificacion

## 9. Recomendacion practica

Si el objetivo es usar este sistema en serio, el siguiente orden de trabajo seria el mas valioso:

1. Reparar `GradesImport` y definir un formato oficial de archivo.
2. Terminar recursos Filament de grupos, inscripciones, periodos y componentes.
3. Eliminar o rehacer `BlackboardImport` para que coincida con el esquema real.
4. Corregir README y dejar una sola fuente de verdad funcional.
5. Instalar `pdo_sqlite` y agregar pruebas del flujo academico.

## 10. Ubicacion del documento

Este analisis se guardo en:

- `docs/manual_usuario_y_panorama_db.md`
