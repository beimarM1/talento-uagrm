# Tecnoweb — Plataforma de evaluación de talento (UAGRM)

Repositorio: **https://github.com/beimarM1/talento-uagrm**

Monorepo: API Laravel (**tecnoweb-api**) + frontend React (**tecnoweb-app**) + láminas y escaneos (**TIPOS-DE-TEST**). No se versionan `vendor/` ni `node_modules/`; instálalos con Composer y npm.

```bash
git clone https://github.com/beimarM1/talento-uagrm.git
cd talento-uagrm
```

Sigue esta guía para tener el software en tu laptop con catálogos, bancos de preguntas y datos de demostración.

## Requisitos

| Herramienta | Versión recomendada |
|-------------|---------------------|
| PHP | 8.3+ (extensiones: `pdo_pgsql`, `mbstring`, `openssl`, `fileinfo`, `gd` o equivalente para imágenes) |
| Composer | 2.x |
| Node.js | 20 LTS o superior |
| PostgreSQL | 15+ |
| Git | Cualquier versión reciente |

En Windows puedes usar [Laragon](https://laragon.org/), WSL2 o instalaciones nativas; los comandos de abajo usan sintaxis compatible con PowerShell y bash.

## Estructura del repositorio

Clona **todo** el monorepo (no solo una subcarpeta). Varios seeders copian imágenes desde rutas relativas al hermano `TIPOS-DE-TEST`:

```
PROYECTO-WEB-GRUPAL/
├── README.md                 ← esta guía
├── tecnoweb-api/             ← Laravel 13, API REST
├── tecnoweb-app/             ← React + Vite
└── TIPOS-DE-TEST/            ← láminas de tests (aptitudes específicas, personalidad, etc.)
```

Si falta `TIPOS-DE-TEST`, el `db:seed` principal igual carga textos (16PF, TMMS-24, etc.), pero **fallarán o quedarán incompletos** los bancos que dependen de escaneos (codificación, laberintos, analogías, dominós, etc.).

## 1. Base de datos PostgreSQL

Crea la base y un usuario con permisos (ajusta nombre y contraseña a tu entorno):

```sql
CREATE DATABASE tecno_db WITH ENCODING 'UTF8';
```

En `tecnoweb-api/.env` (copiado desde `.env.example`) deja algo como:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=tecno_db
DB_USERNAME=postgres
DB_PASSWORD=tu_contraseña
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:5173
```

## 2. Backend (API)

```bash
cd tecnoweb-api
composer install
copy .env.example .env          # Windows CMD
# cp .env.example .env          # Linux / macOS / Git Bash
php artisan key:generate
php artisan migrate --force
php artisan storage:link
php artisan db:seed --force
```

Qué hace `php artisan db:seed --force` (ver `database/seeders/DatabaseSeeder.php`):

- Catálogo (etapas, roles, dimensiones, libros de prueba).
- Bancos de preguntas: 16PF A/B, inteligencia, Purdue, **TMMS-24** (dos libros: `TMMS_24` y forma B), aptitudes específicas, Raven, dominós, etc.
- Alineación facultad ↔ libros y cupos de la batería psicológica.
- En entorno **local** (`APP_ENV` distinto de `production`): **DemoSeeder** (admin, facultades/carreras UAGRM de ejemplo, convocatorias de prueba).

El proceso puede tardar **varios minutos** la primera vez (muchas preguntas e imágenes).

Levantar la API:

```bash
php artisan serve
# http://localhost:8000
```

Comprobación rápida: `GET http://localhost:8000/api/v1/publico/facultades` debe responder JSON.

## 3. Frontend

```bash
cd ../tecnoweb-app
npm install
copy .env.example .env
npm run dev
# http://localhost:5173
```

`.env` del frontend:

```env
VITE_API_URL=http://localhost:8000
```

## 4. Cuentas de prueba (tras `db:seed` en local)

| Rol | Correo | Contraseña |
|-----|--------|------------|
| Administrador | `admin@talento.test` | `admin12345` |
| Ayudante panel | `ayudante@talento.test` | `ayudante12345` |
| Egresado (varios en seeders opcionales) | `*@talento.test` | `password123` |

Convocatorias de demostración: **DemoSeeder** crea procesos para carreras FICCT (p. ej. Ingeniería de Sistemas) del año en curso.

## 5. Seeders opcionales (después del `db:seed` principal)

Todos se ejecutan desde `tecnoweb-api` con:

```bash
php artisan db:seed --class=Database\Seeders\NOMBRE_DEL_SEEDER --force
```

| Seeder | Para qué sirve |
|--------|----------------|
| `EgresadoSistemasBateriaCompletaSeeder` | Egresado de **Ingeniería de Sistemas** con los 4 tests psicológicos **respondidos al 100 %** (puntaje bajo a propósito). `sistemas.bateria.completa@talento.test` / `password123` |
| `CandidatosCompletosSeeder` | Varios egresados con embudo completo (psico, CV, entrevista). `completo.*@talento.test` / `password123` |
| `EstudiantesPruebaSeeder` | Egresados en fases 5–8 del flujo (`fase5.blandas@`, `fase8.adjudicada@`, etc.) |
| `EmbudoEvaluacionPanelSeeder` | Casos para panel evaluador y flujo empresa |
| `CandidatosEmpresaCompletosSeeder` | Postulaciones flujo empresa |

### Repoblar solo un banco (desarrollo)

| Seeder | Efecto |
|--------|--------|
| `BancoPreguntasTmms24OficialSeeder` | Carga segura libro **TMMS_24** |
| `BancoPreguntasHabilidadesBlandasSeeder` | Carga segura **forma B** (`TEST_HABILIDADES_BLANDAS`) |
| `BancoPreguntasTmms24Seeder` | **Reemplazo forzado** TMMS_24 (solo no producción; borra respuestas ligadas) |
| `ReponerHabilidadesBlandasFormaBSeeder` | **Reemplazo forzado** forma B |

## 6. Reinicio limpio de la base (solo desarrollo)

```bash
cd tecnoweb-api
php artisan migrate:fresh --seed --force
```

Borra todos los datos y vuelve a ejecutar migraciones + `DatabaseSeeder`.

## 7. Tests automatizados (API)

```bash
cd tecnoweb-api
php artisan test
```

## 8. Despliegue

Instrucciones de CI/CD y variables de producción están en `tecnoweb-app/README.md` (frontend) y en `tecnoweb-api/.env.production.example` (backend). En producción **no** se ejecuta `DemoSeeder`; usa `php artisan migrate --force` y `php artisan db:seed --force` para catálogo y bancos.

## Documentación adicional

- `tecnoweb-api/README.md` — detalle de seeders, comandos Artisan útiles, esquema `talento`.
- `tecnoweb-app/README.md` — variables Vite, build y despliegue del frontend.
- `tecnoweb-api/specs/basededatos.md` — diseño de base de datos (referencia).

## Problemas frecuentes

**`SQLSTATE[08006] Connection refused`** — PostgreSQL no está corriendo o `DB_*` en `.env` es incorrecto.

**Seeders de aptitudes específicas sin imágenes** — Confirma que existe `TIPOS-DE-TEST` al mismo nivel que `tecnoweb-api` y vuelve a lanzar el seeder del banco afectado.

**CORS o sesión al iniciar sesión** — `FRONTEND_URL` en la API debe ser `http://localhost:5173` y `VITE_API_URL` en el frontend `http://localhost:8000` (sin `/api/v1`).

**Postulación sin tests asignados** — Ejecuta `php artisan db:seed --class=Database\Seeders\AlinearBancoEvaluacionSeeder --force` y, si aplica, el seeder de candidato de nuevo.