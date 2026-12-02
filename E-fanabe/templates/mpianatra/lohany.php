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

// Dernières notes de l'élève (table notes)
$naoty_farany = [];
try {
    $sn = $pdo->prepare("SELECT note, date_note, telovolana, matiere, type_note
        FROM notes
        WHERE id_mpianatra = ?
        ORDER BY date_note DESC, id DESC LIMIT 5");
    $sn->execute([$mp_id]);
    $naoty_farany = $sn->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

// Statut écolage du dernier paiement / mois en cours
$ecolage_statut = null;
try {
    $se = $pdo->prepare("SELECT volana, taona, efa_voaloa, daty_voaloa FROM ecolage WHERE id_mpianatra = ? ORDER BY id DESC LIMIT 1");
    $se->execute([$mp_id]);
    $ecolage_statut = $se->fetch(PDO::FETCH_ASSOC);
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
    <div class="container-fluid">
        <div class="takelaka-fandraisana">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <h2 class="mb-0">
                    <i class="fas fa-graduation-cap text-primary me-2"></i>
                    <?= htmlspecialchars(tr('Tongasoa', 'Bienvenue')) ?> <?= htmlspecialchars($nom) ?>
                    <small class="text-muted fs-5">(<?= htmlspecialchars($kilasy) ?>)</small>
                </h2>
                <?php if ($nb_unread > 0): ?>
                    <a href="hafatra.php" class="btn btn-sm btn-danger">
                        <i class="fas fa-envelope me-1"></i> <?= $nb_unread ?> <?= htmlspecialchars(tr('hafatra vaovao', 'nouveau(x) message(s)')) ?>
                    </a>
                <?php endif; ?>
            </div>

            <?php if ($ecolage_statut): ?>
                <?php if ((int)$ecolage_statut['efa_voaloa'] === 1): ?>
                    <div class="alert alert-success d-flex align-items-center">
                        <i class="fas fa-check-circle fa-2x me-3"></i>
                        <div><?= htmlspecialchars(tr('Ecolage', 'Écolage')) ?> (<?= htmlspecialchars($ecolage_statut['volana'].' '.$ecolage_statut['taona']) ?>): <strong><?= htmlspecialchars(tr('efa voaloa', 'payé')) ?></strong>. <?= htmlspecialchars(tr('Misaotra!', 'Merci !')) ?></div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning d-flex align-items-center">
                        <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
                        <div><?= htmlspecialchars(tr('Ecolage', 'Écolage')) ?> (<?= htmlspecialchars($ecolage_statut['volana'].' '.$ecolage_statut['taona']) ?>): <strong><?= htmlspecialchars(tr('tsy mbola voaloa', 'non payé')) ?></strong>.</div>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="alert alert-info d-flex align-items-center">
                    <i class="fas fa-coins fa-2x me-3"></i>
                    <div><?= htmlspecialchars(tr('Tsy mbola misy fandoavana écolage voasoratra.', 'Aucun paiement d\'écolage enregistré.')) ?></div>
                </div>
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-md-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-header bg-primary text-white">
                            <i class="fas fa-calendar-day me-2"></i><?= htmlspecialchars(tr('Fandaharana manaraka', 'Prochains cours')) ?>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($fandaharana_kilasy)): ?>
                                <p class="text-muted text-center py-3 px-3"><?= htmlspecialchars(tr('Tsy misy fandaharana manaraka.', 'Aucun cours à venir.')) ?></p>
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
                        <div class="card-footer">
                            <a href="fandaharam_potoana.php" class="btn btn-sm btn-outline-primary w-100"><?= htmlspecialchars(tr('Fandaharana rehetra', 'Tout l\'emploi du temps')) ?></a>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-header bg-success text-white">
                            <i class="fas fa-star me-2"></i><?= htmlspecialchars(tr('Naoty farany', 'Dernières notes')) ?>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($naoty_farany)): ?>
                                <p class="text-muted text-center py-3 px-3"><?= htmlspecialchars(tr('Tsy mbola misy naoty.', 'Aucune note.')) ?></p>
                            <?php else: ?>
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($naoty_farany as $n): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <span>
                                                <?= htmlspecialchars($n['matiere']) ?>
                                                <br><small class="text-muted">T<?= htmlspecialchars($n['telovolana'] ?? '?') ?> – <?= !empty($n['date_note']) ? date('d/m', strtotime($n['date_note'])) : '' ?></small>
                                            </span>
                                            <span class="badge bg-<?= (float)$n['note'] >= 10 ? 'success' : 'danger' ?> fs-6">
                                                <?= htmlspecialchars($n['note']) ?>/20
                                            </span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer">
                            <a href="bulletin.php" class="btn btn-sm btn-outline-success w-100"><?= htmlspecialchars(tr('Jereo bulletin', 'Voir le bulletin')) ?></a>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-header bg-warning text-dark">
                            <i class="fas fa-bell me-2"></i><?= htmlspecialchars(tr('Fampahafantarana', 'Actualités')) ?>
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
                    </div>
                </div>
            </div>

            <div class="row g-3 mt-2">
                <div class="col-6 col-md-3">
                    <a href="naoty.php" class="btn btn-outline-primary w-100 py-3">
                        <i class="fas fa-list-ol fa-lg d-block mb-1"></i> <?= htmlspecialchars(t('my_grades')) ?>
                    </a>
                </div>
                <div class="col-6 col-md-3">
                    <a href="bulletin.php" class="btn btn-outline-success w-100 py-3">
                        <i class="fas fa-file-alt fa-lg d-block mb-1"></i> <?= htmlspecialchars(tr('Bulletin', 'Bulletin')) ?>
                    </a>
                </div>
                <div class="col-6 col-md-3">
                    <a href="hafatra.php" class="btn btn-outline-danger w-100 py-3">
                        <i class="fas fa-comments fa-lg d-block mb-1"></i> <?= htmlspecialchars(t('messages')) ?> <?= $nb_unread > 0 ? "({$nb_unread})" : '' ?>
                    </a>
                </div>
                <div class="col-6 col-md-3">
                    <a href="../chatbot.php" class="btn btn-outline-secondary w-100 py-3">
                        <i class="fas fa-robot fa-lg d-block mb-1"></i> <?= htmlspecialchars(t('chatbot')) ?>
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
