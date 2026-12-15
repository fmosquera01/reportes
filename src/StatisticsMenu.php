<?php
declare(strict_types=1);

namespace GlpiPlugin\\Reportes;

use CommonGLPI;

/**
 * Entrada nativa en Herramientas.
 */
final class StatisticsMenu extends CommonGLPI
{
    public static function getTypeName($nb = 0): string
    {
        return __('Reportes', 'reportes');
    }

    public static function getMenuName($nb = 0): string
    {
        return self::getTypeName();
    }

    public static function getMenuContent(): array
    {
        return [
            'title' => self::getMenuName(),
            'page'  => '/plugins/reportes/front/dashboard.php',
            'icon'  => 'ti ti-chart-bar',
        ];
    }
}
