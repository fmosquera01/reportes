# Estadísticas de Tickets para GLPI

Plugin independiente para GLPI 11 que analiza la hora y los períodos de mayor creación de tickets, comparando tickets creados con los que permanecen abiertos.

## Compatibilidad
- GLPI 11.0.x
- PHP 8.2 o superior
- MariaDB/MySQL compatible con GLPI

## Instalación
1. Copiar la carpeta `estadisticastickets` en `GLPI/plugins/`.
2. Desde GLPI, abrir **Configuración > Plugins**.
3. Instalar y habilitar **Estadísticas de Tickets**.
4. Abrir **Herramientas > Estadísticas de Tickets**.

## Análisis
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
Repositorio: https://github.com/fmosquera01/reportes
