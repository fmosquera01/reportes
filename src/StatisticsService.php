<?php
declare(strict_types=1);

namespace GlpiPlugin\Estadisticastickets;

/**
 * Consulta agregada de tickets. No realiza escrituras.
 */
final class StatisticsService
{
    private const PERIODS = ['day', 'week', 'month', 'year'];

    /**
     * Devuelve las fechas inclusivas/exclusivas del período solicitado.
     *
     * @return array{start: string, end: string, label: string, reference: string}
     */
    public function resolvePeriod(string $period, string $reference): array
    {
        if (!in_array($period, self::PERIODS, true)) {
            $period = 'day';
        }

        $today = new \DateTimeImmutable('today');
        try {
            if ($period === 'year') {
                $year = preg_match('/^\d{4}$/', $reference) ? (int) $reference : (int) $today->format('Y');
                if ($year < 2003 || $year > (int) $today->format('Y') + 1) {
                    $year = (int) $today->format('Y');
                }
                $start = new \DateTimeImmutable(sprintf('%04d-01-01', $year));
                $end = $start->modify('+1 year');
                $normalized = (string) $year;
                $label = (string) $year;
            } elseif ($period === 'month') {
                $normalized = preg_match('/^\d{4}-\d{2}$/', $reference) ? $reference : $today->format('Y-m');
                $start = new \DateTimeImmutable($normalized . '-01');
                $end = $start->modify('+1 month');
                $label = $start->format('F Y');
            } elseif ($period === 'week') {
                $candidate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $reference)
                    ? new \DateTimeImmutable($reference)
                    : $today;
                $start = $candidate->modify('monday this week')->setTime(0, 0);
                $end = $start->modify('+1 week');
                $normalized = $candidate->format('Y-m-d');
                $label = $start->format('d/m/Y') . ' – ' . $end->modify('-1 day')->format('d/m/Y');
            } else {
                $normalized = preg_match('/^\d{4}-\d{2}-\d{2}$/', $reference)
                    ? $reference
                    : $today->format('Y-m-d');
                $start = new \DateTimeImmutable($normalized);
                $start = $start->setTime(0, 0);
                $end = $start->modify('+1 day');
                $label = $start->format('d/m/Y');
            }
        } catch (\Throwable $e) {
            $start = $today;
            $end = $today->modify('+1 day');
            $normalized = $today->format('Y-m-d');
            $label = $today->format('d/m/Y');
            $period = 'day';
        }

        return [
            'start' => $start->format('Y-m-d'),
            'end' => $end->format('Y-m-d'),
            'label' => $label,
            'reference' => $normalized,
        ];
    }

    /**
     * @return array{period: string, period_info: array, rows: array<int, array<int, array{created: int, open: int}>>, total_created: int, total_open: int, peak_created: array|null, peak_open: array|null}
     */
    public function getStatistics(string $period, string $reference): array
    {
        global $DB;

        $period = in_array($period, self::PERIODS, true) ? $period : 'day';
        $info = $this->resolvePeriod($period, $reference);

        $rowCount = match ($period) {
            'day' => 1,
            'week' => 7,
            'month' => (int) (new \DateTimeImmutable($info['start']))->format('t'),
            'year' => 12,
        };

        $rows = [];
        for ($a = 0; $a < $rowCount; $a++) {
            $rows[$a] = [];
            for ($hour = 0; $hour < 24; $hour++) {
                $rows[$a][$hour] = ['created' => 0, 'open' => 0];
            }
        }

        $slotA = match ($period) {
            'day' => '0',
            'week' => 'WEEKDAY(date_creation)',
            'month' => 'DAYOFMONTH(date_creation) - 1',
            'year' => 'MONTH(date_creation) - 1',
        };

        $entityRestriction = getEntitiesRestrictRequest('WHERE', 'glpi_tickets', '', '', true);
        $start = $DB->escape($info['start'] . ' 00:00:00');
        $end = $DB->escape($info['end'] . ' 00:00:00');

        $sql = "SELECT
                    {$slotA} AS slot_a,
                    HOUR(date_creation) AS slot_b,
                    COUNT(*) AS created_count,
                    SUM(CASE WHEN status NOT IN ('solved', 'closed') THEN 1 ELSE 0 END) AS open_count
                FROM glpi_tickets
                {$entityRestriction}
                AND is_deleted = 0
                AND date_creation >= '{$start}'
                AND date_creation < '{$end}'
                GROUP BY slot_a, slot_b
                ORDER BY slot_a, slot_b";

        $result = $DB->query($sql);
        if ($result === false) {
            throw new \RuntimeException('No fue posible consultar las estadísticas de tickets.');
        }

        $totalCreated = 0;
        $totalOpen = 0;
        while ($record = $DB->fetchAssoc($result)) {
            $a = (int) $record['slot_a'];
            $hour = (int) $record['slot_b'];
            if (!isset($rows[$a][$hour])) {
                continue;
            }

            $created = (int) $record['created_count'];
            $open = (int) $record['open_count'];
            $rows[$a][$hour] = ['created' => $created, 'open' => $open];
            $totalCreated += $created;
            $totalOpen += $open;
        }

        $peakCreated = null;
        $peakOpen = null;
        foreach ($rows as $a => $hours) {
            foreach ($hours as $hour => $counts) {
                if ($peakCreated === null || $counts['created'] > $peakCreated['count']) {
                    $peakCreated = ['row' => $a, 'hour' => $hour, 'count' => $counts['created']];
                }
                if ($peakOpen === null || $counts['open'] > $peakOpen['count']) {
                    $peakOpen = ['row' => $a, 'hour' => $hour, 'count' => $counts['open']];
                }
            }
        }

        return [
            'period' => $period,
            'period_info' => $info,
            'rows' => $rows,
            'total_created' => $totalCreated,
            'total_open' => $totalOpen,
            'peak_created' => $peakCreated,
            'peak_open' => $peakOpen,
        ];
    }

    public static function rowLabel(string $period, int $index, string $start): string
    {
        return match ($period) {
            'day' => 'Todo el día',
            'week' => ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'][$index] ?? '',
            'month' => (new \DateTimeImmutable($start))->modify('+' . $index . ' days')->format('d/m'),
            'year' => ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'][$index] ?? '',
        };
    }

    public static function peakLabel(string $period, ?array $peak, string $start): string
    {
        if ($peak === null || (int) $peak['count'] === 0) {
            return 'Sin tickets';
        }

        $hour = sprintf('%02d:00', (int) $peak['hour']);
        if ($period === 'day') {
            return $hour;
        }

        return self::rowLabel($period, (int) $peak['row'], $start) . ' · ' . $hour;
    }
}
