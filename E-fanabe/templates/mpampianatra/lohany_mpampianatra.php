<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('mpampianatra');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/messaging.php';
require_once __DIR__ . '/../../config/sekoly.php';

$prof_id  = (int)$_SESSION['id'];
$prof_nom = $_SESSION['anarana'] ?? 'Professeur';

// Rafraîchir les multi-matières depuis la BDD
$tarianja_rehetra = get_taranja_mpampianatra($pdo, $prof_id);
$_SESSION['tarianja_rehetra'] = $tarianja_rehetra;
if (empty($_SESSION['matiere']) && !empty($tarianja_rehetra)) {
    $_SESSION['matiere'] = $tarianja_rehetra[0];
}
$taranja = $_SESSION['matiere'] ?? ($tarianja_rehetra[0] ?? 'Taranja');

$nb_unread = count_unread_messages($pdo, 'mpampianatra', $prof_id);

$vaovao_list = [];
try {
    $sv = $pdo->prepare("SELECT lohateny, votoaty, daty FROM vaovao
        WHERE mpandray IN ('rehetra','mpampianatra') ORDER BY daty DESC, id DESC LIMIT 5");
    $sv->execute();
    $vaovao_list = $sv->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

$nb_devoir = 0;
$nb_devoir_corrige = 0;
$nb_rakitra = 0;
try {
    $sd = $pdo->prepare("SELECT
            SUM(CASE WHEN dr.appreciation IS NULL OR dr.appreciation = '' THEN 1 ELSE 0 END) AS pending_cnt,
            SUM(CASE WHEN dr.appreciation IS NOT NULL AND dr.appreciation != '' THEN 1 ELSE 0 END) AS graded_cnt
        FROM devoirs_rendus dr
        JOIN devoirs d ON dr.id_devoir = d.id
        WHERE d.id_prof = ?");
    $sd->execute([$prof_id]);
    $dRow = $sd->fetch(PDO::FETCH_ASSOC) ?: [];
    $nb_devoir = (int)($dRow['pending_cnt'] ?? 0);
    $nb_devoir_corrige = (int)($dRow['graded_cnt'] ?? 0);

    $sr = $pdo->prepare("SELECT COUNT(*) FROM rakitra WHERE id_prof = ?");
    $sr->execute([$prof_id]);
    $nb_rakitra = (int)$sr->fetchColumn();
} catch (Throwable $e) {}

$fandaharana_ahy = [];
try {
    $sf = $pdo->prepare("SELECT lohateny, karazana, daty, ora_manomboka, ora_mifarana, efitrano, kilasy
        FROM fandaharana
        WHERE daty >= CURDATE() AND (mpampianatra LIKE ? OR FIND_IN_SET(?, IFNULL(mpampianatra_ids,'')))
        ORDER BY daty ASC, ora_manomboka ASC LIMIT 5");
    $sf->execute(['%' . $prof_nom . '%', (string)$prof_id]);
    $fandaharana_ahy = $sf->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

$naoty_farany = [];
$notes_total = 0;
$avg_by_class = [];
$grade_buckets = ['low' => 0, 'mid' => 0, 'high' => 0];
$schedule_by_class = [];

try {
    $sn = $pdo->prepare("SELECT n.note, n.date_note, n.telovolana, n.matiere, m.anarana, m.fanampiny
        FROM notes n
        JOIN mpianatra m ON n.id_mpianatra = m.id
        WHERE n.id_prof = ?
        ORDER BY n.date_note DESC, n.id DESC LIMIT 5");
    $sn->execute([$prof_id]);
    $naoty_farany = $sn->fetchAll(PDO::FETCH_ASSOC);

    $snt = $pdo->prepare("SELECT COUNT(*) FROM notes WHERE id_prof = ?");
    $snt->execute([$prof_id]);
    $notes_total = (int)$snt->fetchColumn();

    $sac = $pdo->prepare(
        "SELECT CONCAT(classe, ' - ', matiere) AS label, ROUND(AVG(note), 2) AS avg_note
         FROM notes
         WHERE id_prof = ?
         GROUP BY classe, matiere
         ORDER BY avg_note DESC
         LIMIT 8"
    );
    $sac->execute([$prof_id]);
    $avg_by_class = $sac->fetchAll(PDO::FETCH_ASSOC);

    $sgb = $pdo->prepare(
        "SELECT
            SUM(CASE WHEN note < 10 THEN 1 ELSE 0 END) AS low_cnt,
            SUM(CASE WHEN note >= 10 AND note < 14 THEN 1 ELSE 0 END) AS mid_cnt,
            SUM(CASE WHEN note >= 14 THEN 1 ELSE 0 END) AS high_cnt
         FROM notes WHERE id_prof = ?"
    );
    $sgb->execute([$prof_id]);
    $gb = $sgb->fetch(PDO::FETCH_ASSOC) ?: [];
    $grade_buckets = [
        'low'  => (int)($gb['low_cnt'] ?? 0),
        'mid'  => (int)($gb['mid_cnt'] ?? 0),
        'high' => (int)($gb['high_cnt'] ?? 0),
    ];

    $sfc = $pdo->prepare(
        "SELECT COALESCE(NULLIF(TRIM(kilasy), ''), 'Général') AS kilasy, COUNT(*) AS total
         FROM fandaharana
         WHERE (mpampianatra LIKE ? OR FIND_IN_SET(?, IFNULL(mpampianatra_ids,'')))
         GROUP BY COALESCE(NULLIF(TRIM(kilasy), ''), 'Général')
         ORDER BY total DESC
         LIMIT 6"
    );
    $sfc->execute(['%' . $prof_nom . '%', (string)$prof_id]);
    $schedule_by_class = $sfc->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

$chartPayload = [
    'avgClass' => [
        'labels' => array_column($avg_by_class, 'label'),
        'values' => array_map('floatval', array_column($avg_by_class, 'avg_note')),
    ],
    'devoirs' => [
        'graded'  => $nb_devoir_corrige,
        'pending' => $nb_devoir,
        'rakitra' => $nb_rakitra,
    ],
    'buckets' => $grade_buckets,
    'schedule' => [
        'labels' => array_column($schedule_by_class, 'kilasy'),
        'values' => array_map('intval', array_column($schedule_by_class, 'total')),
    ],
    'labels' => [
        'avg'       => tr('Salany (/20)', 'Moyenne (/20)'),
        'graded'    => tr('Voahitsy', 'Corrigés'),
        'pending'   => tr('Miandry fanitsiana', 'À corriger'),
        'rakitra'   => tr('Lesona navoaka', 'Leçons publiées'),
        'low'       => '< 10/20',
        'mid'       => '10 - 13.9/20',
        'high'      => '14 - 20/20',
        'students'  => tr('Isan\'ny naoty', 'Nombre de notes'),
        'sessions'  => tr('Fandaharana', 'Séances'),
    ],
];
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Fanabe - <?= htmlspecialchars(t('role_prof')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/../pwa_head.php'; ?>
</head>
<body class="tany-fototra">
<?php include("../loha.php"); ?>
<?php include("../sisiny_mpampianatra.php"); ?>
<main class="votoaty" id="votoaty">
    <div class="container-fluid py-3">
        <!-- Bannière d'accueil professeur -->
        <div class="ef-hero-banner mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h2 class="mb-1 fw-bold" style="color: var(--ef-gray);">
                    <i class="fas fa-chalkboard-teacher me-2" style="color: var(--ef-blue);"></i><?= htmlspecialchars(tr('Pejy fandraisana – Mpampianatra', 'Tableau de bord – Professeur')) ?>
                </h2>
                <div class="small" style="color: var(--ef-gray);">
                    <?= htmlspecialchars(tr('Miarahaba anao', 'Bonjour')) ?> <strong><?= htmlspecialchars($prof_nom) ?></strong> !
                    <?= htmlspecialchars(t('subject')) ?> :
                    <?php foreach ($tarianja_rehetra as $t): ?>
                        <a href="naoty_omena.php?matiere=<?= urlencode($t) ?>" class="badge ef-badge-blue text-decoration-none me-1"><?= htmlspecialchars($t) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php if ($nb_unread > 0): ?>
                <a href="hafatra.php" class="btn btn-sm btn-warning">
                    <i class="fas fa-envelope me-1"></i> <?= $nb_unread ?> <?= htmlspecialchars(tr('hafatra vaovao', 'nouveau(x) message(s)')) ?>
                </a>
            <?php endif; ?>
        </div>

        <!-- KPI animés -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="naoty_omena.php" class="text-decoration-none">
                    <div class="ef-kpi-card ef-scroll-reveal">
                        <div class="ef-kpi-icon"><i class="fas fa-book-open"></i></div>
                        <div>
                            <div class="ef-kpi-value" data-count="<?= count($tarianja_rehetra) ?>"><?= count($tarianja_rehetra) ?></div>
                            <div class="ef-kpi-label"><?= htmlspecialchars(t('subjects')) ?></div>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="naoty_omena.php" class="text-decoration-none">
                    <div class="ef-kpi-card ef-accent-gray ef-scroll-reveal">
                        <div class="ef-kpi-icon ef-bg-gray"><i class="fas fa-star"></i></div>
                        <div>
                            <div class="ef-kpi-value" data-count="<?= $notes_total ?>"><?= $notes_total ?></div>
                            <div class="ef-kpi-label"><?= htmlspecialchars(tr('Naoty voasoratra', 'Notes saisies')) ?></div>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="rakitra.php" class="text-decoration-none">
                    <div class="ef-kpi-card ef-accent-amber ef-scroll-reveal">
                        <div class="ef-kpi-icon ef-bg-amber"><i class="fas fa-tasks"></i></div>
                        <div>
                            <div class="ef-kpi-value" data-count="<?= $nb_devoir ?>"><?= $nb_devoir ?></div>
                            <div class="ef-kpi-label"><?= htmlspecialchars(tr('Devoir miandry fanitsiana', 'Devoirs à corriger')) ?></div>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="fandaharam_potoana_mpampianatra.php" class="text-decoration-none">
                    <div class="ef-kpi-card ef-scroll-reveal">
                        <div class="ef-kpi-icon"><i class="fas fa-calendar-day"></i></div>
                        <div>
                            <div class="ef-kpi-value" data-count="<?= count($fandaharana_ahy) ?>"><?= count($fandaharana_ahy) ?></div>
                            <div class="ef-kpi-label"><?= htmlspecialchars(tr('Fandaharana manaraka', 'Prochains cours')) ?></div>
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
                            <?= htmlspecialchars(tr('Salany isaky ny kilasy sy taranja', 'Moyenne des notes par classe & matière')) ?>
                        </h5>
                        <span class="ef-chart-pill">/ 20</span>
                    </div>
                    <div class="ef-chart-wrap">
                        <canvas id="profAvgChart"></canvas>
                        <?php if (empty($avg_by_class)): ?>
                            <div class="ef-chart-empty">
                                <i class="fas fa-chart-bar fa-2x mb-2"></i>
                                <?= htmlspecialchars(tr('Tsy mbola misy naoty voasoratra.', 'Aucune note saisie pour le moment.')) ?>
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
                            <?= htmlspecialchars(tr('Devoirs sy Lesona navoaka', 'Suivi des devoirs & leçons')) ?>
                        </h5>
                        <span class="ef-chart-pill ef-pill-amber"><?= $nb_devoir + $nb_devoir_corrige + $nb_rakitra ?></span>
                    </div>
                    <div class="ef-chart-wrap">
                        <canvas id="profDevoirsChart"></canvas>
                        <?php if (($nb_devoir + $nb_devoir_corrige + $nb_rakitra) === 0): ?>
                            <div class="ef-chart-empty">
                                <i class="fas fa-folder-open fa-2x mb-2"></i>
                                <?= htmlspecialchars(tr('Tsy mbola misy lesona na devoir.', 'Aucune ressource ou rendu de devoir.')) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-6">
                <div class="ef-chart-card">
                    <div class="ef-chart-header">
                        <h5 class="ef-chart-title">
                            <i class="fas fa-sliders-h" style="color: var(--ef-amber);"></i>
                            <?= htmlspecialchars(tr('Fizaran\'ny naoty nomena', 'Répartition des notes par niveau')) ?>
                        </h5>
                        <span class="ef-chart-pill ef-pill-gray"><?= $notes_total ?> <?= htmlspecialchars(tr('naoty', 'notes')) ?></span>
                    </div>
                    <div class="ef-chart-wrap">
                        <canvas id="profBucketsChart"></canvas>
                        <?php if ($notes_total === 0): ?>
                            <div class="ef-chart-empty">
                                <i class="fas fa-star fa-2x mb-2"></i>
                                <?= htmlspecialchars(tr('Tsy mbola misy naoty.', 'Aucune note disponible.')) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-6">
                <div class="ef-chart-card">
                    <div class="ef-chart-header">
                        <h5 class="ef-chart-title">
                            <i class="fas fa-calendar-alt" style="color: var(--ef-blue);"></i>
                            <?= htmlspecialchars(tr('Fandaharam-potoana isaky ny kilasy', 'Séances planifiées par classe')) ?>
                        </h5>
                        <span class="ef-chart-pill"><?= htmlspecialchars(tr('Agenda', 'Agenda')) ?></span>
                    </div>
                    <div class="ef-chart-wrap">
                        <canvas id="profScheduleChart"></canvas>
                        <?php if (empty($schedule_by_class)): ?>
                            <div class="ef-chart-empty">
                                <i class="fas fa-calendar-day fa-2x mb-2"></i>
                                <?= htmlspecialchars(tr('Tsy mbola misy fandaharana.', 'Aucune séance enregistrée.')) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cartes d'aperçu -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card h-100 ef-scroll-reveal">
                    <div class="card-header ef-card-header-blue">
                        <i class="fas fa-calendar-day me-2"></i><?= htmlspecialchars(tr('Fandaharana manaraka', 'Prochains cours / événements')) ?>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($fandaharana_ahy)): ?>
                            <p class="text-muted text-center py-3 px-3 mb-0"><?= htmlspecialchars(tr('Tsy misy fandaharana manaraka.', 'Aucun événement à venir.')) ?></p>
                        <?php else: ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach ($fandaharana_ahy as $f): ?>
                                    <li class="list-group-item">
                                        <strong><?= htmlspecialchars($f['lohateny']) ?></strong>
                                        <br><small class="text-muted">
                                            <i class="fas fa-calendar me-1"></i><?= date('d/m', strtotime($f['daty'])) ?>
                                            &bull; <?= htmlspecialchars(substr($f['ora_manomboka'],0,5)) ?>–<?= htmlspecialchars(substr($f['ora_mifarana'],0,5)) ?>
                                            | <?= htmlspecialchars($f['kilasy'] ?? '') ?> (<?= htmlspecialchars($f['efitrano'] ?? '') ?>)
                                        </small>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer bg-white">
                        <a href="fandaharam_potoana_mpampianatra.php" class="btn btn-sm btn-outline-primary w-100"><?= htmlspecialchars(tr('Jereo rehetra', 'Voir tout')) ?></a>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card h-100 ef-scroll-reveal">
                    <div class="card-header ef-card-header-amber">
                        <i class="fas fa-envelope-open-text me-2"></i><?= htmlspecialchars(tr('Vaovao farany', 'Dernières actualités')) ?>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($vaovao_list)): ?>
                            <p class="text-muted text-center py-3 px-3 mb-0"><?= htmlspecialchars(tr('Tsy misy vaovao.', 'Aucune actualité.')) ?></p>
                        <?php else: ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach ($vaovao_list as $v): ?>
                                    <li class="list-group-item">
                                        <strong><?= htmlspecialchars($v['lohateny']) ?></strong>
                                        <br><small class="text-muted"><?= date('d/m/Y', strtotime($v['daty'])) ?></small>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer bg-white">
                        <a href="vaovao.php" class="btn btn-sm btn-outline-warning w-100"><?= htmlspecialchars(tr('Vaovao rehetra', 'Toutes les actualités')) ?></a>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card h-100 ef-scroll-reveal">
                    <div class="card-header ef-card-header-gray">
                        <i class="fas fa-star me-2"></i><?= htmlspecialchars(tr('Naoty farany nomena', 'Dernières notes saisies')) ?>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($naoty_farany)): ?>
                            <p class="text-muted text-center py-3 px-3 mb-0"><?= htmlspecialchars(tr('Tsy mbola misy naoty.', 'Aucune note saisie.')) ?></p>
                        <?php else: ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach ($naoty_farany as $n): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <span><?= htmlspecialchars($n['anarana'].' '.$n['fanampiny']) ?>
                                            <br><small class="text-muted"><?= htmlspecialchars($n['matiere']) ?></small>
                                        </span>
                                        <span class="badge <?= (float)$n['note'] >= 10 ? 'ef-badge-blue' : 'ef-badge-amber' ?>"><?= htmlspecialchars($n['note']) ?>/20</span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer bg-white">
                        <a href="naoty_omena.php" class="btn btn-sm btn-outline-secondary w-100"><?= htmlspecialchars(tr('Ampidiro naoty', 'Saisir des notes')) ?></a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Raccourcis -->
        <div class="row g-3 ef-scroll-reveal">
            <div class="col-6 col-md-3">
                <a href="naoty_omena.php" class="ef-quick-btn">
                    <i class="fas fa-pen"></i>
                    <span><?= htmlspecialchars(tr('Ampidiro naoty', 'Saisir des notes')) ?></span>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="hafatra.php" class="ef-quick-btn ef-quick-amber">
                    <i class="fas fa-comments"></i>
                    <span><?= htmlspecialchars(t('messages')) ?> <?= $nb_unread > 0 ? "({$nb_unread})" : '' ?></span>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="fandaharam_potoana_mpampianatra.php" class="ef-quick-btn">
                    <i class="fas fa-calendar"></i>
                    <span><?= htmlspecialchars(t('schedule')) ?></span>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="rakitra.php" class="ef-quick-btn ef-quick-gray">
                    <i class="fas fa-folder-open"></i>
                    <span><?= htmlspecialchars(t('files_courses')) ?></span>
                </a>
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
            canvasId: 'profAvgChart',
            isEmpty: !D.avgClass.labels.length,
            build: function (P) {
                const colors = D.avgClass.values.map(function (v) {
                    return v >= 10 ? P.blue : P.amber;
                });
                return {
                    type: 'bar',
                    data: {
                        labels: D.avgClass.labels,
                        datasets: [{
                            label: D.labels.avg,
                            data: D.avgClass.values,
                            backgroundColor: colors,
                            borderRadius: 8,
                            maxBarThickness: 42,
                        }],
                    },
                    options: {
                        plugins: { legend: { display: false } },
                        scales: {
                            y: { beginAtZero: true, max: 20 },
                            x: { grid: { display: false } },
                        },
                    },
                };
            },
        },
        {
            canvasId: 'profDevoirsChart',
            isEmpty: (D.devoirs.graded + D.devoirs.pending + D.devoirs.rakitra) === 0,
            build: function (P) {
                return {
                    type: 'doughnut',
                    data: {
                        labels: [D.labels.graded, D.labels.pending, D.labels.rakitra],
                        datasets: [{
                            data: [D.devoirs.graded, D.devoirs.pending, D.devoirs.rakitra],
                            backgroundColor: [P.blue, P.amber, P.gray],
                            borderColor: P.white,
                            borderWidth: 3,
                            hoverOffset: 8,
                        }],
                    },
                    options: {
                        cutout: '62%',
                        plugins: { legend: { position: 'bottom' } },
                    },
                };
            },
        },
        {
            canvasId: 'profBucketsChart',
            isEmpty: (D.buckets.low + D.buckets.mid + D.buckets.high) === 0,
            build: function (P) {
                return {
                    type: 'bar',
                    data: {
                        labels: [D.labels.low, D.labels.mid, D.labels.high],
                        datasets: [{
                            label: D.labels.students,
                            data: [D.buckets.low, D.buckets.mid, D.buckets.high],
                            backgroundColor: [P.amber, P.gray, P.blue],
                            borderRadius: 8,
                            maxBarThickness: 48,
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
            canvasId: 'profScheduleChart',
            isEmpty: !D.schedule.labels.length,
            build: function (P) {
                return {
                    type: 'line',
                    data: {
                        labels: D.schedule.labels,
                        datasets: [{
                            label: D.labels.sessions,
                            data: D.schedule.values,
                            borderColor: P.blue,
                            backgroundColor: P.blueSoft,
                            fill: true,
                            tension: 0.35,
                            pointRadius: 5,
                            pointBackgroundColor: P.amber,
                            pointBorderColor: P.white,
                            pointBorderWidth: 2,
                        }],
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
    ]);
})();
</script>
</body>
</html>
