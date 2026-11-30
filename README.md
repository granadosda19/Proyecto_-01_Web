# API REST - Sistema de Producción Agrícola de Piña

API REST robusta desarrollada en **Laravel** para la administración física, catastral y productiva de una empresa agrícola de piña: **Fincas → Lotes → Secciones**, con desglose exacto de superficies (en hectáreas), unidades productivas sembradas e historial evolutivo de etapas de cultivo.

---

## 📋 Requisitos del Sistema
- **PHP**: 8.2 o superior (con extensiones `pdo_mysql`, `mbstring`, `openssl`, `bcmath`, `curl`).
- **Composer**: 2.x
- **Gestor de Base de Datos**: MySQL 8.0+ o MariaDB 10.5+ (o SQLite para pruebas locales).
- **Herramienta HTTP**: Bruno, Postman o Insomnia.

---

## 🗄️ Base de Datos
- **Nombre de la Base de Datos:** `db_pina_produccion`
- **Script SQL directo:** Ubicado en [`base_datos/esquema.sql`](file:///C:/Users/sujey/.gemini/antigravity/scratch/Proyecto_-01_Web/base_datos/esquema.sql).

---

## 🚀 Instalación Paso a Paso

1. **Clonar el repositorio:**
   ```bash
   git clone https://github.com/granadosda19/Proyecto_-01_Web.git
   cd Proyecto_-01_Web
   ```

2. **Instalar dependencias de PHP:**
   ```bash
   composer install
   ```

3. **Configurar el archivo de entorno (`.env`):**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   Ajustar las credenciales en `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=db_pina_produccion
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Ejecutar migraciones y seeders:**
   ```bash
   php artisan migrate:fresh --seed
   ```

5. **Iniciar el servidor de desarrollo:**
   ```bash
   php artisan serve
   ```
   La API quedará escuchando en `http://127.0.0.1:8000/api`.

---

## 👥 Usuarios de Prueba Precargados (Seeders)

Credenciales simplificadas para agilizar las pruebas del equipo:

| Rol | Correo Electrónico | Contraseña | Nivel de Acceso |
|---|---|---|---|
| **admin** | `admin@pina.local` | `admin123` | Acceso total a todos los módulos y eliminación |
| **operador** | `operador@pina.local` | `operador123` | Creación y actualización (sin permisos de eliminación) |
| **consultor** | `consultor@pina.local` | `consultor123` | Solo lectura, consultas y reportes |

---

## 🧪 Ejecución de Pruebas Automatizadas

Para correr la suite de pruebas unitarias y de integración:
```bash
php artisan test
```

Para correr las pruebas de base de datos creadas por la Persona 1:
```bash
php artisan test tests/Feature/BaseDatosPrueba.php
```

---

## 👥 Organización del Equipo por Módulos

| Persona | Rol / Módulo | Rama de Git | Entregables Principales |
|---|---|---|---|
| **Persona 1 (Tú)** | **Base del proyecto y datos** | `modulo/base-datos` | Proyecto base, `.env.example`, migraciones, modelos con relaciones y SoftDeletes, seeders (etapas y usuarios), `base_datos/esquema.sql`, diagrama ER (`documentacion/diagrama_er.md`), respuestas JSON estándar y manejo global de excepciones. |
| **Persona 2** | **Seguridad** | `modulo/seguridad` | Sanctum (`/api/autenticacion/ingresar`, `salir`), control de roles/permisos, middleware, rate limiting y pruebas de seguridad (401, 403, 429). |
| **Persona 3** | **Fincas, lotes y secciones** | `modulo/estructura` | CRUDs de Fincas, Lotes y Secciones, consultas jerárquicas, validación de áreas padre-hijo y SoftDeletes. |
| **Persona 4** | **Áreas y etapas** | `modulo/areas-etapas` | Distribución de áreas por sección ($\sum \le \text{total}$), unidades productivas, catálogo de etapas, cambio de etapa cerrando la anterior e historial. |
| **Persona 5** | **Reportes y documentación** | `modulo/reportes-docs` | Endpoints de `/reportes/*`, colección Bruno en `/bruno`, `/documentacion/endpoints.md`, `/documentacion/documento_tecnico.md` y pruebas E2E. |
