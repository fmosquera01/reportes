# Reportes para GLPI

Plugin independiente para GLPI 11 orientado al análisis de la demanda de soporte y la identificación de franjas horarias de mayor creación de tickets.

## Identificación
- Repositorio: `fmosquera01/reportes`
- Identificador técnico: `reportes`
- Carpeta de instalación: `reportes`
- Nombre visible: `Reportes`

## Compatibilidad
- GLPI 11.0.x
- PHP 8.2 o superior
- MariaDB/MySQL compatible con GLPI

## Instalación
1. Copiar la carpeta `reportes` en `GLPI/plugins/` o `GLPI/marketplace/`.
2. Desde **Configuración > Plugins**, actualizar la lista, instalar y habilitar **Reportes**.
3. Abrir **Herramientas > Reportes**.

## Panel de demanda de tickets
Por defecto, el tablero analiza los últimos 30 días y presenta:
- **Demanda por hora:** 24 intervalos, de 00:00 a 23:00. Es la vista principal para identificar las horas de mayor creación.
- **Mapa de calor día/hora:** cruza lunes-domingo con las 24 horas para descubrir patrones recurrentes.
- **Demanda por día de semana:** compara lunes a domingo.
- **Tendencia por fecha:** compara cada día del rango.
- **Tendencia por mes:** compara los meses incluidos en el rango.

Filtros disponibles:
- Fecha inicial y final (rango máximo de cinco años).
- Entidad y opción para incluir sus subentidades.
- Ubicación.

Indicadores:
- Total de tickets creados.
- Tickets de ese conjunto que continúan abiertos actualmente.
- Porcentaje de abiertos.
- Intervalo de mayor creación y mayor concentración de abiertos.

Los estados 5 y 6 (resuelto y cerrado) no se consideran abiertos. Los abiertos se cuentan dentro del mismo conjunto de tickets creados en el rango, no como un histórico del backlog.

## Seguridad y rendimiento
- Solo lectura sobre `glpi_tickets`; no modifica tickets ni tablas del núcleo.
- Requiere permiso nativo de lectura de tickets.
- Respeta las entidades accesibles del usuario conectado, incluso al aplicar filtros.
- Usa el Query Builder de GLPI; no ejecuta consultas SQL directas.
- No instala tareas programadas ni procesos externos.

## Desarrollo
Todo el desarrollo se realiza directamente en la rama `main`.
