<?php
declare(strict_types=1);

/**
 * Estadísticas de Tickets - Songa IT.
 * Plugin independiente para GLPI 11.
 */
define('PLUGIN_ESTADISTICASTICKETS_VERSION', '1.0.0');

require_once __DIR__ . '/src/StatisticsMenu.php';
require_once __DIR__ . '/src/StatisticsService.php';

function plugin_init_estadisticastickets(): void
{
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS['csrf_compliant']['estadisticastickets'] = true;

    $PLUGIN_HOOKS['menu_toadd']['estadisticastickets'] = [
        'tools' => \GlpiPlugin\Estadisticastickets\StatisticsMenu::class,
    ];

    Plugin::registerClass(\GlpiPlugin\Estadisticastickets\StatisticsMenu::class);
}

function plugin_version_estadisticastickets(): array
{
    return [
        'name'         => 'Estadísticas de Tickets',
        'version'      => PLUGIN_ESTADISTICASTICKETS_VERSION,
        'author'       => 'Songa - Infraestructura IT',
        'license'      => 'Proprietary',
        'homepage'     => 'https://github.com/fmosquera01/reportes',
        'requirements' => [
            'glpi' => [
                'min' => '11.0.0',
                'max' => '11.99.99',
            ],
            'php' => [
                'min' => '8.2.0',
            ],
        ],
    ];
}

function plugin_estadisticastickets_check_prerequisites(): bool
{
    if (!defined('GLPI_VERSION')) {
        return false;
    }

    return version_compare(GLPI_VERSION, '11.0.0', '>=')
        && version_compare(GLPI_VERSION, '12.0.0', '<');
}

function plugin_estadisticastickets_check_config($verbose = false): bool
{
    return true;
}
