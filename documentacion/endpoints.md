# Documentación de Endpoints — API de Producción de Piña

Base URL local: `http://127.0.0.1:8000/api`

Todas las solicitudes y respuestas utilizan formato **JSON** (`Accept: application/json`, `Content-Type: application/json`).

---

## Formato Estándar de Respuestas

### Respuesta Exitosa (`200 OK` / `201 Created`)
```json
{
  "exito": true,
  "mensaje": "Descripción de la operación",
  "datos": {},
  "codigo": 200
}
```

### Respuesta de Error (`401`, `403`, `404`, `422`, `429`)
```json
{
  "exito": false,
  "mensaje": "Descripción del error",
  "codigo": 422,
  "errores": {
    "campo": ["Mensaje de validación."]
  }
}
```

### Matriz de Permisos por Rol
| Rol | `GET` (Consultas y Reportes) | `POST` / `PUT` / `PATCH` (Crear y Editar) | `DELETE` (Eliminación lógica) |
|---|---|---|---|
| **admin** | Permitido | Permitido | Permitido |
| **operador** | Permitido | Permitido | Denegado (`403`) |
| **consultor** | Permitido | Denegado (`403`) | Denegado (`403`) |

> Todas las rutas excepto `POST /api/autenticacion/ingresar` requieren encabezado `Authorization: Bearer <token>`.

---

## 1. Autenticación

| Método | Endpoint | Auth | Rate Limit | Descripción |
|---|---|---|---|---|
| `POST` | `/autenticacion/ingresar` | Pública | `5 req/min` (IP + email) | Inicia sesión y devuelve un token Sanctum. |
| `POST` | `/autenticacion/salir` | Bearer | `60 req/min` | Revoca el token actual. |
| `GET` | `/autenticacion/usuario` | Bearer | `60 req/min` | Devuelve el perfil y rol del usuario autenticado. |

### Ejemplo `POST /api/autenticacion/ingresar`
```json
{
  "email": "admin@pina.local",
  "password": "admin123"
}
```
Respuesta `200 OK`:
```json
{
  "exito": true,
  "mensaje": "Sesión iniciada exitosamente.",
  "datos": {
    "token": "1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx",
    "tipo_token": "Bearer",
    "usuario": {
      "id": 1,
      "nombre": "Administrador",
      "email": "admin@pina.local",
      "rol": "admin"
    }
  },
  "codigo": 200
}
```

---

## 2. Fincas

| Método | Endpoint | Roles | Descripción |
|---|---|---|---|
| `GET` | `/fincas` | Todos | Lista todas las fincas activas/registradas (excluye eliminadas lógicamente). |
| `POST` | `/fincas` | Admin, Operador | Registra una nueva finca. |
| `GET` | `/fincas/{id}` | Todos | Consulta el detalle de una finca con `area_ocupada_lotes` y `area_disponible`. |
| `PUT` / `PATCH` | `/fincas/{id}` | Admin, Operador | Actualiza una finca validando que su área no sea menor al área ocupada por sus lotes. |
| `DELETE` | `/fincas/{id}` | Admin | Eliminación lógica (`SoftDelete`). |
| `GET` | `/fincas/{id}/lotes` | Todos | Lista los lotes pertenecientes a la finca. |
| `POST` | `/fincas/{id}/lotes` | Admin, Operador | Registra un lote dentro de la finca validando área disponible. |
| `GET` | `/fincas/{id}/resumen` | Todos | Resumen productivo, estructural, distribución de áreas y etapas activas de la finca. |

### Ejemplo `POST /api/fincas`
```json
{
  "codigo": "FIN-002",
  "nombre": "Finca Los Pinos",
  "ubicacion": "San Carlos, Alajuela, Costa Rica",
  "area_total_hectareas": 200.00,
  "estado": "activa"
}
```

