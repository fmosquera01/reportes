<?php
declare(strict_types=1);

namespace GlpiPlugin\Estadisticastickets;

use CommonGLPI;

/**
 * Entrada nativa en Herramientas.
 */
final class StatisticsMenu extends CommonGLPI
{
    public static function getTypeName($nb = 0): string
    {
        return __('Estadísticas de Tickets', 'estadisticastickets');
    }

    public static function getMenuName($nb = 0): string
    {
        return self::getTypeName();
    }

    public static function getMenuContent(): array
    {
        return [
            'title' => self::getMenuName(),
            'page'  => '/plugins/estadisticastickets/front/dashboard.php',
            'icon'  => 'ti ti-chart-bar',
        ];
    }
}
