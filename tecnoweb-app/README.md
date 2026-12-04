# Tecnoweb App (React + Vite)

Interfaz web: egresados (postulación y tests), empresa, panel administrativo y evaluadores.

**Guía completa de clonación, PostgreSQL y seeders:** [../README.md](../README.md).

## Desarrollo local

Requisitos: Node.js 20+, API Laravel corriendo con `db:seed` ya ejecutado.

```bash
npm install
copy .env.example .env
npm run dev
```

Abre `http://localhost:5173`.

### Variables (`.env`)

| Variable | Local típico | Notas |
|----------|--------------|--------|
| `VITE_API_URL` | `http://localhost:8000` | **Sin** `/api` ni `/api/v1`; el cliente añade `/api/v1` |

Si cambias el puerto de `php artisan serve`, actualiza `VITE_API_URL` y reinicia `npm run dev`.

### Iniciar sesión de prueba

Tras el seed del backend (ver README raíz):

- Admin: `admin@talento.test` / `admin12345`
- Egresado ejemplo (seeder opcional): `sistemas.bateria.completa@talento.test` / `password123`

## Build de producción

```bash
npm run build
npm run preview   # opcional, probar dist local
```

Salida en `dist/`.

## CI/CD y despliegue (servidor UAGRM / tecnoweb)

El workflow instala con `npm ci` y compila en cada push a `main` y pull request hacia `main`.

La publicación se inicia manualmente desde Actions > Frontend CI/CD > Run workflow, seleccionando `main` y activando `deploy`. Por defecto los pushes solo compilan, para conservar la prueba mientras se prepara el backend real. Cuando ambos repositorios estén listos, `AUTO_DEPLOY=true` activa la publicación automática de pushes a `main`.

Configura en Settings > Secrets and variables > Actions estos secretos para este repositorio real (no se heredan del repositorio de prueba): `SSH_HOST`, `SSH_PORT`, `SSH_USER`, `SSH_PRIVATE_KEY`, `SSH_KNOWN_HOSTS`.

Variables de repositorio:

| Variable | Valor para el grupo |
| --- | --- |
| `DEPLOY_PATH` | `/home/grupo18sa/proyecto2/frontend` |
| `VITE_API_URL` | `https://www.tecnoweb.org.bo/inf513/grupo18sa/proyecto2` |
| `VITE_BASE_PATH` | `/inf513/grupo18sa/proyecto2/` |
| `AUTO_DEPLOY` | `false` inicialmente; `true` para publicar automáticamente los pushes a main |

`VITE_API_URL` no lleva `/api` ni `/api/v1`: `src/api/cliente.js` agrega `/api/v1`. Estas variables son públicas y se incorporan al JavaScript compilado. No contienen credenciales de PostgreSQL. La compilación usa las variables del repositorio, no solo las del entorno `production`.

El router utiliza la base de Vite. El `.htaccess` permite abrir o recargar rutas como `/proyecto2/iniciar-sesion`, conserva los archivos existentes y envía `/api` al gateway PHP del backend. Requiere Apache 2.4 con mod_rewrite y AllowOverride.

El despliegue exige que `/api/v1/publico/facultades` de la API real responda correctamente antes de cambiar el frontend. Se debe desplegar y configurar el backend real primero. El workflow conserva `releases` previos y cambia el enlace `current`; no elimina la versión de prueba ni toca la base de datos. Volver al código anterior no revierte cambios de base de datos.

Las reglas públicas de Apache deben mantenerse coordinadas entre los dos repositorios: si el backend publica su `.htaccess`, también debe incluir el fallback a `index.html` de este proyecto.

## Scripts

| Comando | Descripción |
|---------|-------------|
| `npm run dev` | Servidor de desarrollo Vite |
| `npm run build` | Compilación para producción |
| `npm run lint` | ESLint |
| `npm run preview` | Vista previa de `dist/` |