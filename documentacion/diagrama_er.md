# Diagrama Entidad-Relación - API de Producción de Piña

A continuación se presenta el modelo relacional de la base de datos `db_pina_produccion` para el sistema agrícola de piña, diseñado bajo arquitectura RESTful y estándares relacionales normalizados.

```mermaid
erDiagram
    ROLES ||--o{ USERS : "tiene"
    ROLES {
        bigint id PK
        string nombre UK "administrador, operador, consultor"
        string descripcion
        timestamp created_at
        timestamp updated_at
    }

    USERS ||--o{ PERSONAL_ACCESS_TOKENS : "posee"
    USERS {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at
        string password
        bigint rol_id FK
        string remember_token
        timestamp created_at
        timestamp updated_at
    }

    FINCAS ||--o{ LOTES : "contiene"
    FINCAS {
        bigint id PK
        string codigo UK
        string nombre
        text ubicacion
        decimal area_total_hectareas "10,2"
        enum estado "activa, inactiva"
        timestamp fecha_registro
        timestamp deleted_at "SoftDeletes"
        timestamp created_at
        timestamp updated_at
    }

    LOTES ||--o{ SECCIONES : "contiene"
    LOTES {
        bigint id PK
        bigint finca_id FK
        string codigo UK
        string nombre
        decimal area_total_hectareas "10,2"
        enum estado "activo, inactivo"
        timestamp deleted_at "SoftDeletes"
        timestamp created_at
        timestamp updated_at
    }

    SECCIONES ||--|| DISTRIBUCION_AREAS : "clasifica"
    SECCIONES ||--o{ UNIDADES_PRODUCTIVAS : "contiene"
    SECCIONES {
        bigint id PK
        bigint lote_id FK
        string codigo UK
        string nombre
        decimal area_total_hectareas "10,2"
        string estado_utilizacion
        timestamp fecha_registro
        timestamp deleted_at "SoftDeletes"
        timestamp created_at
        timestamp updated_at
    }

    DISTRIBUCION_AREAS {
        bigint id PK
        bigint seccion_id FK, UK
        decimal area_sin_preparar "10,2"
        decimal area_preparada "10,2"
        decimal area_sembrada "10,2"
        decimal area_disponible "10,2"
        timestamp created_at
        timestamp updated_at
    }

    ETAPAS_PRODUCTIVAS ||--o{ HISTORIAL_ETAPAS : "clasifica_a"
    ETAPAS_PRODUCTIVAS {
        bigint id PK
        string nombre UK
        text descripcion
        int orden_secuencial
        boolean activo
        timestamp created_at
        timestamp updated_at
    }

    UNIDADES_PRODUCTIVAS ||--o{ HISTORIAL_ETAPAS : "registra_ciclo"
    UNIDADES_PRODUCTIVAS {
        bigint id PK
        bigint seccion_id FK
        string codigo UK
        decimal area_hectareas "10,2"
        date fecha_siembra
        string estado "activa, cosechada, inactiva"
        timestamp created_at
        timestamp updated_at
    }

    HISTORIAL_ETAPAS {
        bigint id PK
        bigint unidad_productiva_id FK
        bigint etapa_productiva_id FK
        date fecha_inicio
        date fecha_fin "nullable"
        text observaciones
        string estado_registro "vigente, cerrado"
        timestamp created_at
        timestamp updated_at
    }

    PERSONAL_ACCESS_TOKENS {
        bigint id PK
        string tokenable_type
        bigint tokenable_id
        string name
        string token UK
        text abilities
        timestamp last_used_at
        timestamp expires_at
        timestamp created_at
        timestamp updated_at
    }
```

## Reglas de Integridad Referencial
1. **Fincas -> Lotes -> Secciones**: Eliminación en cascada a nivel de clave foránea física si se utiliza forceDelete, pero protegido a nivel de aplicación mediante **SoftDeletes** (`deleted_at`).
2. **Secciones <-> Distribución de Áreas**: Relación unívoca `1:1`. Una sección posee un único desglose de sus 4 condiciones de superficie:
   $$\text{area\_sin\_preparar} + \text{area\_preparada} + \text{area\_sembrada} + \text{area\_disponible} \le \text{area\_total\_hectareas}$$
3. **Secciones -> Unidades Productivas**: La suma de hectáreas de las unidades productivas sembradas en una sección no puede superar el área sembrada declarada en la sección.
4. **Unidades Productivas -> Historial de Etapas**: Cada cambio de etapa marca `fecha_fin` en el registro actual y abre uno nuevo con `fecha_fin = null` y estado `vigente`.
