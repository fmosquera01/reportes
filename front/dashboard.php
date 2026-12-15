<?php
declare(strict_types=1);

use GlpiPlugin\Estadisticastickets\StatisticsService;

include('../../../inc/includes.php');

Session::checkLoginUser();
Session::checkRight('ticket', READ);

Html::header(__('Estadísticas de Tickets', 'estadisticastickets'), $_SERVER['PHP_SELF'], 'tools');

$period = (string) ($_GET['period'] ?? 'day');
$reference = (string) ($_GET['reference'] ?? date('Y-m-d'));
$service = new StatisticsService();
$error = null;
try {
    $stats = $service->getStatistics($period, $reference);
} catch (Throwable $e) {
    $error = $e->getMessage();
    $stats = null;
}

$period = $stats['period'] ?? (in_array($period, ['day', 'week', 'month', 'year'], true) ? $period : 'day');
$info = $stats['period_info'] ?? ['start' => date('Y-m-d'), 'label' => ''];
$maxCreated = 0;
$maxOpen = 0;
if ($stats !== null) {
    foreach ($stats['rows'] as $hours) {
        foreach ($hours as $counts) {
            $maxCreated = max($maxCreated, $counts['created']);
            $maxOpen = max($maxOpen, $counts['open']);
        }
    }
}

$periodLabels = [
    'day' => 'Día',
    'week' => 'Semana',
    'month' => 'Mes',
    'year' => 'Año',
];
$inputType = $period === 'month' ? 'month' : ($period === 'year' ? 'number' : 'date');
$inputValue = $period === 'month'
    ? substr($info['start'], 0, 7)
    : ($period === 'year' ? substr($info['start'], 0, 4) : $info['start']);
