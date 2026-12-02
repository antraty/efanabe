<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/sekoly.php';
require_once __DIR__ . '/../../config/messaging.php';

$admin = $_SESSION['anarana'] ?? 'Admin';
$admin_id = (int)($_SESSION['id'] ?? 0);
$taom_courant = get_taom_pianarana($pdo);

$nb_mpianatra = 0;
$nb_mpampianatra = 0;
$nb_unread = 0;
$ecolage_paid = 0;
$ecolage_unpaid = 0;
$classes_data = [];
$attendance_series = [];
$agenda_types = [];

try {
    $s1 = $pdo->prepare("SELECT COUNT(*) FROM mpianatra WHERE taom_pianarana = ?");
    $s1->execute([$taom_courant]);
    $nb_mpianatra = (int)$s1->fetchColumn();
    $nb_mpampianatra = (int)$pdo->query("SELECT COUNT(*) FROM mpampianatra")->fetchColumn();
    if ($admin_id > 0) {
        $nb_unread = count_unread_messages($pdo, 'admin', $admin_id);
    }

    // Répartition des élèves par classe
    $sc = $pdo->prepare(
        "SELECT COALESCE(NULLIF(TRIM(kilasy), ''), 'Non classé') AS kilasy, COUNT(*) AS total
         FROM mpianatra
         WHERE taom_pianarana = ?
         GROUP BY COALESCE(NULLIF(TRIM(kilasy), ''), 'Non classé')
         ORDER BY total DESC, kilasy ASC
         LIMIT 10"
    );
    $sc->execute([$taom_courant]);
    $classes_data = $sc->fetchAll(PDO::FETCH_ASSOC);

    // Statut écolage global
    $se = $pdo->query(
        "SELECT
            SUM(CASE WHEN efa_voaloa = 1 THEN 1 ELSE 0 END) AS paid_cnt,
            SUM(CASE WHEN efa_voaloa = 0 THEN 1 ELSE 0 END) AS unpaid_cnt
         FROM ecolage"
    )->fetch(PDO::FETCH_ASSOC);
    $ecolage_paid = (int)($se['paid_cnt'] ?? 0);
    $ecolage_unpaid = (int)($se['unpaid_cnt'] ?? 0);

    // Absences et retards sur les 6 derniers mois
    $sa = $pdo->query(
        "SELECT DATE_FORMAT(daty, '%Y-%m') AS mois,
                SUM(CASE WHEN karazana = 'Absence' THEN 1 ELSE 0 END) AS abs_cnt,
                SUM(CASE WHEN karazana = 'Retard' THEN 1 ELSE 0 END) AS ret_cnt
         FROM fahatarana_tsy_fahatongavana
         WHERE daty IS NOT NULL
         GROUP BY DATE_FORMAT(daty, '%Y-%m')
         ORDER BY mois DESC
         LIMIT 6"
    )->fetchAll(PDO::FETCH_ASSOC);
    $attendance_series = array_reverse($sa);

    // Répartition des événements agenda par type
    $sf = $pdo->prepare(
        "SELECT COALESCE(NULLIF(TRIM(karazana), ''), 'Fampianarana') AS karazana, COUNT(*) AS total
         FROM fandaharana
         WHERE COALESCE(taom_pianarana, ?) = ?
         GROUP BY COALESCE(NULLIF(TRIM(karazana), ''), 'Fampianarana')
         ORDER BY total DESC"
    );
    $sf->execute([$taom_courant, $taom_courant]);
    $agenda_types = $sf->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

$ecolage_total = $ecolage_paid + $ecolage_unpaid;
$ecolage_rate = $ecolage_total > 0 ? round(($ecolage_paid / $ecolage_total) * 100) : 0;

$chartPayload = [
    'classes' => [
        'labels' => array_column($classes_data, 'kilasy'),
        'values' => array_map('intval', array_column($classes_data, 'total')),
    ],
    'ecolage' => [
        'paid'   => $ecolage_paid,
        'unpaid' => $ecolage_unpaid,
    ],
    'attendance' => [
        'labels'   => array_column($attendance_series, 'mois'),
        'absences' => array_map('intval', array_column($attendance_series, 'abs_cnt')),
        'retards'  => array_map('intval', array_column($attendance_series, 'ret_cnt')),
    ],
    'agenda' => [
        'labels' => array_column($agenda_types, 'karazana'),
        'values' => array_map('intval', array_column($agenda_types, 'total')),
    ],
    'labels' => [
        'students' => tr('Mpianatra', 'Élèves'),
        'paid'     => tr('Efa voaloa', 'Payés'),
        'unpaid'   => tr('Tsy voaloa', 'Impayés'),
        'absences' => tr('Tsy fahatongavana', 'Absences'),
        'retards'  => tr('Fahatarana', 'Retards'),
        'events'   => tr('Fandaharana', 'Séances'),
    ],
];
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Fanabe - <?= htmlspecialchars(t('role_admin')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/../pwa_head.php'; ?>
</head>
<body class="tany-fototra">
<?php include("../loha.php"); ?>
<?php include("../sisiny_mpitantana.php"); ?>

<main class="votoaty" id="votoaty">
    <div class="container-fluid py-3">
        <!-- Bannière d'accueil -->
        <div class="ef-hero-banner mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h2 class="mb-1 fw-bold" style="color: var(--ef-gray);">
                    <i class="fas fa-chalkboard me-2" style="color: var(--ef-blue);"></i><?= htmlspecialchars(tr('Pejy fandraisana (Admin)', 'Tableau de bord (Administration)')) ?>
                </h2>
                <p class="mb-0 small" style="color: var(--ef-gray);">
                    <?= htmlspecialchars(tr('Eto no itantanana ny mpampiasa, mpianatra, mpampianatra, fandaharam-potoana sy vaovao rehetra.', 'Gérez ici les utilisateurs, élèves, professeurs, emplois du temps et actualités.')) ?>
                </p>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge ef-badge-blue fs-6 px-3 py-2">
                    <i class="fas fa-calendar me-1"></i><?= htmlspecialchars(t('school_year')) ?> : <?= htmlspecialchars($taom_courant) ?>
                </span>
                <a href="config_sekoly.php" class="btn btn-sm btn-warning">
                    <i class="fas fa-cog me-1"></i><?= htmlspecialchars(tr('Ovàna', 'Modifier')) ?>
                </a>
            </div>
        </div>

        <!-- KPI animés -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="lisitra_mpianatra.php" class="text-decoration-none">
                    <div class="ef-kpi-card ef-scroll-reveal">
                        <div class="ef-kpi-icon"><i class="fas fa-user-graduate"></i></div>
                        <div>
                            <div class="ef-kpi-value" data-count="<?= $nb_mpianatra ?>"><?= $nb_mpianatra ?></div>
                            <div class="ef-kpi-label"><?= htmlspecialchars(tr('Mpianatra', 'Élèves')) ?> (<?= htmlspecialchars($taom_courant) ?>)</div>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="lisitra_mpampianatra.php" class="text-decoration-none">
                    <div class="ef-kpi-card ef-accent-amber ef-scroll-reveal">
                        <div class="ef-kpi-icon ef-bg-amber"><i class="fas fa-chalkboard-teacher"></i></div>
                        <div>
                            <div class="ef-kpi-value" data-count="<?= $nb_mpampianatra ?>"><?= $nb_mpampianatra ?></div>
                            <div class="ef-kpi-label"><?= htmlspecialchars(tr('Mpampianatra', 'Professeurs')) ?></div>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="lisitra_mpianatra.php" class="text-decoration-none">
                    <div class="ef-kpi-card ef-scroll-reveal">
                        <div class="ef-kpi-icon"><i class="fas fa-coins"></i></div>
                        <div>
                            <div class="ef-kpi-value" data-count="<?= $ecolage_rate ?>" data-suffix="%"><?= $ecolage_rate ?>%</div>
                            <div class="ef-kpi-label"><?= htmlspecialchars(tr('Écolage voaloa', 'Taux écolage payé')) ?></div>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="hafatra.php" class="text-decoration-none">
                    <div class="ef-kpi-card ef-accent-gray ef-scroll-reveal">
                        <div class="ef-kpi-icon ef-bg-gray"><i class="fas fa-comments"></i></div>
                        <div>
                            <div class="ef-kpi-value" data-count="<?= $nb_unread ?>"><?= $nb_unread ?></div>
                            <div class="ef-kpi-label"><?= htmlspecialchars(tr('Hafatra tsy voavaky', 'Messages non lus')) ?></div>
                        </div>
                    </div>
                </a>
            </div>
        </div>

        <!-- Graphiques de statistiques animés au scroll -->
        <div class="row g-4 mb-4">
            <div class="col-12 col-lg-7">
                <div class="ef-chart-card">
                    <div class="ef-chart-header">
                        <h5 class="ef-chart-title">
                            <i class="fas fa-chart-bar" style="color: var(--ef-blue);"></i>
                            <?= htmlspecialchars(tr('Mpianatra isaky ny kilasy', 'Répartition des élèves par classe')) ?>
                        </h5>
                        <span class="ef-chart-pill"><?= htmlspecialchars($taom_courant) ?></span>
                    </div>
                    <div class="ef-chart-wrap">
                        <canvas id="adminClassesChart"></canvas>
                        <?php if (empty($classes_data)): ?>
                            <div class="ef-chart-empty">
                                <i class="fas fa-chart-bar fa-2x mb-2"></i>
                                <?= htmlspecialchars(tr('Tsy mbola misy mpianatra voasoratra.', 'Aucun élève enregistré pour cette année.')) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-5">
                <div class="ef-chart-card">
                    <div class="ef-chart-header">
                        <h5 class="ef-chart-title">
                            <i class="fas fa-chart-pie" style="color: var(--ef-amber);"></i>
                            <?= htmlspecialchars(tr('Satan\'ny écolage', 'Statut des écolages')) ?>
                        </h5>
                        <span class="ef-chart-pill ef-pill-amber"><?= $ecolage_total ?> <?= htmlspecialchars(tr('firaketana', 'lignes')) ?></span>
                    </div>
                    <div class="ef-chart-wrap">
                        <canvas id="adminEcolageChart"></canvas>
                        <?php if ($ecolage_total === 0): ?>
                            <div class="ef-chart-empty">
                                <i class="fas fa-coins fa-2x mb-2"></i>
                                <?= htmlspecialchars(tr('Tsy mbola misy écolage voasoratra.', 'Aucun paiement d\'écolage enregistré.')) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-7">
                <div class="ef-chart-card">
                    <div class="ef-chart-header">
                        <h5 class="ef-chart-title">
                            <i class="fas fa-chart-line" style="color: var(--ef-blue);"></i>
                            <?= htmlspecialchars(tr('Fahatarana & Tsy fahatongavana isam-bolana', 'Évolution des retards et absences')) ?>
                        </h5>
                        <span class="ef-chart-pill ef-pill-gray"><?= htmlspecialchars(tr('6 volana farany', '6 derniers mois')) ?></span>
                    </div>
                    <div class="ef-chart-wrap">
                        <canvas id="adminAttendanceChart"></canvas>
                        <?php if (empty($attendance_series)): ?>
                            <div class="ef-chart-empty">
                                <i class="fas fa-user-check fa-2x mb-2"></i>
                                <?= htmlspecialchars(tr('Tsy mbola misy fahatarana na tsy fahatongavana.', 'Aucune absence ni retard enregistré.')) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-5">
                <div class="ef-chart-card">
                    <div class="ef-chart-header">
                        <h5 class="ef-chart-title">
                            <i class="fas fa-calendar-check" style="color: var(--ef-amber);"></i>
                            <?= htmlspecialchars(tr('Fandaharam-potoana araka ny karazany', 'Séances par type')) ?>
                        </h5>
                        <span class="ef-chart-pill"><?= htmlspecialchars(tr('Agenda', 'Agenda')) ?></span>
                    </div>
                    <div class="ef-chart-wrap">
                        <canvas id="adminAgendaChart"></canvas>
                        <?php if (empty($agenda_types)): ?>
                            <div class="ef-chart-empty">
                                <i class="fas fa-calendar-alt fa-2x mb-2"></i>
                                <?= htmlspecialchars(tr('Tsy mbola misy fandaharam-potoana.', 'Aucun événement planifié.')) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Actions rapides -->
        <div class="takelaka-fandraisana ef-scroll-reveal">
            <div class="row g-4">
                <div class="col-md-6">
                    <h4 class="mb-3 fw-bold" style="color: var(--ef-gray);">
                        <i class="fas fa-user-plus me-2" style="color: var(--ef-blue);"></i><?= htmlspecialchars(tr('Fisoratana anarana', 'Inscriptions')) ?>
                    </h4>
                    <div class="d-grid gap-3">
                        <a href="fanoratana_mpianatra.php" class="ef-action-tile">
                            <span class="ef-kpi-icon"><i class="fas fa-user-plus"></i></span>
                            <div class="flex-grow-1">
                                <div><?= htmlspecialchars(tr('Mpianatra vaovao', 'Nouvel élève')) ?></div>
                                <small class="fw-normal text-muted"><?= htmlspecialchars(tr('Hanoratra mpianatra sy kilasy', 'Inscrire un élève et sa classe')) ?></small>
                            </div>
                            <i class="fas fa-chevron-right"></i>
                        </a>
                        <a href="fanoratana_mpampianatra.php" class="ef-action-tile ef-tile-amber">
                            <span class="ef-kpi-icon ef-bg-amber"><i class="fas fa-user-tie"></i></span>
                            <div class="flex-grow-1">
                                <div><?= htmlspecialchars(tr('Mpampianatra vaovao', 'Nouveau professeur')) ?></div>
                                <small class="fw-normal text-muted"><?= htmlspecialchars(tr('Hanoratra mpampianatra sy taranja', 'Inscrire un professeur et ses matières')) ?></small>
                            </div>
                            <i class="fas fa-chevron-right"></i>
                        </a>
                        <a href="import_mpianatra.php" class="ef-action-tile">
                            <span class="ef-kpi-icon ef-bg-gray"><i class="fas fa-file-import"></i></span>
                            <div class="flex-grow-1">
                                <div><?= htmlspecialchars(tr('Hanafatra mpianatra (CSV)', 'Importer des élèves (CSV)')) ?></div>
                                <small class="fw-normal text-muted"><?= htmlspecialchars(tr('Fampidirana maromaro miaraka', 'Importation groupée')) ?></small>
                            </div>
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </div>
                </div>

                <div class="col-md-6">
                    <h4 class="mb-3 fw-bold" style="color: var(--ef-gray);">
                        <i class="fas fa-cogs me-2" style="color: var(--ef-amber);"></i><?= htmlspecialchars(tr('Fitantanana hafa', 'Autres gestions')) ?>
                    </h4>
                    <div class="d-grid gap-3">
                        <a href="lisitra_fandaharana.php" class="ef-action-tile">
                            <span class="ef-kpi-icon"><i class="fas fa-calendar-alt"></i></span>
                            <div class="flex-grow-1">
                                <div><?= htmlspecialchars(tr('Fandaharam-potoana (Agenda)', 'Emploi du temps (Agenda)')) ?></div>
                                <small class="fw-normal text-muted"><?= htmlspecialchars(tr('Hijery sy hanampy fandaharana', 'Consulter et ajouter des cours')) ?></small>
                            </div>
                            <i class="fas fa-chevron-right"></i>
                        </a>
                        <a href="fampahafantarana.php" class="ef-action-tile ef-tile-amber">
                            <span class="ef-kpi-icon ef-bg-amber"><i class="fas fa-bullhorn"></i></span>
                            <div class="flex-grow-1">
                                <div><?= htmlspecialchars(tr('Vaovao / Fampahafantarana', 'Actualités / Annonces')) ?></div>
                                <small class="fw-normal text-muted"><?= htmlspecialchars(tr('Hamoaka vaovao ho an\'ny rehetra', 'Publier une annonce générale')) ?></small>
                            </div>
                            <i class="fas fa-chevron-right"></i>
                        </a>
                        <a href="email_groupe.php" class="ef-action-tile">
                            <span class="ef-kpi-icon ef-bg-gray"><i class="fas fa-envelope-open-text"></i></span>
                            <div class="flex-grow-1">
                                <div><?= htmlspecialchars(tr('Email iombonana & Hafatra', 'Email groupé & Messages')) ?></div>
                                <small class="fw-normal text-muted"><?= htmlspecialchars(tr('Handefa hafatra amin\'ny kilasy na mpampianatra', 'Envoyer un message à une classe ou aux professeurs')) ?></small>
                            </div>
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
<?php include("../tongony.php"); ?>
<script src="../script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="../dashboard_charts.js"></script>
<script>
(function () {
    const D = <?= json_encode($chartPayload, JSON_UNESCAPED_UNICODE) ?>;
    if (!window.EfanabeCharts) return;

    EfanabeCharts.init([
        {
            canvasId: 'adminClassesChart',
            isEmpty: !D.classes.labels.length,
            build: function (P) {
                return {
                    type: 'bar',
                    data: {
                        labels: D.classes.labels,
                        datasets: [{
                            label: D.labels.students,
                            data: D.classes.values,
                            backgroundColor: P.blue,
                            hoverBackgroundColor: P.amber,
                            borderRadius: 8,
                            maxBarThickness: 44,
                        }],
                    },
                    options: {
                        plugins: { legend: { display: false } },
                        scales: {
                            y: { beginAtZero: true, ticks: { precision: 0 } },
                            x: { grid: { display: false } },
                        },
                    },
                };
            },
        },
        {
            canvasId: 'adminEcolageChart',
            isEmpty: (D.ecolage.paid + D.ecolage.unpaid) === 0,
            build: function (P) {
                return {
                    type: 'doughnut',
                    data: {
                        labels: [D.labels.paid, D.labels.unpaid],
                        datasets: [{
                            data: [D.ecolage.paid, D.ecolage.unpaid],
                            backgroundColor: [P.blue, P.amber],
                            borderColor: P.white,
                            borderWidth: 3,
                            hoverOffset: 8,
                        }],
                    },
                    options: {
                        cutout: '64%',
                        plugins: { legend: { position: 'bottom' } },
                    },
                };
            },
        },
        {
            canvasId: 'adminAttendanceChart',
            isEmpty: !D.attendance.labels.length,
            build: function (P) {
                return {
                    type: 'line',
                    data: {
                        labels: D.attendance.labels,
                        datasets: [
                            {
                                label: D.labels.absences,
                                data: D.attendance.absences,
                                borderColor: P.amber,
                                backgroundColor: P.amberSoft,
                                fill: true,
                                tension: 0.35,
                                pointRadius: 4,
                                pointBackgroundColor: P.amber,
                            },
                            {
                                label: D.labels.retards,
                                data: D.attendance.retards,
                                borderColor: P.blue,
                                backgroundColor: P.blueSoft,
                                fill: true,
                                tension: 0.35,
                                pointRadius: 4,
                                pointBackgroundColor: P.blue,
                            },
                        ],
                    },
                    options: {
                        plugins: { legend: { position: 'bottom' } },
                        scales: {
                            y: { beginAtZero: true, ticks: { precision: 0 } },
                        },
                    },
                };
            },
        },
        {
            canvasId: 'adminAgendaChart',
            isEmpty: !D.agenda.labels.length,
            build: function (P) {
                const bg = D.agenda.labels.map(function (_lbl, idx) {
                    return [P.blue, P.amber, P.gray][idx % 3];
                });
                return {
                    type: 'polarArea',
                    data: {
                        labels: D.agenda.labels,
                        datasets: [{
                            label: D.labels.events,
                            data: D.agenda.values,
                            backgroundColor: bg,
                            borderColor: P.white,
                            borderWidth: 2,
                        }],
                    },
                    options: {
                        plugins: { legend: { position: 'bottom' } },
                        scales: {
                            r: { ticks: { display: false }, grid: { color: P.grayGrid } },
                        },
                    },
                };
            },
        },
    ]);
})();
</script>
</body>
</html>
