# Reportes para GLPI

Plugin independiente para GLPI 11. Actualmente incluye un panel de estadísticas de tickets para identificar las horas y períodos de mayor creación.

## Identificación
- Repositorio: `fmosquera01/reportes`
- Identificador técnico del plugin: `reportes`
- Carpeta de instalación: `reportes`
- Nombre visible: `Reportes`

## Compatibilidad
- GLPI 11.0.x
- PHP 8.2 o superior
- MariaDB/MySQL compatible con GLPI

## Instalación manual
1. Copiar la carpeta `reportes` en `GLPI/plugins/` (o en `GLPI/marketplace/` si se está utilizando esa ubicación para plugins locales).
2. Verificar que el archivo quede en `GLPI/plugins/reportes/setup.php` o `GLPI/marketplace/reportes/setup.php`, según la ubicación elegida.
3. Desde GLPI, abrir **Configuración > Plugins** y actualizar la lista.
4. Instalar y habilitar **Reportes**.
5. Abrir **Herramientas > Reportes**.

## Estadísticas de tickets
- **Día:** distribución por hora (00:00–23:00).
- **Semana:** distribución por día de semana y hora.
- **Mes:** distribución por día del mes y hora.
- **Año:** distribución por mes y hora.
- Cada celda muestra tickets creados y, por separado, cuántos de esos tickets siguen abiertos actualmente.
- Se identifica la franja de mayor creación y la franja con más tickets abiertos.

Los períodos de semana comienzan el lunes. El plugin utiliza la fecha de creación de GLPI y respeta las restricciones de entidades del usuario conectado.

## Seguridad y rendimiento
- Solo lectura sobre `glpi_tickets`; no modifica tickets ni tablas del núcleo.
- Requiere permiso nativo de lectura de tickets.
- Las consultas aplican la restricción de entidades de GLPI.
- Se limita cada consulta al período seleccionado.
- No instala tareas programadas ni procesos externos.

## Desarrollo
Todo el desarrollo se realiza directamente en la rama `main`.