?>
<style>
.et-wrap{max-width:1500px;margin:1.2rem auto;padding:0 1rem}
.et-intro{color:var(--tblr-secondary,#667085);margin:.25rem 0 1rem}
.et-filters{display:flex;flex-wrap:wrap;align-items:end;gap:.8rem;padding:1rem;background:var(--tblr-bg-surface,#fff);border:1px solid var(--tblr-border-color,#dce1e7);border-radius:9px;margin-bottom:1rem}
.et-field{display:flex;flex-direction:column;gap:.3rem;min-width:170px}
.et-field label{font-size:.82rem;font-weight:600}
.et-tabs{display:flex;flex-wrap:wrap;gap:.45rem;margin-bottom:1rem}
.et-tabs a{padding:.48rem .85rem;border:1px solid var(--tblr-border-color,#dce1e7);border-radius:7px;text-decoration:none;color:var(--tblr-body-color,#243044)}
.et-tabs a.active{background:var(--tblr-primary,#206bc4);border-color:var(--tblr-primary,#206bc4);color:#fff}
.et-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:.8rem;margin-bottom:1rem}
.et-kpi{background:var(--tblr-bg-surface,#fff);border:1px solid var(--tblr-border-color,#dce1e7);border-radius:9px;padding:1rem}
.et-kpi small{display:block;color:var(--tblr-secondary,#667085);font-weight:600}
.et-kpi strong{display:block;font-size:1.7rem;line-height:1.3;margin:.2rem 0}
.et-kpi span{font-size:.86rem;color:var(--tblr-secondary,#667085)}
.et-panel{background:var(--tblr-bg-surface,#fff);border:1px solid var(--tblr-border-color,#dce1e7);border-radius:9px;padding:1rem;margin-bottom:1rem}
.et-panel h3{font-size:1rem;margin:0 0 .25rem}
.et-legend{display:flex;flex-wrap:wrap;gap:1rem;color:var(--tblr-secondary,#667085);font-size:.82rem;margin:.7rem 0}
.et-dot{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:.3rem}
.et-grid-wrap{overflow-x:auto}
.et-grid{border-collapse:separate;border-spacing:2px;width:100%;min-width:850px;table-layout:fixed}
.et-grid th{font-size:.72rem;color:var(--tblr-secondary,#667085);font-weight:600;text-align:center;padding:.35rem .1rem;white-space:nowrap}
.et-grid th:first-child{width:105px;text-align:left}
.et-grid td{padding:0;text-align:center}
.et-cell{min-height:42px;border-radius:4px;padding:.28rem .05rem;background:color-mix(in srgb,var(--tblr-primary,#206bc4) calc(var(--intensity,0)*1%),var(--tblr-bg-surface-secondary,#f1f4f9));}
.et-cell b{display:block;font-size:.78rem;line-height:1.1}
.et-cell small{display:block;font-size:.65rem;color:var(--tblr-secondary,#667085);line-height:1.2;margin-top:.12rem}
.et-cell.zero{background:var(--tblr-bg-surface-secondary,#f1f4f9);color:var(--tblr-secondary,#667085)}
.et-hours{font-size:.72rem;color:var(--tblr-secondary,#667085);white-space:nowrap}
.et-note{font-size:.83rem;color:var(--tblr-secondary,#667085);margin-top:.8rem}
@media(max-width:700px){.et-wrap{padding:0 .5rem}.et-filters{align-items:stretch}.et-field{flex:1 1 100%}.et-kpis{grid-template-columns:1fr 1fr}.et-kpi strong{font-size:1.3rem}}
</style>

<div class="et-wrap">
    <h2 class="h3 mb-1"><?= htmlspecialchars(__('Estadísticas de Tickets', 'estadisticastickets'), ENT_QUOTES, 'UTF-8') ?></h2>
    <p class="et-intro">Identifique cuándo se genera la mayor demanda de soporte y cuántos tickets de esas franjas continúan abiertos.</p>

    <nav class="et-tabs" aria-label="Período de análisis">
        <?php foreach ($periodLabels as $key => $label): ?>
            <a class="<?= $period === $key ? 'active' : '' ?>"
               href="<?= htmlspecialchars($CFG_GLPI['root_doc'] . '/plugins/estadisticastickets/front/dashboard.php?period=' . $key, ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <form class="et-filters" method="get">
        <input type="hidden" name="period" value="<?= htmlspecialchars($period, ENT_QUOTES, 'UTF-8') ?>">
        <div class="et-field">
            <label for="et-reference">Seleccionar <?= strtolower($periodLabels[$period]) ?></label>
            <input class="form-control" id="et-reference" name="reference"
                   type="<?= $inputType ?>"
                   value="<?= htmlspecialchars($inputValue, ENT_QUOTES, 'UTF-8') ?>"
                   <?= $period === 'year' ? 'min="2003" max="' . ((int) date('Y') + 1) . '"' : '' ?>
                   required>
        </div>
        <button class="btn btn-primary" type="submit">Consultar</button>
    </form>

    <?php if ($error !== null): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php elseif ($stats !== null): ?>
        <p class="text-muted mb-3">Período: <strong><?= htmlspecialchars($info['label'], ENT_QUOTES, 'UTF-8') ?></strong></p>

        <div class="et-kpis">
            <div class="et-kpi">
                <small>Tickets creados</small>
                <strong><?= number_format($stats['total_created']) ?></strong>
                <span>Hora pico: <?= htmlspecialchars(StatisticsService::peakLabel($period, $stats['peak_created'], $info['start']), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="et-kpi">
                <small>De esos, actualmente abiertos</small>
                <strong><?= number_format($stats['total_open']) ?></strong>
                <span>Mayor concentración: <?= htmlspecialchars(StatisticsService::peakLabel($period, $stats['peak_open'], $info['start']), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </div>

        <section class="et-panel">
            <h3>Distribución por <?= strtolower($periodLabels[$period]) ?> y hora</h3>
            <p class="et-intro mb-0">Cada celda muestra <strong>creados / abiertos actualmente</strong>. La intensidad del fondo representa la cantidad de tickets creados.</p>
            <div class="et-legend">
                <span><i class="et-dot" style="background:var(--tblr-primary,#206bc4)"></i>Tickets creados</span>
                <span><strong>A</strong> = abiertos actualmente</span>
            </div>
            <div class="et-grid-wrap">
                <table class="et-grid">
                    <thead>
                        <tr>
                            <th><?= $period === 'day' ? 'Indicador' : ($period === 'week' ? 'Día' : ($period === 'month' ? 'Día' : 'Mes')) ?></th>
                            <?php for ($h = 0; $h < 24; $h++): ?>
                                <th><?= sprintf('%02d', $h) ?></th>
                            <?php endfor; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stats['rows'] as $rowIndex => $hours): ?>
                            <tr>
                                <th><?= htmlspecialchars(StatisticsService::rowLabel($period, (int) $rowIndex, $info['start']), ENT_QUOTES, 'UTF-8') ?></th>
                                <?php foreach ($hours as $hour => $counts):
                                    $intensity = $maxCreated > 0 ? (int) round(($counts['created'] / $maxCreated) * 85) + 5 : 0;
                                    $zero = $counts['created'] === 0 && $counts['open'] === 0;
                                ?>
                                    <td>
                                        <div class="et-cell <?= $zero ? 'zero' : '' ?>"
                                             style="--intensity:<?= $intensity ?>"
                                             title="<?= sprintf('%s, %02d:00 — %d creados, %d abiertos', StatisticsService::rowLabel($period, (int) $rowIndex, $info['start']), $hour, $counts['created'], $counts['open']) ?>">
                                            <b><?= $counts['created'] ?></b>
                                            <small>A: <?= $counts['open'] ?></small>
                                        </div>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="et-note">La cifra de abiertos es una consulta del estado actual: tickets no resueltos ni cerrados, agrupados por su fecha y hora original de creación. No es un histórico de cuántos estaban abiertos en el pasado.</p>
        </section>
    <?php endif; ?>
</div>

<?php Html::footer(); ?>
