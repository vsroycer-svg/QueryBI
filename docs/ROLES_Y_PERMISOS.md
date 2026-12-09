# Roles y permisos de QueryBI AI

El sistema tiene **dos roles**. El rol de una cuenta nueva (registro público) es siempre *Analista*; solo un administrador puede crear o promover administradores.

## Usuarios iniciales (los crea el seeder)

| Rol | Correo | Contraseña inicial | Variables `.env` |
|---|---|---|---|
| Administrador | `admin@querybi.test` | `Admin12345!` | `ADMIN_EMAIL`, `ADMIN_PASSWORD` |
| Analista demo | `analista@querybi.test` | `Analista12345!` | `ANALYST_EMAIL`, `ANALYST_PASSWORD` |

Cambie ambas contraseñas antes de publicar la aplicación. Una cuenta desactivada no puede iniciar sesión y se expulsa si ya tenía sesión abierta.

## Matriz de permisos

| Acción | Analista | Administrador |
|---|:-:|:-:|
| Crear cuenta propia, iniciar sesión, editar perfil y contraseña | Sí | Sí |
| Generar o revocar su token de API | Sí | Sí |
| Consultar en lenguaje natural | Solo fuentes asignadas | Todas las fuentes activas |
| Elegir el enfoque de IA (línea base, esquema, few-shot) | No (usa el predeterminado) | Sí |
| Ver el esquema de una fuente (tablas y campos) | Solo fuentes asignadas | Todas |
| Ver, repetir, valorar y descargar en CSV el historial | Solo el propio | De todos los usuarios |
| Eliminar una consulta del historial | Solo las propias | Cualquiera |
| Panel y reportes | Solo sus datos | Globales, con filtro por usuario |
| Registrar, editar y eliminar fuentes de datos | No | Sí |
| Probar conexión y sincronizar el esquema | No | Sí |
| Editar tablas, campos, relaciones, contexto y ejemplos few-shot | No | Sí |
| Asignar fuentes a cada usuario | No | Sí |
| Crear, editar, desactivar y eliminar usuarios (no puede quitarse el último administrador) | No | Sí |
| Experimentos (casos, ejecución, métricas, exportación) | No | Sí |
| Probar la conexión con el proveedor de IA | No | Sí |
| Auditoría | No | Sí |

## Capas de control de acceso

1. **Rol**: middleware `role:admin,analyst` y `role:admin` en `routes/web.php`.
2. **Fuente**: un analista solo usa las fuentes que tiene asignadas (`User::canUseSource`).
3. **Propiedad**: el historial y las consultas se filtran por `user_id`.
4. **Base de datos**: las consultas se ejecutan con un usuario MySQL de solo lectura.
