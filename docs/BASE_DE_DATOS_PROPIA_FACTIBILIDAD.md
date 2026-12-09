# Idea: cada usuario sube su propia base de datos

**Estado:** no implementada (la interfaz se mejoró sin cambiar funciones). Este documento resume la factibilidad.

## Relación con el enunciado
El enunciado dice que el **administrador** registra la fuente de datos y que la aplicación trabaja con una o varias fuentes **autorizadas**. La idea es una extensión de eso, no un requisito; encaja si cada fuente personal se considera autorizada por su dueño. Conviene confirmarlo con el docente.

## Diseño recomendado (seguro)
- Subir **CSV** (o Excel), no un `.sql`: la aplicación crea las tablas ella misma, con tipos inferidos, y nunca ejecuta SQL ajeno.
- Cada usuario tiene su propio esquema MySQL (`qb_user_<id>`), consultado con un usuario de solo lectura.
- Columna `owner_id` en `data_sources` y una política: el dueño ve y consulta solo sus fuentes; el administrador ve todas.
- Reutilizar `SchemaIntrospector` para leer tablas, campos y relaciones, y el mismo `SqlValidator`.
- Cuotas: tamaño del archivo, filas, número de tablas y de fuentes por usuario.

## Qué evitar
- Pedir host, usuario y contraseña de una base remota: permite sondear la red interna del servidor.
- Aceptar volcados `.sql` sin revisar: pueden traer sentencias peligrosas.
