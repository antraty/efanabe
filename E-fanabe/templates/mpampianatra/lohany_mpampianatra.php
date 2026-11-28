<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('mpampianatra');
require_once __DIR__ . '/../../config/db.php';

$prof_id  = $_SESSION['id'];
$prof_nom = $_SESSION['anarana'] ?? 'Professeur';
$taranja  = $_SESSION['taranja'] ?? $_SESSION['matiere'] ?? 'Taranja';

// Vaovao récents pour mpampianatra
$vaovao_list = [];
try {
    $sv = $pdo->prepare("SELECT lohateny, votoaty, daty FROM vaovao
        WHERE mpandray IN ('rehetra','mpampianatra') ORDER BY daty DESC LIMIT 5");
    $sv->execute();
    $vaovao_list = $sv->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Nombre de devoirs non notés (notes = NULL ou count devoirs_rendus non corrigés)
$nb_devoir = 0;
try {
    $sd = $pdo->prepare("SELECT COUNT(*) FROM devoirs_rendus dr
        JOIN devoirs d ON dr.devoir_id = d.id
        WHERE d.mpampianatra_id = ? AND dr.naoty IS NULL");
    $sd->execute([$prof_id]);
    $nb_devoir = (int)$sd->fetchColumn();
} catch (Exception $e) {}

// Fandaharana de ce jour
$fandaharana_ahy = [];
try {
    $days = ['Alahady','Alatsinainy','Talata','Alarobia','Alakamisy','Zoma','Asabotsy'];
    $today = $days[(int)date('w')];
    $sf = $pdo->prepare("SELECT f.*, k.anarana AS kilasy_anarana FROM fandaharana f
        LEFT JOIN kilasy k ON f.kilasy_id = k.id
        WHERE f.mpampianatra_id = ? AND f.andro = ?
        ORDER BY f.ora_fiandohana");
    $sf->execute([$prof_id, $today]);
    $fandaharana_ahy = $sf->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Mes dernières notes saisies
$naoty_farany = [];
try {
    $sn = $pdo->prepare("SELECT n.naoty, n.daty, n.telovolana, m.anarana, m.fanampiny, d.lohateny
        FROM naoty n
        JOIN mpianatra m ON n.mpianatra_id = m.id
        LEFT JOIN devoirs d ON n.devoir_id = d.id
        WHERE n.mpampianatra_id = ?
        ORDER BY n.daty DESC, n.id DESC LIMIT 5");
    $sn->execute([$prof_id]);
    $naoty_farany = $sn->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="mg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Fanabe - Mpampianatra</title>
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
            <h2 class="mb-4"><i class="fas fa-chalkboard-teacher text-primary me-2"></i>Pejy fandraisana – Mpampianatra</h2>

            <div class="alert alert-info mb-4">
                <i class="fas fa-info-circle me-2"></i>
                Miarahaba anao <strong><?= htmlspecialchars($prof_nom) ?></strong> !
                Taranja: <b><?= htmlspecialchars($taranja) ?></b>
                <?php if ($nb_devoir > 0): ?>
                    &nbsp;|&nbsp;<span class="badge bg-warning text-dark"><?= $nb_devoir ?> devoir(s) tsy naoty mbola</span>
                <?php endif; ?>
            </div>

            <div class="row g-3">
                <!-- Fandaharana aujourd'hui -->
                <div class="col-md-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-header bg-primary text-white">
                            <i class="fas fa-calendar-day me-2"></i>Fandaharana androany
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($fandaharana_ahy)): ?>
                                <p class="text-muted text-center py-3 px-3">Tsy misy fandaharana androany.</p>
                            <?php else: ?>
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($fandaharana_ahy as $f): ?>
                                        <li class="list-group-item">
                                            <i class="fas fa-clock text-primary me-1"></i>
                                            <?= htmlspecialchars($f['ora_fiandohana']) ?> – <?= htmlspecialchars($f['ora_famaranana']) ?>
                                            <br><small class="text-muted"><?= htmlspecialchars($f['kilasy_anarana'] ?? $f['kilasy_id'] ?? '') ?> | <?= htmlspecialchars($f['salle'] ?? '') ?></small>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer">
                            <a href="fandaharam_potoana_mpampianatra.php" class="btn btn-sm btn-outline-primary w-100">Jereo rehetra</a>
                        </div>
                    </div>
                </div>

                <!-- Vaovao -->
                <div class="col-md-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-header bg-warning text-dark">
                            <i class="fas fa-envelope-open-text me-2"></i>Vaovao farany
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($vaovao_list)): ?>
                                <p class="text-muted text-center py-3 px-3">Tsy misy vaovao.</p>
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
                            <a href="vaovao.php" class="btn btn-sm btn-outline-warning w-100">Vaovao rehetra</a>
                        </div>
                    </div>
                </div>

                <!-- Dernières notes saisies -->
                <div class="col-md-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-header bg-success text-white">
                            <i class="fas fa-star me-2"></i>Naoty farany nomena
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($naoty_farany)): ?>
                                <p class="text-muted text-center py-3 px-3">Tsy misy naoty mbola.</p>
                            <?php else: ?>
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($naoty_farany as $n): ?>
                                        <li class="list-group-item d-flex justify-content-between">
                                            <span><?= htmlspecialchars($n['anarana'].' '.$n['fanampiny']) ?></span>
                                            <span class="badge bg-primary"><?= htmlspecialchars($n['naoty']) ?>/20</span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer">
                            <a href="naoty_omena.php" class="btn btn-sm btn-outline-success w-100">Ampidiro naoty</a>
                        </div>
                    </div>
                </div>
            </div><!-- /row -->

            <!-- Raccourcis rapides -->
            <div class="row g-3 mt-2">
                <div class="col-6 col-md-3">
                    <a href="naoty_omena.php" class="btn btn-outline-primary w-100 py-3">
                        <i class="fas fa-pen fa-lg d-block mb-1"></i> Ampidiro naoty
                    </a>
                </div>
                <div class="col-6 col-md-3">
                    <a href="rendre_devoir.php" class="btn btn-outline-secondary w-100 py-3">
                        <i class="fas fa-file-upload fa-lg d-block mb-1"></i> Devoirs
                    </a>
                </div>
                <div class="col-6 col-md-3">
                    <a href="fandaharam_potoana_mpampianatra.php" class="btn btn-outline-info w-100 py-3">
                        <i class="fas fa-calendar fa-lg d-block mb-1"></i> Fandaharam-potoana
                    </a>
                </div>
                <div class="col-6 col-md-3">
                    <a href="rakitra.php" class="btn btn-outline-success w-100 py-3">
                        <i class="fas fa-folder-open fa-lg d-block mb-1"></i> Rakitra / Cours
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
