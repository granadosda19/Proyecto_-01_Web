# Documento Técnico — API REST de Producción Agrícola de Piña

## 1. Propósito y Alcance
Este documento describe la arquitectura, las decisiones de diseño, las reglas de negocio críticas, el modelo de seguridad y los supuestos asumidos en la construcción de la API REST para la administración física y productiva de fincas de piña (**Fincas → Lotes → Secciones → Unidades Productivas → Historial de Etapas**).

---

## 2. Arquitectura y Organización Modular
La aplicación está construida sobre **Laravel** con arquitectura orientada a recursos RESTful en JSON, dividida en 5 módulos independientes alineados con el flujo de Git del equipo:

1. **Módulo Base y Datos (`modulo/base-datos`)**: Migraciones, modelos Eloquent con relaciones y `SoftDeletes`, seeders (roles, usuarios, 9 etapas productivas y datos demo), `base_datos/esquema.sql`, diagrama ER, trait `RespuestaJsonEstandar`, `ControladorBase` y manejador global de excepciones en `bootstrap/app.php`.
2. **Módulo Seguridad (`modulo/seguridad`)**: Autenticación por tokens con Laravel Sanctum (`AutenticacionControlador`), middlewares de autorización (`VerificarRol`, `VerificarPermisoOperacion`), Gates y limitadores de tasa (`RateLimiter`).
3. **Módulo Estructura Física (`modulo/estructura`)**: `FincaControlador`, `LoteControlador`, `SeccionControlador` y sus Form Requests de validación padre-hijo.
4. **Módulo Áreas y Etapas (`modulo/areas-etapas`)**: `AreaSeccionControlador`, `EtapaProductivaControlador`, `UnidadProductivaControlador` y sus Form Requests.
5. **Módulo Reportes, Pruebas y Documentación (`modulo/reportes-docs`)**: `ReporteControlador` (`/fincas/{id}/resumen` y `/reportes/*`), pruebas Feature de reportes y flujo E2E, colección de Bruno (`/bruno`) y documentación técnica/de endpoints.

---

## 3. Decisiones de Diseño del Modelo de Datos

### 3.1 Jerarquía Catastral (`fincas` → `lotes` → `secciones`)
- Se modeló con llaves foráneas explícitas (`finca_id`, `lote_id`) y códigos únicos (`codigo`) para facilitar la trazabilidad operativa en campo.
- Las tres entidades implementan **eliminación lógica (`SoftDeletes`)** mediante la columna `deleted_at`. Esto garantiza la preservación histórica y evita pérdidas accidentales de información catastral.
- En las consultas de reportes (`ReporteControlador`), se utiliza `whereHas('Finca')` y `whereHas('Lote.Finca')` para garantizar que si una finca o lote se elimina lógicamente, sus hijos no contaminen los consolidados activos.

### 3.2 Distribución de Áreas por Sección (`distribucion_areas`)
- Se diseñó una relación **1:1** (`seccion_id` único) con `secciones` para almacenar las cuatro categorías mutuamente excluyentes:
  - `area_sin_preparar`
  - `area_preparada`
  - `area_sembrada`
  - `area_disponible`
- Al crear una sección mediante `POST /api/secciones`, se inicializa automáticamente su registro en `distribucion_areas` dentro de una transacción con toda el área en `area_disponible`.

### 3.3 Subdivisión en Unidades Productivas (`unidades_productivas`)
- Permite que una misma sección contenga múltiples siembras escalonadas con superficies y fechas distintas (`area_hectareas`, `fecha_siembra`).
- Cada unidad productiva representa un subconjunto del `area_sembrada` de su sección, nunca un área adicional, evitando cualquier doble conteo en los reportes.

### 3.4 Trazabilidad de Etapas (`etapas_productivas` y `historial_etapas`)
- El catálogo de etapas productivas es administrable e incluye un campo `orden_secuencial` y `activo`.
- El historial almacena `fecha_inicio`, `fecha_fin` (nullable), `observaciones` y `estado_registro` (`vigente` / `cerrado`).
- En cada unidad productiva solo existe un registro vigente (`fecha_fin IS NULL` y `estado_registro = 'vigente'`).

---

## 4. Reglas de Negocio Críticas y Garantías Implementadas

| Regla de Negocio | Mecanismo de Validación | Código HTTP |
|---|---|---|
| Eliminación lógica en fincas, lotes y secciones | Trait `SoftDeletes` en los modelos `Finca`, `Lote`, `Seccion`. | `200` (al eliminar), `404` (al consultar luego) |
| Suma de lotes $\le$ área total de la finca | Validación en `RegistrarLotePeticion`, `ActualizarLotePeticion` y `ActualizarFincaPeticion`. | `422` |
| Suma de secciones $\le$ área total del lote | Validación en `RegistrarSeccionPeticion`, `ActualizarSeccionPeticion` y `ActualizarLotePeticion`. | `422` |
| Suma de áreas clasificadas de una sección $\le$ área total | Validación aritmética en `AreaSeccionControlador::ActualizarAreasSeccion()`. | `422` |
| Ninguna superficie se cuenta dos veces | Las 4 columnas de `distribucion_areas` son disjuntas y en reportes por etapa se deduplican unidades por `id` y secciones por `seccion_id`. | Garantizado por diseño |
| Sección sin área sembrada no puede estar en producción ni recibir etapas | Bloqueo en `SeccionControlador`, `AreaSeccionControlador` (revierte `en_produccion` si `area_sembrada = 0`) y `UnidadProductivaControlador`. | `422` |
| Suma de unidades productivas $\le$ área sembrada de la sección | Validación en `UnidadProductivaControlador::RegistrarUnidadProductiva()` y al reducir `area_sembrada` en `AreaSeccionControlador`. | `422` |
| Cambio de etapa cierra la anterior y conserva historial | Transacción en `UnidadProductivaControlador::CambiarEtapaUnidadProductiva()` que actualiza `fecha_fin` y `estado_registro = 'cerrado'` antes de insertar la nueva etapa `vigente`. | `200` / `422` |

