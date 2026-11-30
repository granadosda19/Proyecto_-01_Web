# Guía de Contribución y Estándares de Desarrollo

Bienvenido al equipo de desarrollo del sistema de producción de piña. Este documento detalla las normas obligatorias de codificación y el flujo de Git para el equipo de 5 personas.

---

## 📌 1. Reglas de Nomenclatura (Obligatorias)

1. **Variables y Métodos en Español y PascalCase:**
   - Variables: `$AreaTotal`, `$FincaActiva`, `$ListaDeLotes`, `$SeccionEncontrada`.
   - Métodos y Funciones: `ObtenerResumenFinca()`, `RegistrarLote()`, `CalcularAreaDisponible()`.
2. **Clases en Español y PascalCase:**
   - Modelos: `Finca`, `Lote`, `Seccion`, `DistribucionArea`, `EtapaProductiva`, `UnidadProductiva`, `HistorialEtapa`, `Rol`, `User`.
   - Controladores: `FincaControlador`, `LoteControlador`, `SeccionControlador`, `ReporteControlador`.
   - Form Requests: `RegistrarFincaPeticion`, `ActualizarAreaSeccionPeticion`.
3. **Excepciones de Framework:**
   - Métodos mágicos (`__construct`), métodos nativos de Laravel (`up()`, `down()`, `rules()`, `authorize()`, `handle()`, `boot()`, `register()`).
4. **Rutas:**
   - **No usar `Route::resource`**. Declarar rutas explícitas apuntando a métodos en español:
     ```php
     Route::get('/fincas', [FincaControlador::class, 'ListarFincas']);
     ```
5. **Base de Datos:**
   - Tablas en plural y columnas en `snake_case` en español: `fincas`, `lotes`, `secciones`, `distribucion_areas`, `area_total_hectareas`.
6. **Comentarios y Documentación:**
   - Todo en español claro y conciso.

---

## 🌿 2. Flujo de Git y Ramas

- **Rama principal:** `main` (código estable de producción).
- **Rama de integración:** `desarrollo` (aquí se integran los PR de cada persona).
- **Ramas por persona:**
  - `modulo/base-datos` (Persona 1)
  - `modulo/seguridad` (Persona 2)
  - `modulo/estructura` (Persona 3)
  - `modulo/areas-etapas` (Persona 4)
  - `modulo/reportes-docs` (Persona 5)

### Formato de Commits (Convencional en Español)
Prefijos obligatorios: `feat:`, `fix:`, `docs:`, `test:`, `refactor:`.
Ejemplos:
- `feat: agregar migraciones y modelos con relaciones`
- `docs: actualizar diagrama entidad relacion`
- `test: anadir pruebas de eliminacion logica`

---

## 🚀 3. Orden de Integración (Pull Requests)

1. **Persona 1 (`modulo/base-datos`)**: Se integra de primera sobre `desarrollo`.
2. **Persona 2 (`modulo/seguridad`)**: Se integra sobre `desarrollo` con la base ya lista.
3. **Persona 3 (`modulo/estructura`)** y **Persona 4 (`modulo/areas-etapas`)**: Desarrollan sobre la base y seguridad.
4. **Persona 5 (`modulo/reportes-docs`)**: Se integra al final con todos los módulos completos.
5. Al finalizar las pruebas, `desarrollo` se fusiona en `main`.
