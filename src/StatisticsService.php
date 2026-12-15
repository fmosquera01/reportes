<?php
declare(strict_types=1);

namespace GlpiPlugin\Reportes;

/**
 * Estadísticas agregadas de tickets. Todas las consultas son de solo lectura.
 */
final class StatisticsService
{
    private const GROUPS = ['hour', 'heatmap', 'weekday', 'date', 'month'];

    /**
     * Analiza un rango inclusivo de fechas.
     *
     * @return array<string, mixed>
     */
    public function getStatistics(
        string $from,
        string $to,
        string $groupBy = 'hour',
        int $entityId = 0,
        bool $includeChildren = true,
        int $locationId = 0
    ): array {
        global $DB;

        $fromDate = $this->parseDate($from);
        $toDate = $this->parseDate($to);
        $today = new \DateTimeImmutable('today');

        if ($fromDate === null || $toDate === null || $fromDate > $toDate || $toDate > $today) {
            throw new \InvalidArgumentException('Seleccione un rango de fechas válido, sin fechas futuras.');
        }

        // Evita consultas excesivamente amplias en los informes agrupados por fecha.
        if ($fromDate->diff($toDate)->days > 1825) {
            throw new \InvalidArgumentException('El rango máximo permitido es de cinco años.');
        }

        if (!in_array($groupBy, self::GROUPS, true)) {
            $groupBy = 'hour';
        }

        $start = $fromDate->format('Y-m-d');
        $endExclusive = $toDate->modify('+1 day')->format('Y-m-d');
        $where = [
            'glpi_tickets.is_deleted' => 0,
            ['glpi_tickets.date_creation' => ['>=', $start . ' 00:00:00']],
            ['glpi_tickets.date_creation' => ['<', $endExclusive . ' 00:00:00']],
        ];

        // La restricción de la sesión siempre se aplica, incluso si se elige una entidad.
        $entityAccessCriteria = getEntitiesRestrictCriteria('glpi_tickets');
        if ($entityId <= 0) {
            $where += $entityAccessCriteria;
        }

        if ($entityId > 0) {
            $allowedEntity = $DB->request([
                'SELECT' => 'id',
                'FROM'   => 'glpi_entities',
                'WHERE'  => ['id' => $entityId] + getEntitiesRestrictCriteria('glpi_entities', 'id'),
                'LIMIT'  => 1,
            ]);
            if (count($allowedEntity) === 0) {
                throw new \RuntimeException('La entidad seleccionada no está disponible para su usuario.');
            }

            $entityIds = [$entityId];
            if ($includeChildren) {
                $entityIds = array_values(array_unique(array_merge(
                    $entityIds,
                    getSonsOf('glpi_entities', $entityId)
                )));
            }
            // Se combinan ambas restricciones como condiciones AND independientes.
            // Así el filtro seleccionado nunca reemplaza los permisos de la sesión.
            $where['AND'] = [
                $entityAccessCriteria,
                ['glpi_tickets.entities_id' => $entityIds],
            ];
        }

        if ($locationId > 0) {
            $where['glpi_tickets.locations_id'] = $locationId;
        }

        $select = [];
        $groupByFields = [];
        switch ($groupBy) {
            case 'heatmap':
                $select[] = new \QueryExpression('WEEKDAY(glpi_tickets.date_creation) AS row_key');
                $select[] = new \QueryExpression('HOUR(glpi_tickets.date_creation) AS hour_key');
                $groupByFields = ['row_key', 'hour_key'];
                break;
            case 'weekday':
                $select[] = new \QueryExpression('WEEKDAY(glpi_tickets.date_creation) AS bucket');
                $groupByFields = ['bucket'];
                break;
            case 'date':
                $select[] = new \QueryExpression('DATE(glpi_tickets.date_creation) AS bucket');
                $groupByFields = ['bucket'];
                break;
            case 'month':
                $select[] = new \QueryExpression("DATE_FORMAT(glpi_tickets.date_creation, '%Y-%m') AS bucket");
                $groupByFields = ['bucket'];
                break;
            case 'hour':
            default:
                $select[] = new \QueryExpression('HOUR(glpi_tickets.date_creation) AS bucket');
                $groupByFields = ['bucket'];
                break;
        }

        $select[] = new \QueryExpression('COUNT(*) AS created_count');
        $select[] = new \QueryExpression(
            'SUM(CASE WHEN glpi_tickets.status NOT IN (5, 6) THEN 1 ELSE 0 END) AS open_count'
        );

        $iterator = $DB->request([
            'SELECT'  => $select,
            'FROM'    => 'glpi_tickets',
            'WHERE'   => $where,
            'GROUPBY' => $groupByFields,
            'ORDER'   => $groupByFields,
        ]);

        $buckets = [];
        $totalCreated = 0;
        $totalOpen = 0;
        foreach ($iterator as $record) {
            $created = (int) $record['created_count'];
            $open = (int) $record['open_count'];
            $totalCreated += $created;
            $totalOpen += $open;

            if ($groupBy === 'heatmap') {
                $row = (int) $record['row_key'];
                $hour = (int) $record['hour_key'];
                $buckets[$row][$hour] = ['created' => $created, 'open' => $open];
            } else {
                $key = (string) $record['bucket'];
                $buckets[$key] = ['created' => $created, 'open' => $open];
            }
        }

        $rows = [];
        if ($groupBy === 'hour') {
            for ($hour = 0; $hour < 24; $hour++) {
                $rows[] = [
                    'key' => $hour,
                    'label' => sprintf('%02d:00', $hour),
                    'created' => $buckets[(string) $hour]['created'] ?? 0,
                    'open' => $buckets[(string) $hour]['open'] ?? 0,
                ];
            }
        } elseif ($groupBy === 'heatmap') {
            $weekdays = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
            for ($day = 0; $day < 7; $day++) {
                $hours = [];
                for ($hour = 0; $hour < 24; $hour++) {
                    $hours[] = $buckets[$day][$hour] ?? ['created' => 0, 'open' => 0];
                }
                $rows[] = ['label' => $weekdays[$day], 'hours' => $hours];
            }
        } elseif ($groupBy === 'weekday') {
            $weekdays = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
            for ($day = 0; $day < 7; $day++) {
                $value = $buckets[(string) $day] ?? ['created' => 0, 'open' => 0];
                $rows[] = ['key' => $day, 'label' => $weekdays[$day], 'created' => $value['created'], 'open' => $value['open']];
            }
        } else {
            foreach ($buckets as $key => $value) {
                $label = $groupBy === 'month'
                    ? (new \DateTimeImmutable($key . '-01'))->format('m/Y')
                    : (new \DateTimeImmutable($key))->format('d/m/Y');
                $rows[] = ['key' => $key, 'label' => $label, 'created' => $value['created'], 'open' => $value['open']];
            }
        }

        $peak = null;
        $peakOpen = null;
        if ($groupBy === 'heatmap') {
            foreach ($rows as $dayIndex => $row) {
                foreach ($row['hours'] as $hour => $value) {
                    if ($peak === null || $value['created'] > $peak['created']) {
                        $peak = ['label' => $row['label'] . ' ' . sprintf('%02d:00', $hour), 'created' => $value['created']];
                    }
                    if ($peakOpen === null || $value['open'] > $peakOpen['open']) {
                        $peakOpen = ['label' => $row['label'] . ' ' . sprintf('%02d:00', $hour), 'open' => $value['open']];
                    }
                }
            }
        } else {
            foreach ($rows as $row) {
                if ($peak === null || $row['created'] > $peak['created']) {
                    $peak = ['label' => $row['label'], 'created' => $row['created']];
                }
                if ($peakOpen === null || $row['open'] > $peakOpen['open']) {
                    $peakOpen = ['label' => $row['label'], 'open' => $row['open']];
                }
            }
        }

        if ($totalCreated === 0) {
            $peak = null;
            $peakOpen = null;
        }

        return [
            'from' => $start,
            'to' => $toDate->format('Y-m-d'),
            'group_by' => $groupBy,
            'rows' => $rows,
            'total_created' => $totalCreated,
            'total_open' => $totalOpen,
            'open_percent' => $totalCreated > 0 ? round(($totalOpen / $totalCreated) * 100, 1) : 0,
            'peak' => $peak,
            'peak_open' => $peakOpen,
        ];
    }

    private function parseDate(string $value): ?\DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();
        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return null;
        }
        return $date;
    }
}
