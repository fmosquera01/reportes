<?php
declare(strict_types=1);

use GlpiPlugin\Reportes\StatisticsService;

include('../../../inc/includes.php');

Session::checkLoginUser();
Session::checkRight('ticket', READ);

Html::header(__('Demanda de Tickets', 'reportes'), $_SERVER['PHP_SELF'], 'tools');

$today = new DateTimeImmutable('today');
$defaultFrom = $today->modify('-29 days')->format('Y-m-d');
$from = (string) ($_GET['from'] ?? $defaultFrom);
$to = (string) ($_GET['to'] ?? $today->format('Y-m-d'));
$groupBy = (string) ($_GET['group_by'] ?? 'hour');
$entityId = max(0, (int) ($_GET['entity_id'] ?? 0));
$includeChildren = array_key_exists('entity_id', $_GET)
    ? (isset($_GET['include_children']) && (string) $_GET['include_children'] === '1')
    : true;
$locationId = max(0, (int) ($_GET['location_id'] ?? 0));

$groups = [
    'hour' => 'Demanda por hora',
    'heatmap' => 'Mapa de calor: día y hora',
    'weekday' => 'Demanda por día de semana',
    'date' => 'Tendencia por fecha',
    'month' => 'Tendencia por mes',
];

$service = new StatisticsService();
$error = null;
try {
    $stats = $service->getStatistics($from, $to, $groupBy, $entityId, $includeChildren, $locationId);
} catch (Throwable $e) {
    $error = $e->getMessage();
    $stats = null;
}

$groupBy = $stats['group_by'] ?? (isset($groups[$groupBy]) ? $groupBy : 'hour');
$maxCreated = 0;
if ($stats !== null) {
    if ($groupBy === 'heatmap') {
        foreach ($stats['rows'] as $row) {
            foreach ($row['hours'] as $value) {
                $maxCreated = max($maxCreated, $value['created']);
            }
        }
    } else {
        foreach ($stats['rows'] as $row) {
            $maxCreated = max($maxCreated, $row['created']);
        }
    }
}

