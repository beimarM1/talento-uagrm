# Tecnoweb API (Laravel)

API REST del sistema de evaluación de talento (postulaciones, batería psicotécnica, informes, panel admin/empresa). Stack: **Laravel 13**, **PHP 8.3+**, **PostgreSQL**, **Sanctum**.

La guía paso a paso para clonar todo el monorepo está en **[../README.md](../README.md)**. Aquí el detalle del backend y de los **seeders**.

## Puesta en marcha rápida

```bash
composer install
copy .env.example .env    # o cp en Unix
php artisan key:generate
# Configurar DB_* en .env (PostgreSQL, base tecno_db)
php artisan migrate --force
php artisan storage:link
php artisan db:seed --force
php artisan serve
```

## Variables de entorno importantes

| Variable | Uso |
|----------|-----|
| `DB_*` | PostgreSQL (esquema `talento` vía migraciones) |
| `APP_URL` | URL pública de la API (local: `http://localhost:8000`) |
| `FRONTEND_URL` | Origen del SPA para CORS/sanctum (local: `http://localhost:5173`) |
| `APP_ENV` | En `production` no corre `DemoSeeder` dentro de `DatabaseSeeder` |

Plantilla producción: `.env.production.example`.

## `DatabaseSeeder` (obligatorio en laptop nueva)

Comando:

```bash
php artisan db:seed --force
```

Orden interno (resumen):

1. **CatalogoSeeder** — etapas, roles, dimensiones 16PF + 3 habilidades blandas (TMMS), libros (`LibrosPrueba`), parámetros.
2. **PermisoSeeder** — permisos del panel.
3. **Bancos de preguntas** — ver tabla siguiente.
4. **AlinearBancoEvaluacionSeeder** — vincula facultades con libros de aptitud específica y cupos de evaluación psicológica en convocatorias.
5. **DemoSeeder** (solo si `APP_ENV` ≠ `production`) — `admin@talento.test`, UAGRM facultades/carreras, convocatorias abiertas.

### Bancos incluidos en `DatabaseSeeder`

| Seeder | Contenido |
|--------|-----------|
| `BancoPreguntasSeeder` | 16PF Forma A (187 ítems) |
| `BancoPreguntasInteligenciaSeeder` | ¿Es usted muy hábil?, etc. |
| `BancoPreguntasLecturaSeeder` / `LecturaTest1` | Lectura comprensiva |
| `BancoPreguntasPurdueSeeder` / `FormaB` | Purdue no verbal A/B |
| `BancoPreguntasTmms24OficialSeeder` | **TMMS-24** libro `TMMS_24` |
| `BancoPreguntasHabilidadesBlandasSeeder` | Forma B `TEST_HABILIDADES_BLANDAS` |
| `BancoPreguntasEmocionalSeeder` | Retira código legacy `TEST_INTELIGENCIA_EMOCIONAL` |
| `BancoPreguntas16PfFormaBSeeder` | 16PF Forma B paralela |
| `BancoPreguntasDominosSeeder` / `RavenSeeder` | Inteligencia alternativa |
| `BancoPreguntasCodificacionLetrasSimbolosSeeder` | Codificación |
| `BancoPreguntasContarCrucesCerosSeeder` | Contar cruces y ceros |
| `BancoPreguntasSeguimientosLaberintosSeeder` | Laberintos (50 ítems) |
| `BancoPreguntasReconocimientoHerramientas*` / `Analogias*` | Aptitud mecánica |
| `BancoPreguntasEspecificasSeeder` | Otros libros específicos |

Los seeders con **imágenes** leen archivos desde `../TIPOS-DE-TEST/...` (hermano de `tecnoweb-api`). Mantén esa carpeta en el clone.

### Seeders que se lanzan aparte

```bash
php artisan db:seed --class=Database\Seeders\CandidatosCompletosSeeder --force
php artisan db:seed --class=Database\Seeders\EstudiantesPruebaSeeder --force
php artisan db:seed --class=Database\Seeders\EmbudoEvaluacionPanelSeeder --force
php artisan db:seed --class=Database\Seeders\EgresadoSistemasBateriaCompletaSeeder --force
```

Reponer un banco sin tocar el resto (desarrollo):

```bash
php artisan db:seed --class=Database\Seeders\CatalogoSeeder --force
php artisan db:seed --class=Database\Seeders\BancoPreguntasTmms24OficialSeeder --force
php artisan db:seed --class=Database\Seeders\BancoPreguntasHabilidadesBlandasSeeder --force
```

Forzar recarga destructiva TMMS (solo local):

```bash
php artisan db:seed --class=Database\Seeders\BancoPreguntasTmms24Seeder --force
php artisan db:seed --class=Database\Seeders\ReponerHabilidadesBlandasFormaBSeeder --force
```

## Comandos Artisan útiles

```bash
php artisan test                          # PHPUnit
php artisan migrate:fresh --seed --force  # BD vacía + seed completo
php artisan talent:probar-habilidades-blandas {postulacion_id}  # simular TMMS (ver routes/console.php)
```

Más comandos de diagnóstico en `routes/console.php`.

## Cuentas creadas por DemoSeeder

| Correo | Contraseña | Rol |
|--------|------------|-----|
| `admin@talento.test` | `admin12345` | Admin |
| (vía `UsuariosPanelSeeder`) `ayudante@talento.test` | `ayudante12345` | Ayudante |

## Estructura relevante

```
app/Actions/Evaluacion/   # Calificación, intentos, informes
app/Catalogos/            # LibrosPrueba, ItemsTmms24, dimensiones
database/migrations/      # Esquema talent.*
database/seeders/         # Catálogo y bancos
specs/basededatos.md      # Documentación del modelo
routes/api.php            # API v1
```

## Licencia

Proyecto académico / grupal. El esqueleto Laravel conserva licencia MIT del framework.