<?php
declare(strict_types=1);

/**
 * No se crean tablas: el plugin consulta glpi_tickets en modo de solo lectura.
 */
function plugin_reportes_install(): bool
{
    return true;
}

function plugin_reportes_uninstall(): bool
{
    // No hay datos propios que eliminar.
    return true;
}
