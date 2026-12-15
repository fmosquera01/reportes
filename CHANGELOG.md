# Historial de cambios

## 1.0.1
- Corregida la restricción de entidades en las estadísticas: los tickets ya no generan una condición sobre la columna inexistente `glpi_tickets.is_recursive`.
- Se mantiene el filtrado por las entidades accesibles para el usuario conectado.

## 1.0.0
- Primera versión del plugin Reportes para GLPI 11.
- Identificador técnico y carpeta del plugin: `reportes`.
- Panel de análisis por hora para día, semana, mes y año.
- Comparación entre tickets creados y tickets que permanecen abiertos.
- Restricción de resultados según entidades accesibles por el usuario.
- Consultas de solo lectura sobre la tabla nativa de tickets.
