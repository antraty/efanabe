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
try {
    $sd = $pdo->prepare("SELECT COUNT(*) FROM devoirs_rendus dr
        JOIN devoirs d ON dr.id_devoir = d.id
        WHERE d.id_prof = ? AND (dr.appreciation IS NULL OR dr.appreciation = '')");
    $sd->execute([$prof_id]);
    $nb_devoir = (int)$sd->fetchColumn();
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
try {
    $sn = $pdo->prepare("SELECT n.note, n.date_note, n.telovolana, n.matiere, m.anarana, m.fanampiny
        FROM notes n
        JOIN mpianatra m ON n.id_mpianatra = m.id
        WHERE n.id_prof = ?
        ORDER BY n.date_note DESC, n.id DESC LIMIT 5");
    $sn->execute([$prof_id]);
    $naoty_farany = $sn->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}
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
    <div class="container-fluid">
        <div class="takelaka-fandraisana">
            <h2 class="mb-4"><i class="fas fa-chalkboard-teacher text-primary me-2"></i><?= htmlspecialchars(tr('Pejy fandraisana – Mpampianatra', 'Tableau de bord – Professeur')) ?></h2>

            <div class="alert alert-info mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <i class="fas fa-info-circle me-2"></i>
                    <?= htmlspecialchars(tr('Miarahaba anao', 'Bonjour')) ?> <strong><?= htmlspecialchars($prof_nom) ?></strong> !
                    <?= htmlspecialchars(t('subject')) ?> :
                    <?php foreach ($tarianja_rehetra as $t): ?>
                        <a href="naoty_omena.php?matiere=<?= urlencode($t) ?>" class="badge bg-primary text-decoration-none"><?= htmlspecialchars($t) ?></a>
                    <?php endforeach; ?>
                    <?php if ($nb_devoir > 0): ?>
                        &nbsp;|&nbsp;<span class="badge bg-warning text-dark"><?= $nb_devoir ?> <?= htmlspecialchars(tr('devoir(s) mbola tsy voahitsy', 'devoir(s) à corriger')) ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($nb_unread > 0): ?>
                    <a href="hafatra.php" class="btn btn-sm btn-danger">
                        <i class="fas fa-envelope me-1"></i> <?= $nb_unread ?> <?= htmlspecialchars(tr('hafatra vaovao', 'nouveau(x) message(s)')) ?>
                    </a>
                <?php endif; ?>
            </div>

            <div class="row g-3">
                <div class="col-md-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-header bg-primary text-white">
                            <i class="fas fa-calendar-day me-2"></i><?= htmlspecialchars(tr('Fandaharana manaraka', 'Prochains cours / événements')) ?>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($fandaharana_ahy)): ?>
                                <p class="text-muted text-center py-3 px-3"><?= htmlspecialchars(tr('Tsy misy fandaharana manaraka.', 'Aucun événement à venir.')) ?></p>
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
                        <div class="card-footer">
                            <a href="fandaharam_potoana_mpampianatra.php" class="btn btn-sm btn-outline-primary w-100"><?= htmlspecialchars(tr('Jereo rehetra', 'Voir tout')) ?></a>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-header bg-warning text-dark">
                            <i class="fas fa-envelope-open-text me-2"></i><?= htmlspecialchars(tr('Vaovao farany', 'Dernières actualités')) ?>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($vaovao_list)): ?>
                                <p class="text-muted text-center py-3 px-3"><?= htmlspecialchars(tr('Tsy misy vaovao.', 'Aucune actualité.')) ?></p>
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
                        <div class="card-footer">
                            <a href="vaovao.php" class="btn btn-sm btn-outline-warning w-100"><?= htmlspecialchars(tr('Vaovao rehetra', 'Toutes les actualités')) ?></a>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-header bg-success text-white">
                            <i class="fas fa-star me-2"></i><?= htmlspecialchars(tr('Naoty farany nomena', 'Dernières notes saisies')) ?>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($naoty_farany)): ?>
                                <p class="text-muted text-center py-3 px-3"><?= htmlspecialchars(tr('Tsy mbola misy naoty.', 'Aucune note saisie.')) ?></p>
                            <?php else: ?>
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($naoty_farany as $n): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <span><?= htmlspecialchars($n['anarana'].' '.$n['fanampiny']) ?>
                                                <br><small class="text-muted"><?= htmlspecialchars($n['matiere']) ?></small>
                                            </span>
                                            <span class="badge bg-primary"><?= htmlspecialchars($n['note']) ?>/20</span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer">
                            <a href="naoty_omena.php" class="btn btn-sm btn-outline-success w-100"><?= htmlspecialchars(tr('Ampidiro naoty', 'Saisir des notes')) ?></a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mt-2">
                <div class="col-6 col-md-3">
                    <a href="naoty_omena.php" class="btn btn-outline-primary w-100 py-3">
                        <i class="fas fa-pen fa-lg d-block mb-1"></i> <?= htmlspecialchars(tr('Ampidiro naoty', 'Saisir des notes')) ?>
                    </a>
                </div>
                <div class="col-6 col-md-3">
                    <a href="hafatra.php" class="btn btn-outline-danger w-100 py-3">
                        <i class="fas fa-comments fa-lg d-block mb-1"></i> <?= htmlspecialchars(t('messages')) ?> <?= $nb_unread > 0 ? "({$nb_unread})" : '' ?>
                    </a>
                </div>
                <div class="col-6 col-md-3">
                    <a href="fandaharam_potoana_mpampianatra.php" class="btn btn-outline-info w-100 py-3">
                        <i class="fas fa-calendar fa-lg d-block mb-1"></i> <?= htmlspecialchars(t('schedule')) ?>
                    </a>
                </div>
                <div class="col-6 col-md-3">
                    <a href="rakitra.php" class="btn btn-outline-success w-100 py-3">
                        <i class="fas fa-folder-open fa-lg d-block mb-1"></i> <?= htmlspecialchars(t('files_courses')) ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</main>
<?php include("../tongony.php"); ?>
<script src="../script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