---

## 5. Seguridad: Autenticación, Autorización y Rate Limiting

- **Autenticación (¿quién eres?)**: Implementada con **Laravel Sanctum** mediante tokens Bearer emitidos en `POST /api/autenticacion/ingresar` y revocados en `POST /api/autenticacion/salir`. Las peticiones sin token o con token inválido son interceptadas por `AuthenticationException` y devuelven `401` en JSON.
- **Autorización (¿qué puedes hacer?)**: Separada de la autenticación mediante el middleware `VerificarPermisoOperacion`, el middleware `VerificarRol` y Gates definidos en `AppServiceProvider`:
  - `admin` / `administrador`: acceso total (`GET`, `POST`, `PUT`, `PATCH`, `DELETE`).
  - `operador`: consulta, creación y actualización (`GET`, `POST`, `PUT`, `PATCH`); `DELETE` devuelve `403`.
  - `consultor`: solo lectura (`GET`); cualquier operación de escritura devuelve `403`.
- **Rate Limiting**:
  - Limitador `ingreso`: máximo **5 solicitudes por minuto** por combinación `email + IP` para mitigar fuerza bruta en el login.
  - Limitador `api`: máximo **60 solicitudes por minuto** por ID de usuario autenticado (o IP como respaldo).
  - Al superar el límite, `ThrottleRequestsException` devuelve una respuesta JSON estandarizada `429`.

---

## 6. Convenciones de Desarrollo
- **Nomenclatura**: Clases, métodos y variables de negocio en **español y PascalCase** (excepto métodos exigidos por Laravel como `up()`, `down()`, `rules()`, `authorize()`, `handle()`, `boot()`, `register()` y métodos de prueba `test_*`).
- **Base de datos y JSON**: Tablas en plural y campos en `snake_case` en español.
- **Rutas explícitas**: No se emplea `Route::resource`; cada ruta en `routes/api.php` apunta explícitamente a un método en español.
- **Respuestas uniformes**: Todos los controladores heredan de `ControladorBase` y usan `RespuestaJsonEstandar`.

---

## 7. Supuestos Documentados
1. **Versión del framework**: El repositorio fue inicializado con **Laravel 12** (`^12.0`) y **Sanctum 4** sobre **PHP 8.2+**, plenamente compatible con las características solicitadas en la especificación (configuración en `bootstrap/app.php`, PHPUnit 11 y RateLimiter).
2. **Equivalencia de nombre de rol administrador**: Los seeders y `esquema.sql` crean el rol con nombre `admin`, mientras que la especificación menciona `administrador`. El middleware `VerificarRol`, `VerificarPermisoOperacion` y los Gates aceptan ambos nombres de forma equivalente.
3. **Asignación de etapa a una unidad productiva**: El registro de una unidad productiva (`POST /api/unidades-productivas`) crea la subdivisión sembrada y su etapa inicial/posteriores se asignan explícitamente mediante `PATCH /api/unidades-productivas/{id}/etapa`, manteniendo una única vía controlada para el historial.
4. **Cálculo de porcentaje de siembra en resumen de finca**: En `GET /api/fincas/{id}/resumen`, `porcentaje_siembra` se calcula como $(\text{area\_sembrada total} / \text{area\_total\_hectareas de la finca}) \times 100$, redondeado a 2 decimales.
5. **Reporte de producción por etapa**: Por defecto devuelve las 9 etapas del catálogo (con `0` donde no haya producción activa) para facilitar gráficos y tableros; se agregó el parámetro opcional `?solo_con_produccion=1` para filtrar únicamente las etapas con unidades vigentes.

---

## 8. Estrategia de Pruebas Automatizadas
Las pruebas automatizadas se ejecutan con `php artisan test` utilizando **SQLite en memoria** (`phpunit.xml`) para máxima velocidad y aislamiento:

- `tests/Feature/BaseDatosPrueba.php`: Seeders, catálogo de 9 etapas y SoftDeletes.
- `tests/Feature/SeguridadPrueba.php`: Ingreso, salida, 401, 403 por rol y 429 por rate limiting.
- `tests/Feature/EstructuraPrueba.php`: CRUDs, SoftDeletes y validación de áreas padre-hijo.
- `tests/Feature/AreasEtapasPrueba.php`: Distribución de áreas, catálogo de etapas, unidades productivas y cierre de historial.
- `tests/Feature/ReportesPrueba.php`: Validación de los 6 endpoints de reportes y resumen de finca, filtros, permisos de consultor y exclusión de eliminados lógicamente.
- `tests/Feature/FlujoCompletoPrueba.php`: Flujo integral de punta a punta desde login hasta reportes consolidados, eliminación lógica y cierre de sesión.