### Ejemplo de respuesta `GET /api/fincas/{id}/resumen`
```json
{
  "exito": true,
  "mensaje": "Resumen productivo de la finca obtenido exitosamente.",
  "datos": {
    "finca": {
      "id": 1,
      "codigo": "FIN-001",
      "nombre": "Finca Monte Líbano",
      "ubicacion": "Pital de San Carlos, Alajuela, Costa Rica",
      "estado": "activa",
      "area_total_hectareas": 150
    },
    "estructura": {
      "cantidad_lotes": 2,
      "cantidad_secciones": 2,
      "cantidad_unidades_productivas": 1,
      "area_ocupada_lotes": 100,
      "area_libre_finca": 50,
      "area_asignada_secciones": 45,
      "area_unidades_productivas": 15
    },
    "distribucion_areas": {
      "area_sin_preparar": 7,
      "area_preparada": 13,
      "area_sembrada": 18,
      "area_disponible": 7,
      "area_clasificada_total": 45,
      "porcentaje_siembra": 12
    },
    "produccion_por_etapa": [
      {
        "etapa_productiva_id": 3,
        "nombre": "Desarrollo vegetativo",
        "orden_secuencial": 3,
        "activo": true,
        "cantidad_secciones": 1,
        "cantidad_unidades_productivas": 1,
        "area_sembrada_hectareas": 15
      }
    ]
  },
  "codigo": 200
}
```

---

## 3. Lotes

| Método | Endpoint | Roles | Descripción |
|---|---|---|---|
| `GET` | `/lotes` | Todos | Lista lotes (acepta filtro opcional `?finca_id={id}`). |
| `POST` | `/lotes` | Admin, Operador | Registra un lote indicando `finca_id`, validando que la suma de lotes no exceda la finca. |
| `GET` | `/lotes/{id}` | Todos | Consulta un lote con su finca y secciones. |
| `PUT` / `PATCH` | `/lotes/{id}` | Admin, Operador | Actualiza un lote validando límites contra la finca y sus secciones hijas. |
| `DELETE` | `/lotes/{id}` | Admin | Eliminación lógica (`SoftDelete`). |
| `GET` | `/lotes/{id}/secciones` | Todos | Lista las secciones pertenecientes al lote. |
| `GET` | `/lotes/{id}/areas` | Todos | Resumen consolidado de áreas del lote y sus secciones. |

---

## 4. Secciones y Distribución de Áreas

| Método | Endpoint | Roles | Descripción |
|---|---|---|---|
| `GET` | `/secciones` | Todos | Lista secciones. Soporta filtros `?lote_id={id}` y `?condicion=en_produccion\|en_preparacion\|sin_preparar\|disponible`. |
| `POST` | `/secciones` | Admin, Operador | Registra una sección (valida que la suma de secciones $\le$ área del lote) y crea su distribución inicial. |
| `GET` | `/secciones/{id}` | Todos | Consulta una sección con su lote, finca y distribución de áreas. |
| `PUT` / `PATCH` | `/secciones/{id}` | Admin, Operador | Actualiza una sección validando área disponible y condición productiva. |
| `DELETE` | `/secciones/{id}` | Admin | Eliminación lógica (`SoftDelete`). |
| `GET` | `/secciones/{id}/areas` | Todos | Consulta la distribución de áreas de la sección (total, sin preparar, preparada, sembrada, disponible). |
| `PATCH` | `/secciones/{id}/areas` | Admin, Operador | Actualiza la distribución de áreas. Devuelve `422` si la suma supera `area_total_hectareas` o si `area_sembrada` es menor que las unidades productivas registradas. |

### Ejemplo `PATCH /api/secciones/{id}/areas`
```json
{
  "area_sin_preparar": 2.00,
  "area_preparada": 3.00,
  "area_sembrada": 18.00,
  "area_disponible": 2.00
}
```

---

## 5. Etapas Productivas y Unidades Productivas