function reportes_h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<style>
.rpt-wrap{max-width:1500px;margin:1.2rem auto;padding:0 1rem}
.rpt-muted{color:var(--tblr-secondary,#667085)}
.rpt-filters,.rpt-kpi,.rpt-panel{background:var(--tblr-bg-surface,#fff);border:1px solid var(--tblr-border-color,#dce1e7);border-radius:9px}
.rpt-filters{display:flex;flex-wrap:wrap;align-items:end;gap:1rem;padding:1rem;margin:1rem 0}
.rpt-field{display:flex;flex-direction:column;gap:.35rem;min-width:175px;flex:1}
.rpt-field label{font-size:.82rem;font-weight:600}
.rpt-field select{width:100%}
.rpt-check{display:flex;align-items:center;gap:.45rem;padding:.55rem 0;font-size:.85rem}
.rpt-tabs{display:flex;flex-wrap:wrap;gap:.4rem;margin:1rem 0}
.rpt-tabs button{border:1px solid var(--tblr-border-color,#dce1e7);background:var(--tblr-bg-surface,#fff);border-radius:7px;padding:.55rem .8rem}
.rpt-tabs button.active{background:var(--tblr-primary,#206bc4);border-color:var(--tblr-primary,#206bc4);color:white}
.rpt-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:.8rem;margin:1rem 0}
.rpt-kpi{padding:1rem}
.rpt-kpi small{display:block;color:var(--tblr-secondary,#667085);font-weight:600}
.rpt-kpi strong{display:block;font-size:1.7rem;line-height:1.35;margin:.2rem 0}
.rpt-kpi span{font-size:.84rem;color:var(--tblr-secondary,#667085)}
.rpt-panel{padding:1rem;margin:1rem 0}
.rpt-panel h3{font-size:1rem;margin:0 0 .25rem}
.rpt-bars{height:290px;display:flex;align-items:stretch;gap:5px;padding:1rem .25rem .2rem;border-bottom:1px solid var(--tblr-border-color,#dce1e7);overflow-x:auto}
.rpt-bar-item{min-width:24px;flex:1;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;gap:.35rem}
.rpt-bar-value{font-size:.68rem;color:var(--tblr-secondary,#667085);white-space:nowrap}
.rpt-bar-track{height:220px;width:100%;display:flex;align-items:flex-end;background:var(--tblr-bg-surface-secondary,#f1f4f9);border-radius:4px 4px 0 0;overflow:hidden}
.rpt-bar{width:100%;min-height:0;background:var(--tblr-primary,#206bc4);border-radius:4px 4px 0 0}
.rpt-bar-label{font-size:.68rem;color:var(--tblr-secondary,#667085);white-space:nowrap}
.rpt-table-wrap{overflow-x:auto}
.rpt-table{border-collapse:collapse;width:100%;font-size:.82rem}
.rpt-table th,.rpt-table td{padding:.55rem .65rem;border-bottom:1px solid var(--tblr-border-color,#e5e7eb);text-align:right}
.rpt-table th:first-child,.rpt-table td:first-child{text-align:left}
.rpt-table th{color:var(--tblr-secondary,#667085);font-weight:600}
.rpt-heat{border-collapse:separate;border-spacing:2px;width:100%;min-width:850px;table-layout:fixed}
.rpt-heat th{font-size:.7rem;color:var(--tblr-secondary,#667085);padding:.3rem .05rem}
.rpt-heat th:first-child{width:85px;text-align:left}
.rpt-heat td{padding:0;text-align:center}
.rpt-heat-cell{padding:.45rem .05rem;border-radius:3px;font-size:.7rem;background:color-mix(in srgb,var(--tblr-primary,#206bc4) calc(var(--heat,0)*1%),var(--tblr-bg-surface-secondary,#f1f4f9))}
.rpt-note{font-size:.82rem;color:var(--tblr-secondary,#667085);margin-top:.8rem}
@media(max-width:700px){.rpt-wrap{padding:0 .5rem}.rpt-field{flex:1 1 100%}.rpt-kpis{grid-template-columns:1fr 1fr}.rpt-kpi strong{font-size:1.3rem}}
</style>

<div class="rpt-wrap">
    <h2 class="h3 mb-1">Demanda de Tickets</h2>
    <p class="rpt-muted mb-2">Identifique las horas de mayor carga de soporte, los patrones semanales y los tickets que permanecen abiertos.</p>

    <form class="rpt-filters" method="get">
        <div class="rpt-field">
            <label for="rpt-from">Desde</label>
            <input class="form-control" type="date" id="rpt-from" name="from" value="<?= reportes_h($from) ?>" required>
        </div>
        <div class="rpt-field">
            <label for="rpt-to">Hasta</label>
            <input class="form-control" type="date" id="rpt-to" name="to" value="<?= reportes_h($to) ?>" max="<?= reportes_h($today->format('Y-m-d')) ?>" required>
        </div>
        <div class="rpt-field">
            <label for="rpt-group">Análisis</label>
            <select class="form-select" id="rpt-group" name="group_by">
                <?php foreach ($groups as $key => $label): ?>
                    <option value="<?= reportes_h($key) ?>" <?= $groupBy === $key ? 'selected' : '' ?>><?= reportes_h($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="rpt-field">
            <label>Entidad</label>
            <?php Dropdown::show('Entity', [
                'name' => 'entity_id',
                'value' => $entityId > 0 ? $entityId : -1,
                'emptylabel' => 'Todas las entidades accesibles',
                'entity' => -1,
                'entity_sons' => false,
                'display' => true,
                'width' => '100%',
            ]); ?>
            <label class="rpt-check">
                <input type="checkbox" name="include_children" value="1" <?= $includeChildren ? 'checked' : '' ?>>
                Incluir subentidades
            </label>
        </div>
        <div class="rpt-field">
            <label>Ubicación</label>
            <?php Location::dropdown([
                'name' => 'location_id',
                'value' => $locationId > 0 ? $locationId : -1,
                'emptylabel' => 'Todas las ubicaciones',
                'entity' => -1,
                'display' => true,
                'width' => '100%',
            ]); ?>
        </div>
        <div>
            <button class="btn btn-primary" type="submit">Aplicar filtros</button>
        </div>
    </form>

    <?php if ($error !== null): ?>
        <div class="alert alert-danger"><?= reportes_h($error) ?></div>
    <?php elseif ($stats !== null): ?>
        <p class="rpt-muted">Período analizado: <strong><?= reportes_h(date('d/m/Y', strtotime($stats['from']))) ?> – <?= reportes_h(date('d/m/Y', strtotime($stats['to']))) ?></strong></p>

        <div class="rpt-kpis">
            <div class="rpt-kpi">
                <small>Tickets creados</small>
                <strong><?= number_format($stats['total_created']) ?></strong>
                <span>Volumen total del período</span>
            </div>
            <div class="rpt-kpi">
                <small>Continúan abiertos</small>
                <strong><?= number_format($stats['total_open']) ?></strong>
                <span><?= reportes_h($stats['open_percent']) ?>% de los tickets del período</span>
            </div>
            <div class="rpt-kpi">
                <small>Mayor demanda</small>
                <strong><?= reportes_h($stats['peak']['label'] ?? 'Sin tickets') ?></strong>
                <span><?= number_format((int) ($stats['peak']['created'] ?? 0)) ?> tickets creados</span>
            </div>
            <div class="rpt-kpi">
                <small>Mayor concentración de abiertos</small>
                <strong><?= reportes_h($stats['peak_open']['label'] ?? 'Sin tickets') ?></strong>
                <span><?= number_format((int) ($stats['peak_open']['open'] ?? 0)) ?> continúan abiertos</span>
            </div>
        </div>

        <?php if ($groupBy === 'heatmap'): ?>
            <section class="rpt-panel">
                <h3>Mapa de calor: día de semana y hora</h3>
                <p class="rpt-muted">La intensidad indica la cantidad de tickets creados. Cada celda muestra creados / abiertos actualmente.</p>
                <div class="rpt-table-wrap">
                    <table class="rpt-heat">
                        <thead><tr><th>Día</th><?php for ($h = 0; $h < 24; $h++): ?><th><?= sprintf('%02d', $h) ?></th><?php endfor; ?></tr></thead>
                        <tbody>
                        <?php foreach ($stats['rows'] as $row): ?>
                            <tr>
                                <th><?= reportes_h($row['label']) ?></th>
                                <?php foreach ($row['hours'] as $value):
                                    $intensity = $maxCreated > 0 ? (int) round(($value['created'] / $maxCreated) * 90) : 0;
                                ?>
                                    <td><div class="rpt-heat-cell" style="--heat:<?= $intensity ?>" title="<?= $value['created'] ?> creados; <?= $value['open'] ?> abiertos"><?= $value['created'] ?><br><small>A: <?= $value['open'] ?></small></div></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php else: ?>
            <section class="rpt-panel">
                <h3><?= reportes_h($groups[$groupBy]) ?></h3>
                <p class="rpt-muted">Tickets creados por intervalo. La tabla inferior detalla cuántos continúan abiertos.</p>
                <div class="rpt-bars" role="img" aria-label="Gráfica de tickets creados por intervalo">
                    <?php foreach ($stats['rows'] as $row):
                        $height = $maxCreated > 0 ? ($row['created'] / $maxCreated) * 100 : 0;
                    ?>
                        <div class="rpt-bar-item" title="<?= reportes_h($row['label']) ?>: <?= $row['created'] ?> creados; <?= $row['open'] ?> abiertos">
                            <span class="rpt-bar-value"><?= $row['created'] > 0 ? number_format($row['created']) : '' ?></span>
                            <div class="rpt-bar-track"><div class="rpt-bar" style="height:<?= round($height, 2) ?>%"></div></div>
                            <span class="rpt-bar-label"><?= reportes_h($row['label']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="rpt-table-wrap">
                    <table class="rpt-table">
                        <thead><tr><th>Intervalo</th><th>Tickets creados</th><th>Siguen abiertos</th><th>% abiertos</th></tr></thead>
                        <tbody>
                        <?php foreach ($stats['rows'] as $row): ?>
                            <tr>
                                <td><?= reportes_h($row['label']) ?></td>
                                <td><?= number_format($row['created']) ?></td>
                                <td><?= number_format($row['open']) ?></td>
                                <td><?= $row['created'] > 0 ? number_format(($row['open'] / $row['created']) * 100, 1) . '%' : '—' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>

        <p class="rpt-note">Los tickets abiertos son los mismos tickets creados dentro del período y que actualmente no están resueltos ni cerrados. La hora se calcula con la fecha de creación almacenada por GLPI. El análisis respeta las entidades accesibles del usuario; el filtro de entidad puede incluir sus subentidades.</p>
    <?php endif; ?>
</div>

<?php Html::footer(); ?>
