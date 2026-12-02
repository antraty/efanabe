<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('mpianatra');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/messaging.php';

$mp_id  = (int)$_SESSION['id'];
$nom    = $_SESSION['anarana'] ?? '';
$kilasy = $_SESSION['kilasy'] ?? '';

$nb_unread = count_unread_messages($pdo, 'mpianatra', $mp_id);

// Vaovao pour mpianatra
$vaovao_list = [];
try {
    $sv = $pdo->prepare("SELECT lohateny, votoaty, daty FROM vaovao
        WHERE mpandray IN ('rehetra','mpianatra',?) ORDER BY daty DESC, id DESC LIMIT 5");
    $sv->execute([$kilasy]);
    $vaovao_list = $sv->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

// Dernières notes + statistiques notes
$naoty_farany = [];
$subject_avgs = [];
$notes_timeline = [];
$general_avg = 0.0;
$has_notes = false;

try {
    $sn = $pdo->prepare("SELECT note, date_note, telovolana, matiere, type_note
        FROM notes
        WHERE id_mpianatra = ?
        ORDER BY date_note DESC, id DESC LIMIT 5");
    $sn->execute([$mp_id]);
    $naoty_farany = $sn->fetchAll(PDO::FETCH_ASSOC);

    $ssa = $pdo->prepare(
        "SELECT matiere,
                ROUND(SUM(note * COALESCE(coefficient, 1)) / NULLIF(SUM(COALESCE(coefficient, 1)), 0), 2) AS avg_note
         FROM notes
         WHERE id_mpianatra = ?
         GROUP BY matiere
         ORDER BY avg_note DESC"
    );
    $ssa->execute([$mp_id]);
    $subject_avgs = $ssa->fetchAll(PDO::FETCH_ASSOC);

    $sga = $pdo->prepare(
        "SELECT ROUND(SUM(note * COALESCE(coefficient, 1)) / NULLIF(SUM(COALESCE(coefficient, 1)), 0), 2) AS gen_avg,
                COUNT(*) AS cnt
         FROM notes
         WHERE id_mpianatra = ?"
    );
    $sga->execute([$mp_id]);
    $gaRow = $sga->fetch(PDO::FETCH_ASSOC) ?: [];
    $has_notes = ((int)($gaRow['cnt'] ?? 0)) > 0;
    $general_avg = (float)($gaRow['gen_avg'] ?? 0);

    $stl = $pdo->prepare(
        "SELECT matiere, note, date_note
         FROM notes
         WHERE id_mpianatra = ?
         ORDER BY date_note DESC, id DESC
         LIMIT 10"
    );
    $stl->execute([$mp_id]);
    $notes_timeline = array_reverse($stl->fetchAll(PDO::FETCH_ASSOC));
} catch (Throwable $e) {}

// Statut écolage
$ecolage_statut = null;
$ecolage_paid = 0;
$ecolage_unpaid = 0;
try {
    $se = $pdo->prepare("SELECT volana, taona, efa_voaloa, daty_voaloa FROM ecolage WHERE id_mpianatra = ? ORDER BY id DESC LIMIT 1");
    $se->execute([$mp_id]);
    $ecolage_statut = $se->fetch(PDO::FETCH_ASSOC);

    $sec = $pdo->prepare(
        "SELECT
            SUM(CASE WHEN efa_voaloa = 1 THEN 1 ELSE 0 END) AS paid_cnt,
            SUM(CASE WHEN efa_voaloa = 0 THEN 1 ELSE 0 END) AS unpaid_cnt
         FROM ecolage WHERE id_mpianatra = ?"
    );
    $sec->execute([$mp_id]);
    $ecRow = $sec->fetch(PDO::FETCH_ASSOC) ?: [];
    $ecolage_paid = (int)($ecRow['paid_cnt'] ?? 0);
    $ecolage_unpaid = (int)($ecRow['unpaid_cnt'] ?? 0);
} catch (Throwable $e) {}

// Devoirs en attente / rendus / leçons
$nb_pending_devoirs = 0;
$nb_submitted_devoirs = 0;
$nb_rakitra = 0;
try {
    $spd = $pdo->prepare(
        "SELECT COUNT(*) FROM devoirs d
         WHERE d.classe = ?
           AND NOT EXISTS (
               SELECT 1 FROM devoirs_rendus dr WHERE dr.id_devoir = d.id AND dr.id_mpianatra = ?
           )"
    );
    $spd->execute([$kilasy, $mp_id]);
    $nb_pending_devoirs = (int)$spd->fetchColumn();

    $ssd = $pdo->prepare("SELECT COUNT(*) FROM devoirs_rendus WHERE id_mpianatra = ?");
    $ssd->execute([$mp_id]);
    $nb_submitted_devoirs = (int)$ssd->fetchColumn();

    $srk = $pdo->prepare("SELECT COUNT(*) FROM rakitra WHERE classe = ?");
    $srk->execute([$kilasy]);
    $nb_rakitra = (int)$srk->fetchColumn();
} catch (Throwable $e) {}

// Absences et retards
$nb_absences = 0;
$nb_retards = 0;
try {
    $sat = $pdo->prepare(
        "SELECT
            SUM(CASE WHEN karazana = 'Absence' THEN 1 ELSE 0 END) AS abs_cnt,
            SUM(CASE WHEN karazana = 'Retard' THEN 1 ELSE 0 END) AS ret_cnt
         FROM fahatarana_tsy_fahatongavana
         WHERE sokajy = 'mpianatra' AND id_persona = ?"
    );
    $sat->execute([$mp_id]);
    $atRow = $sat->fetch(PDO::FETCH_ASSOC) ?: [];
    $nb_absences = (int)($atRow['abs_cnt'] ?? 0);
    $nb_retards = (int)($atRow['ret_cnt'] ?? 0);
} catch (Throwable $e) {}

// Fandaharana à venir pour la classe
$fandaharana_kilasy = [];
try {
    $sf = $pdo->prepare("SELECT lohateny, daty, ora_manomboka, ora_mifarana, efitrano, mpampianatra
        FROM fandaharana
        WHERE kilasy = ? AND daty >= CURDATE()
        ORDER BY daty ASC, ora_manomboka ASC LIMIT 5");
    $sf->execute([$kilasy]);
    $fandaharana_kilasy = $sf->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

$timelineLabels = [];
foreach ($notes_timeline as $nt) {
    $d = !empty($nt['date_note']) ? date('d/m', strtotime($nt['date_note'])) : '';
    $timelineLabels[] = $d ? ($nt['matiere'] . ' (' . $d . ')') : $nt['matiere'];
}

$chartPayload = [
    'subjects' => [
        'labels' => array_column($subject_avgs, 'matiere'),
        'values' => array_map('floatval', array_column($subject_avgs, 'avg_note')),
    ],
    'devoirs' => [
        'submitted' => $nb_submitted_devoirs,
        'pending'   => $nb_pending_devoirs,
        'rakitra'   => $nb_rakitra,
    ],
    'timeline' => [
        'labels' => $timelineLabels,
        'values' => array_map('floatval', array_column($notes_timeline, 'note')),
    ],
    'standing' => [
        'paid'     => $ecolage_paid,
        'unpaid'   => $ecolage_unpaid,
        'absences' => $nb_absences,
        'retards'  => $nb_retards,
    ],
    'labels' => [
        'avg'       => tr('Salany (/20)', 'Moyenne (/20)'),
        'note'      => tr('Naoty (/20)', 'Note (/20)'),
        'submitted' => tr('Efa nalefa', 'Rendus'),
        'pending'   => tr('Miandry', 'En attente'),
        'rakitra'   => tr('Lesona', 'Leçons'),
        'paid'      => tr('Écolage voaloa', 'Écolage payé'),
        'unpaid'    => tr('Tsy voaloa', 'Écolage impayé'),
        'absences'  => tr('Tsy fahatongavana', 'Absences'),
        'retards'   => tr('Fahatarana', 'Retards'),
        'count'     => tr('Isa', 'Total'),
    ],
];
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Fanabe – <?= htmlspecialchars(t('role_student')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/../pwa_head.php'; ?>
</head>
<body class="tany-fototra">
<?php include("../loha.php"); ?>
<?php include("../sisiny_mpianatra.php"); ?>
<main class="votoaty" id="votoaty">
    <div class="container-fluid py-3">
        <!-- Bannière d'accueil élève -->
        <div class="ef-hero-banner mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h2 class="mb-1 fw-bold" style="color: var(--ef-gray);">
                    <i class="fas fa-graduation-cap me-2" style="color: var(--ef-blue);"></i>
                    <?= htmlspecialchars(tr('Tongasoa', 'Bienvenue')) ?> <?= htmlspecialchars($nom) ?>
                    <span class="badge ef-badge-gray ms-1 fs-6"><?= htmlspecialchars($kilasy) ?></span>
                </h2>
                <p class="mb-0 small" style="color: var(--ef-gray);">
                    <?= htmlspecialchars(tr('Araho eto ny naoty, ny fandaharam-potoana, ny devoir ary ny écolage-nao.', 'Suivez ici vos notes, votre emploi du temps, vos devoirs et votre écolage.')) ?>
                </p>
            </div>
            <?php if ($nb_unread > 0): ?>
                <a href="hafatra.php" class="btn btn-sm btn-warning">
                    <i class="fas fa-envelope me-1"></i> <?= $nb_unread ?> <?= htmlspecialchars(tr('hafatra vaovao', 'nouveau(x) message(s)')) ?>
                </a>
            <?php endif; ?>
        </div>

        <!-- Alerte Écolage -->
        <?php if ($ecolage_statut): ?>
            <?php if ((int)$ecolage_statut['efa_voaloa'] === 1): ?>
                <div class="alert alert-info d-flex align-items-center mb-4">
                    <i class="fas fa-check-circle fa-2x me-3" style="color: var(--ef-blue);"></i>
                    <div><?= htmlspecialchars(tr('Ecolage', 'Écolage')) ?> (<?= htmlspecialchars($ecolage_statut['volana'].' '.$ecolage_statut['taona']) ?>): <strong><?= htmlspecialchars(tr('efa voaloa', 'payé')) ?></strong>. <?= htmlspecialchars(tr('Misaotra!', 'Merci !')) ?></div>
                </div>
            <?php else: ?>
                <div class="alert alert-warning d-flex align-items-center mb-4">
                    <i class="fas fa-exclamation-triangle fa-2x me-3" style="color: var(--ef-amber);"></i>
                    <div><?= htmlspecialchars(tr('Ecolage', 'Écolage')) ?> (<?= htmlspecialchars($ecolage_statut['volana'].' '.$ecolage_statut['taona']) ?>): <strong><?= htmlspecialchars(tr('tsy mbola voaloa', 'non payé')) ?></strong>.</div>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="alert alert-info d-flex align-items-center mb-4">
                <i class="fas fa-coins fa-2x me-3" style="color: var(--ef-blue);"></i>
                <div><?= htmlspecialchars(tr('Tsy mbola misy fandoavana écolage voasoratra.', 'Aucun paiement d\'écolage enregistré.')) ?></div>
            </div>
        <?php endif; ?>

        <!-- KPI animés -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="bulletin.php" class="text-decoration-none">
                    <div class="ef-kpi-card ef-scroll-reveal">
                        <div class="ef-kpi-icon"><i class="fas fa-award"></i></div>
                        <div>
                            <div class="ef-kpi-value" data-count="<?= $has_notes ? $general_avg : 0 ?>" data-decimals="2" data-suffix="/20"><?= $has_notes ? number_format($general_avg, 2) . '/20' : '-' ?></div>
                            <div class="ef-kpi-label"><?= htmlspecialchars(tr('Salany ankapobeny', 'Moyenne générale')) ?></div>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="fampiasana_miandry.php" class="text-decoration-none">
                    <div class="ef-kpi-card ef-accent-amber ef-scroll-reveal">
                        <div class="ef-kpi-icon ef-bg-amber"><i class="fas fa-clipboard-list"></i></div>
                        <div>
                            <div class="ef-kpi-value" data-count="<?= $nb_pending_devoirs ?>"><?= $nb_pending_devoirs ?></div>
                            <div class="ef-kpi-label"><?= htmlspecialchars(tr('Devoir miandry', 'Devoirs en attente')) ?></div>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="fandaharam_potoana.php" class="text-decoration-none">
                    <div class="ef-kpi-card ef-scroll-reveal">
                        <div class="ef-kpi-icon"><i class="fas fa-calendar-day"></i></div>
                        <div>
                            <div class="ef-kpi-value" data-count="<?= count($fandaharana_kilasy) ?>"><?= count($fandaharana_kilasy) ?></div>
                            <div class="ef-kpi-label"><?= htmlspecialchars(tr('Fandaharana manaraka', 'Cours à venir')) ?></div>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="bulletin.php" class="text-decoration-none">
                    <div class="ef-kpi-card ef-accent-gray ef-scroll-reveal">
                        <div class="ef-kpi-icon ef-bg-gray"><i class="fas fa-user-clock"></i></div>
                        <div>
                            <div class="ef-kpi-value" data-count="<?= $nb_absences + $nb_retards ?>"><?= $nb_absences + $nb_retards ?></div>
                            <div class="ef-kpi-label"><?= htmlspecialchars(tr('Fahatarana & Tsy fahatongavana', 'Absences & Retards')) ?></div>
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
                            <?= htmlspecialchars(tr('Salany isaky ny taranja', 'Moyenne par matière')) ?>
                        </h5>
                        <span class="ef-chart-pill">/ 20</span>
                    </div>
                    <div class="ef-chart-wrap">
                        <canvas id="studentSubjectsChart"></canvas>
                        <?php if (empty($subject_avgs)): ?>
                            <div class="ef-chart-empty">
                                <i class="fas fa-chart-bar fa-2x mb-2"></i>
                                <?= htmlspecialchars(tr('Tsy mbola misy naoty voasoratra.', 'Aucune note enregistrée pour le moment.')) ?>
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
                            <?= htmlspecialchars(tr('Devoirs sy Lesona', 'Suivi Devoirs & Leçons')) ?>
                        </h5>
                        <span class="ef-chart-pill ef-pill-amber"><?= $nb_submitted_devoirs + $nb_pending_devoirs + $nb_rakitra ?></span>
                    </div>
                    <div class="ef-chart-wrap">
                        <canvas id="studentDevoirsChart"></canvas>
                        <?php if (($nb_submitted_devoirs + $nb_pending_devoirs + $nb_rakitra) === 0): ?>
                            <div class="ef-chart-empty">
                                <i class="fas fa-tasks fa-2x mb-2"></i>
                                <?= htmlspecialchars(tr('Tsy mbola misy devoir na lesona.', 'Aucun devoir ni leçon disponible.')) ?>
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
                            <?= htmlspecialchars(tr('Fivoaran\'ny naoty farany', 'Évolution des dernières notes')) ?>
                        </h5>
                        <span class="ef-chart-pill ef-pill-gray"><?= count($notes_timeline) ?> <?= htmlspecialchars(tr('naoty', 'notes')) ?></span>
                    </div>
                    <div class="ef-chart-wrap">
                        <canvas id="studentTimelineChart"></canvas>
                        <?php if (empty($notes_timeline)): ?>
                            <div class="ef-chart-empty">
                                <i class="fas fa-chart-line fa-2x mb-2"></i>
                                <?= htmlspecialchars(tr('Tsy mbola misy fivoarana naoty.', 'Pas encore de notes pour tracer la courbe.')) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-5">
                <div class="ef-chart-card">
                    <div class="ef-chart-header">
                        <h5 class="ef-chart-title">
                            <i class="fas fa-coins" style="color: var(--ef-amber);"></i>
                            <?= htmlspecialchars(tr('Écolage sy Fahatongavana', 'Écolage & Assiduité')) ?>
                        </h5>
                        <span class="ef-chart-pill"><?= htmlspecialchars($kilasy) ?></span>
                    </div>
                    <div class="ef-chart-wrap">
                        <canvas id="studentStandingChart"></canvas>
                        <?php if (($ecolage_paid + $ecolage_unpaid + $nb_absences + $nb_retards) === 0): ?>
                            <div class="ef-chart-empty">
                                <i class="fas fa-check-circle fa-2x mb-2"></i>
                                <?= htmlspecialchars(tr('Tsy mbola misy firaketana.', 'Aucune donnée d\'écolage ou d\'assiduité.')) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cartes de contenu -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card h-100 ef-scroll-reveal">
                    <div class="card-header ef-card-header-blue">
                        <i class="fas fa-calendar-day me-2"></i><?= htmlspecialchars(tr('Fandaharana manaraka', 'Prochains cours')) ?>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($fandaharana_kilasy)): ?>
                            <p class="text-muted text-center py-3 px-3 mb-0"><?= htmlspecialchars(tr('Tsy misy fandaharana manaraka.', 'Aucun cours à venir.')) ?></p>
                        <?php else: ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach ($fandaharana_kilasy as $f): ?>
                                    <li class="list-group-item">
                                        <strong><?= htmlspecialchars($f['lohateny']) ?></strong>
                                        <br><small class="text-muted">
                                            <i class="fas fa-calendar me-1"></i><?= date('d/m', strtotime($f['daty'])) ?>
                                            &bull; <?= htmlspecialchars(substr($f['ora_manomboka'],0,5)) ?>–<?= htmlspecialchars(substr($f['ora_mifarana'],0,5)) ?>
                                            | <?= htmlspecialchars($f['efitrano'] ?? '') ?>
                                        </small>
                                        <br><small><?= htmlspecialchars($f['mpampianatra'] ?? '') ?></small>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer bg-white">
                        <a href="fandaharam_potoana.php" class="btn btn-sm btn-outline-primary w-100"><?= htmlspecialchars(tr('Fandaharana rehetra', 'Tout l\'emploi du temps')) ?></a>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card h-100 ef-scroll-reveal">
                    <div class="card-header ef-card-header-gray">
                        <i class="fas fa-star me-2"></i><?= htmlspecialchars(tr('Naoty farany', 'Dernières notes')) ?>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($naoty_farany)): ?>
                            <p class="text-muted text-center py-3 px-3 mb-0"><?= htmlspecialchars(tr('Tsy mbola misy naoty.', 'Aucune note.')) ?></p>
                        <?php else: ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach ($naoty_farany as $n): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <span>
                                            <?= htmlspecialchars($n['matiere']) ?>
                                            <br><small class="text-muted">T<?= htmlspecialchars($n['telovolana'] ?? '?') ?> – <?= !empty($n['date_note']) ? date('d/m', strtotime($n['date_note'])) : '' ?></small>
                                        </span>
                                        <span class="badge <?= (float)$n['note'] >= 10 ? 'ef-badge-blue' : 'ef-badge-amber' ?> fs-6">
                                            <?= htmlspecialchars($n['note']) ?>/20
                                        </span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer bg-white">
                        <a href="bulletin.php" class="btn btn-sm btn-outline-secondary w-100"><?= htmlspecialchars(tr('Jereo bulletin', 'Voir le bulletin')) ?></a>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card h-100 ef-scroll-reveal">
                    <div class="card-header ef-card-header-amber">
                        <i class="fas fa-bell me-2"></i><?= htmlspecialchars(tr('Fampahafantarana', 'Actualités')) ?>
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
                </div>
            </div>
        </div>

        <!-- Raccourcis -->
        <div class="row g-3 ef-scroll-reveal">
            <div class="col-6 col-md-3">
                <a href="naoty.php" class="ef-quick-btn">
                    <i class="fas fa-list-ol"></i>
                    <span><?= htmlspecialchars(t('my_grades')) ?></span>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="bulletin.php" class="ef-quick-btn ef-quick-gray">
                    <i class="fas fa-file-alt"></i>
                    <span><?= htmlspecialchars(tr('Bulletin', 'Bulletin')) ?></span>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="hafatra.php" class="ef-quick-btn ef-quick-amber">
                    <i class="fas fa-comments"></i>
                    <span><?= htmlspecialchars(t('messages')) ?> <?= $nb_unread > 0 ? "({$nb_unread})" : '' ?></span>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="../chatbot.php" class="ef-quick-btn">
                    <i class="fas fa-robot"></i>
                    <span><?= htmlspecialchars(t('chatbot')) ?></span>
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
            canvasId: 'studentSubjectsChart',
            isEmpty: !D.subjects.labels.length,
            build: function (P) {
                const colors = D.subjects.values.map(function (v) {
                    return v >= 10 ? P.blue : P.amber;
                });
                return {
                    type: 'bar',
                    data: {
                        labels: D.subjects.labels,
                        datasets: [{
                            label: D.labels.avg,
                            data: D.subjects.values,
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
            canvasId: 'studentDevoirsChart',
            isEmpty: (D.devoirs.submitted + D.devoirs.pending + D.devoirs.rakitra) === 0,
            build: function (P) {
                return {
                    type: 'doughnut',
                    data: {
                        labels: [D.labels.submitted, D.labels.pending, D.labels.rakitra],
                        datasets: [{
                            data: [D.devoirs.submitted, D.devoirs.pending, D.devoirs.rakitra],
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
            canvasId: 'studentTimelineChart',
            isEmpty: !D.timeline.labels.length,
            build: function (P) {
                return {
                    type: 'line',
                    data: {
                        labels: D.timeline.labels,
                        datasets: [{
                            label: D.labels.note,
                            data: D.timeline.values,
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
                            y: { beginAtZero: true, max: 20 },
                        },
                    },
                };
            },
        },
        {
            canvasId: 'studentStandingChart',
            isEmpty: (D.standing.paid + D.standing.unpaid + D.standing.absences + D.standing.retards) === 0,
            build: function (P) {
                return {
                    type: 'bar',
                    data: {
                        labels: [D.labels.paid, D.labels.unpaid, D.labels.absences, D.labels.retards],
                        datasets: [{
                            label: D.labels.count,
                            data: [D.standing.paid, D.standing.unpaid, D.standing.absences, D.standing.retards],
                            backgroundColor: [P.blue, P.amber, P.amber, P.gray],
                            borderRadius: 8,
                            maxBarThickness: 42,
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
    ]);
})();
</script>
</body>
</html>