| Método | Endpoint | Roles | Descripción |
|---|---|---|---|
| `GET` | `/etapas-productivas` | Todos | Lista el catálogo de etapas productivas ordenadas por `orden_secuencial`. |
| `POST` | `/etapas-productivas` | Admin, Operador | Registra una nueva etapa en el catálogo. |
| `PUT` / `PATCH` | `/etapas-productivas/{id}` | Admin, Operador | Actualiza una etapa existente del catálogo. |
| `GET` | `/etapas-productivas/{id}/secciones` | Todos | Lista las secciones que tienen unidades productivas activas en esa etapa. |
| `GET` | `/unidades-productivas` | Todos | Lista unidades productivas (acepta `?seccion_id={id}`). |
| `POST` | `/unidades-productivas` | Admin, Operador | Registra una unidad productiva. Devuelve `422` si la sección no tiene área sembrada o si se supera `area_sembrada`. |
| `PATCH` | `/unidades-productivas/{id}/etapa` | Admin, Operador | Cambia la etapa vigente: cierra el registro anterior (`fecha_fin`, `estado_registro = 'cerrado'`) y crea uno nuevo (`vigente`). |
| `GET` | `/unidades-productivas/{id}/etapa-actual` | Todos | Consulta la etapa productiva vigente de la unidad. |
| `GET` | `/unidades-productivas/{id}/historial` | Todos | Consulta el historial completo cronológico de etapas de la unidad. |

### Ejemplo `POST /api/unidades-productivas`
```json
{
  "seccion_id": 1,
  "codigo": "UP-002",
  "area_hectareas": 3.00,
  "fecha_siembra": "2026-10-15",
  "estado": "activa"
}
```

### Ejemplo `PATCH /api/unidades-productivas/{id}/etapa`
```json
{
  "etapa_productiva_id": 4,
  "fecha_inicio": "2026-12-01",
  "observaciones": "Aplicación de inducción floral programada."
}
```

---

## 6. Reportes

Todos los reportes son de solo lectura (`GET`), requieren autenticación y están disponibles para los roles `admin`, `operador` y `consultor`. Excluyen automáticamente registros cuya finca, lote o sección haya sido eliminada lógicamente.

| Método | Endpoint | Parámetros Opcionales | Descripción |
|---|---|---|---|
| `GET` | `/reportes/areas-por-finca` | `finca_id`, `estado` | Consolidado de áreas totales y clasificadas por finca. |
| `GET` | `/reportes/areas-por-lote` | `finca_id`, `estado` | Distribución de áreas agrupada por lote. |
| `GET` | `/reportes/areas-por-seccion` | `finca_id`, `lote_id`, `condicion` | Distribución detallada de áreas y unidades productivas por sección. |
| `GET` | `/reportes/totales` | `finca_id` | Total global de hectáreas sin preparar, preparadas, sembradas y disponibles. |
| `GET` | `/reportes/produccion-por-etapa` | `finca_id`, `solo_con_produccion=1` | Cantidad de secciones únicas, unidades productivas y área sembrada por etapa vigente. |

### Ejemplo de respuesta `GET /api/reportes/totales`
```json
{
  "exito": true,
  "mensaje": "Totales generales de áreas obtenidos exitosamente.",
  "datos": {
    "cantidad_fincas": 1,
    "cantidad_lotes": 2,
    "cantidad_secciones": 2,
    "cantidad_unidades_productivas": 1,
    "area_total_fincas_hectareas": 150,
    "area_total_lotes_hectareas": 100,
    "area_total_secciones_hectareas": 45,
    "area_sin_preparar_hectareas": 7,
    "area_preparada_hectareas": 13,
    "area_sembrada_hectareas": 18,
    "area_disponible_hectareas": 7,
    "area_clasificada_total_hectareas": 45,
    "area_unidades_productivas_hectareas": 15
  },
  "codigo": 200
}
```

---

## 7. Códigos de Estado HTTP

| Código | Significado | Cuándo ocurre |
|---|---|---|
| `200` | OK | Consulta, actualización, eliminación lógica o reporte exitoso. |
| `201` | Created | Registro exitoso de un recurso nuevo. |
| `401` | Unauthorized | Ausencia de token Bearer, token inválido/revocado o credenciales incorrectas. |
| `403` | Forbidden | Usuario autenticado cuyo rol no tiene permiso para la operación solicitada. |
| `404` | Not Found | Recurso inexistente o eliminado lógicamente (`SoftDelete`). |
| `422` | Unprocessable Entity | Error de validación de campos o incumplimiento de regla de negocio (áreas, etapas, duplicados). |
| `429` | Too Many Requests | Exceso en el límite de peticiones configurado por `RateLimiter`. |
