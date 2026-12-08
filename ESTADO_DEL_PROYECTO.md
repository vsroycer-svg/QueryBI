# ESTADO DEL PROYECTO — QueryBI AI en Railway
Actualizado: 08/12/2026

## Qué está terminado
- Revisión completa del proyecto (zip + historial git): Dockerfile, Nginx, PHP-FPM, entrypoint, sesión, autenticación, seeder y base de ejemplo.
- Correcciones de despliegue aplicadas (ver "Decisiones"). Sintaxis PHP de todo el proyecto, `entrypoint.sh`, `railway.json` y configuración de Nginx validados (`php -l`, `sh -n`, `nginx -t`).
- Guía `docs/DESPLIEGUE_RAILWAY.md` con la tabla de variables exactas.

## Qué falta (requiere su Railway, yo no tengo acceso)
- Subir los cambios a GitHub y redesplegar.
- Ajustar variables en Railway según `docs/DESPLIEGUE_RAILWAY.md`.
- Confirmar en *Deploy Logs* que el diagnóstico (`querybi:doctor`) sale "Todo en orden" y probar login/registro con otro usuario.
- Revocar/rotar las claves expuestas en las capturas (Gemini, contraseña MySQL, APP_KEY).

## Errores encontrados y soluciones
| Problema | Causa | Solución |
|---|---|---|
| 419 al iniciar sesión | Cookie/token CSRF no coinciden detrás del proxy HTTPS de Railway (PHP no sabía que la petición era https; cookie `Secure` fija; sin enlaces forzados a https) | Nginx pasa `HTTPS=on` según `X-Forwarded-Proto`; `URL::forceScheme('https')`; cookie `secure` automática según `APP_URL`; 419 ahora vuelve al formulario con aviso |
| Caídas en login/registro sin pista | Los errores de Laravel nunca llegaban a los logs (`catch_workers_output` desactivado y `LOG_CHANNEL` por defecto = archivo) | `catch_workers_output=yes`, `LOG_CHANNEL=stderr` por defecto, `querybi:doctor` en el arranque |
| Usuario de solo lectura de la base demo no existía en Railway | Solo lo creaba `docker/mysql/init.sh` (Docker Compose) | `DemoDatabase::ensureReadonlyUser()` lo crea/actualiza al arrancar |
| Re-siembra en cada despliegue y riesgo de bucle de reinicios | Marca `.seeded` en disco efímero + `set -e` | Nuevo `querybi:bootstrap` idempotente; si falla, la web arranca igual |
| `docker-compose.yml` apuntaba a `target: web` inexistente | Dockerfile de una sola etapa | Compose con un solo servicio `app` |
| `entrypoint.sh` con finales CRLF en el zip | Edición en Windows | Convertido a LF + `.gitattributes` + `sed` de seguridad en el Dockerfile |

## Decisiones
- Imagen única Nginx + PHP-FPM; Nginx escucha en 80 **y** en `$PORT` si Railway lo define.
- Sesiones en base de datos (por defecto) y `APP_KEY` fija como variable de Railway.
- Variables `DB_*` por referencia al servicio MySQL (`${{MySQL.…}}`).
- No se tocó la lógica de negocio (consultas, IA, validador SQL, roles).

## Archivos a usar
- Proyecto completo: `QueryBI_railway_v2.zip` (sin `.env`; copie `.env.example` si lo necesita en local).
- Archivos nuevos/modificados: `Dockerfile`, `railway.json`, `.gitattributes`, `docker/*`, `docker-compose.yml`, `.env.example`, `bootstrap/app.php`, `config/session.php`, `app/Providers/AppServiceProvider.php`, `app/Services/Demo/DemoDatabase.php`, `app/Console/Commands/{Bootstrap,Doctor}.php`, vistas `auth/login` y `auth/register`, `docs/DESPLIEGUE_RAILWAY.md`.

## Limitaciones de la verificación
- No pude ejecutar Laravel completo en mi entorno (no hay acceso a Packagist), así que no hay prueba de ejecución end-to-end; sí validé sintaxis y configuración.
- El repositorio de GitHub no es accesible para mí (privado); usé el historial `.git` incluido en el zip (último commit `138a820`).

## Siguiente paso concreto
1. Descomprimir, copiar los archivos al repositorio local, `git add . && git commit -m "Fix Railway: 419, logs, sesión, base demo" && git push`.
2. En Railway, aplicar la tabla de variables y esperar el redespliegue.
3. Abrir *Deploy Logs* y revisar el bloque "diagnóstico de despliegue".
