# Despliegue de QueryBI AI en Railway

Guía para publicar el proyecto en Railway (servicio **QueryBI** + servicio **MySQL**) y qué variables definir.

## 1. Cómo funciona el despliegue

1. Railway detecta el `Dockerfile` (y `railway.json`) en la raíz del repositorio de GitHub.
2. La imagen descarga Laravel 12, superpone el código de QueryBI y arranca **Nginx + PHP-FPM** en un solo contenedor.
3. Al arrancar, `docker/entrypoint.sh` hace, en orden: valores por defecto de producción → configura Nginx (puerto 80 **y** el `PORT` de Railway) → espera a MySQL → `php artisan migrate` → `php artisan querybi:bootstrap` (cuentas iniciales + base de ejemplo) → `php artisan querybi:doctor` (diagnóstico en los logs) → cachés → web.
4. `railway.json` indica el chequeo de salud `/up` (tolera hasta 5 minutos en el primer arranque).

> El arranque es **idempotente**: se puede redesplegar cuantas veces quiera sin duplicar usuarios ni pisar contraseñas que ya cambió.

## 2. Variables del servicio **QueryBI** (pestaña *Variables*)

| Variable | Valor | Observación |
|---|---|---|
| `APP_KEY` | `base64:...` (la que ya tiene) | **Obligatoria y fija.** Si cambia, todas las sesiones se invalidan (419). Para generar otra: `php artisan key:generate --show` |
| `APP_URL` | `https://querybi-production.up.railway.app` | Con `https://` y **sin** `/` al final. Debe ser su dominio real. |
| `APP_ENV` | `production` | Nueva (recomendada). |
| `APP_DEBUG` | `false` | Nueva. Solo ponga `true` un momento para depurar. |
| `LOG_CHANNEL` | `stderr` | Nueva. Hace que los errores aparezcan en *Deploy Logs*. |
| `DB_CONNECTION` | `mysql` | |
| `DB_HOST` | `${{MySQL.MYSQLHOST}}` | Referencia al servicio MySQL (se actualiza sola). Equivale a `mysql.railway.internal`. |
| `DB_PORT` | `${{MySQL.MYSQLPORT}}` | `3306` |
| `DB_DATABASE` | `${{MySQL.MYSQLDATABASE}}` | `railway` |
| `DB_USERNAME` | `${{MySQL.MYSQLUSER}}` | `root` |
| `DB_PASSWORD` | `${{MySQL.MYSQLPASSWORD}}` | Evita copiar la clave a mano. |
| `SESSION_DRIVER` | `database` | Ya es el valor por defecto. |
| `SESSION_SECURE_COOKIE` | *(no la defina)* | Se activa sola porque `APP_URL` es https. **Si la tiene creada en `false`, bórrela.** |
| `ADMIN_EMAIL` / `ADMIN_PASSWORD` | los suyos | Cuenta administradora. Use una clave propia y fuerte. |
| `ANALYST_EMAIL` / `ANALYST_PASSWORD` | los suyos | Cuenta de analista de demostración. |
| `INSTALL_DEMO` | `true` | Carga la base `ventas_demo`. |
| `DEMO_DB_RO_USERNAME` | `querybi_ro` | Usuario de solo lectura (la app lo **crea sola** en MySQL). |
| `DEMO_DB_RO_PASSWORD` | una clave propia | Se aplica automáticamente en cada arranque. |
| `AI_DRIVER` | `openai` | (API compatible con OpenAI; sirve para Gemini). |
| `OPENAI_API_KEY` | su clave de Gemini | **Nunca** la suba a GitHub. |
| `OPENAI_BASE_URL` | `https://generativelanguage.googleapis.com/v1beta/openai` | |
| `OPENAI_MODEL` | el modelo de Gemini que use | Compruébelo (ver §4). |
| `OPENAI_SEND_TEMPERATURE` | `true` | Si el modelo rechaza `temperature`, ponga `false`. |
| `QUERYBI_ALLOW_REGISTRATION` | `true` | Permite que sus compañeros se registren (rol analista). |

No necesita `PORT`, `DB_ROOT_PASSWORD`, `SESSION_*` ni `CACHE_STORE` (ya hay valores por defecto correctos).

## 3. Servicio **MySQL**

No requiere cambios. Mantenga el volumen (`mysql-volume`). La app se conecta por la red privada (`mysql.railway.internal`).

## 4. Verificar que todo funciona

1. Pestaña **Deployments → View logs**. Debe verse, al final, un bloque como:
   ```
   ── QueryBI · diagnóstico de despliegue ──
     [OK]   APP_KEY válida
     [OK]   APP_URL = https://...
     [OK]   Base de datos: conexión correcta
     [OK]   tabla sessions ...
   ── Todo en orden ──
   ```
   Cada línea `[FALLA]` explica qué corregir.
2. Abra `https://SU-DOMINIO/up` → debe responder 200.
3. Inicie sesión con `ADMIN_EMAIL`. Pruebe también *Registrarse* con otro correo.
4. Probar la IA desde la consola de Railway (servicio QueryBI → *Console*): `php artisan querybi:ai-check`.

## 5. Problemas frecuentes

| Síntoma | Causa | Solución |
|---|---|---|
| **419 Page Expired** al entrar | Cookie/sesión no coincide: `APP_URL` sin https, `APP_KEY` cambiada, o cookies viejas en su navegador | Revise `APP_URL`, no cambie `APP_KEY`, borre las cookies del sitio y recargue. Ahora la app muestra un aviso en vez de la pantalla 419. |
| La página se cae al registrarse/entrar | Error 500 oculto (antes los logs no salían) | Mire *Deploy Logs*: ahora el error aparece con `LOG_CHANNEL=stderr`. |
| `No se pudo conectar a la base de datos` | Variables `DB_*` incorrectas | Use las referencias `${{MySQL.…}}` de la tabla. |
| La IA responde error | Clave/modelo inválido o cuota agotada | `php artisan querybi:ai-check` y revise `OPENAI_*`. |

## 6. Seguridad

- Las claves que aparecen en capturas de pantalla (clave de Gemini, contraseña de MySQL, `APP_KEY`) deben considerarse **expuestas**. Revoque/regenere la clave de Gemini en Google AI Studio y cambie las contraseñas.
- `.env` está en `.gitignore`: no se sube a GitHub. Las claves viven solo en las *Variables* de Railway.
- Cambie las contraseñas de `admin@querybi.test` / `analista@querybi.test` o defina las suyas en las variables **antes** del primer arranque.
