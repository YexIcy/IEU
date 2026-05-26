# Guía de instalación y ejecución local

Esta guía describe paso a paso cómo preparar este proyecto en una máquina local (Windows, Linux o macOS), realizar las migraciones y dejarlo funcionando para otro desarrollador.

## Requisitos previos

- PHP 8.2 o superior
- Composer
- Node.js (16+) y npm o pnpm
- Git
- Opcional: MySQL / PostgreSQL si no usa SQLite

En Windows, recomendamos usar PowerShell o WSL2.

## Clonar el repositorio

```bash
git clone <url-del-repositorio>
cd Saul-MX-project
```

## Instalación de dependencias

Instalar dependencias PHP y Node:

```bash
composer install --no-interaction --prefer-dist
npm install
```

Si usas pnpm:

```bash
pnpm install
```

## Configurar variables de entorno

Copiar el archivo de ejemplo y generar la key de Laravel:

```bash
cp .env.example .env
php artisan key:generate
```

En Windows PowerShell usa `Copy-Item`:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

### Base de datos por defecto: SQLite (recomendado para desarrollo)

1. Crear el archivo SQLite:

```bash
mkdir -p database
touch database/database.sqlite
```

En PowerShell (Windows):

```powershell
New-Item -ItemType File -Path database\\database.sqlite
```

2. Ajustar `.env`:

```
DB_CONNECTION=sqlite
DB_DATABASE=${PWD}/database/database.sqlite
```

Nota: En Windows la variable `${PWD}` puede no funcionar con PHP; en ese caso ponga la ruta absoluta, por ejemplo `C:\\Users\\you\\path\\Saul-MX-project\\database\\database.sqlite`.

### Usar MySQL o PostgreSQL

Modificar las variables `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` en `.env` según corresponda.

## Migraciones y seeders

Ejecutar migraciones y seeders (crea roles y admin por defecto en ambiente `local`):

```bash
php artisan migrate --seed
```

Si prefieres migrar sin datos de prueba:

```bash
php artisan migrate
```

## Permisos (Windows/Unix)

En Unix/Linux/macOS:

```bash
chown -R $(whoami):www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
```

En Windows, asegúrate de que el usuario tenga permisos de escritura en la carpeta `storage` y `bootstrap/cache`. Si usas WSL, aplica los comandos de Unix en WSL.

## Compilar assets

Modo desarrollo (HMR):

```bash
npm run dev
```

Modo producción:

```bash
npm run build
```

En desarrollo también puedes usar el comando abreviado del repo:

```bash
composer run dev
```

## Ejecutar la aplicación

Servidor de desarrollo de Laravel:

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

Accede a la admin en `http://localhost:8000/admin`.

Credenciales por defecto (se crean en `local` cuando se ejecutan los seeders):

- Email: `admin@academic.local`
- Password: `Password123!`

## Ejecutar tests

El proyecto viene configurado para usar SQLite en memoria en `phpunit.xml`. Ejecutar:

```bash
php artisan test
# o
vendor/bin/phpunit
```

## Solución de problemas comunes

- Error de migraciones: Verifique `DB_*` en `.env` y que el archivo `database/database.sqlite` existe.
- `composer install` falla por memoria: aumente memoria de PHP temporalmente `COMPOSER_MEMORY_LIMIT=-1 composer install`.
- Permisos en `storage`: asegúrese que la aplicación pueda escribir en `storage` y `bootstrap/cache`.
- CSS/JS no se ven: ejecute `npm run build` o `npm run dev`.

## Notas adicionales

- Si el admin no se creó con `db:seed`, revise `database/seeders/AcademicSetupSeeder` para crear manualmente el usuario.
- Importaciones de Blackboard: los CSV de ejemplo están en `samples/`. Los importers realizan upsert (crean si no existen).

---

Si quieres, puedo también:

- Añadir scripts `composer` o `npm` personalizados para automatizar la preparación (`setup`),
- Crear un archivo `.env.example` más detallado o validar su existencia.
