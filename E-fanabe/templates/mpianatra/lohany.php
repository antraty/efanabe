<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('mpianatra');
require_once __DIR__ . '/../../config/db.php';

$mp_id  = $_SESSION['id'];
$nom    = $_SESSION['anarana'] ?? '';
$kilasy = $_SESSION['kilasy'] ?? '';

// Vaovao pour mpianatra
$vaovao_list = [];
try {
    $sv = $pdo->prepare("SELECT lohateny, votoaty, daty FROM vaovao
        WHERE mpandray IN ('rehetra','mpianatra',?) ORDER BY daty DESC LIMIT 5");
    $sv->execute([$kilasy]);
    $vaovao_list = $sv->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Dernières notes de l'élève
$naoty_farany = [];
try {
    $sn = $pdo->prepare("SELECT n.naoty, n.daty, n.telovolana, n.taranja, d.lohateny
        FROM naoty n
        LEFT JOIN devoirs d ON n.devoir_id = d.id
        WHERE n.mpianatra_id = ?
        ORDER BY n.daty DESC, n.id DESC LIMIT 5");
    $sn->execute([$mp_id]);
    $naoty_farany = $sn->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Statut écolage du mois en cours
$ecolage_statut = null;
try {
    $mois = date('Y-m');
    $se = $pdo->prepare("SELECT statut, daty FROM ecolage WHERE mpianatra_id = ? AND DATE_FORMAT(daty,'%Y-%m') = ? ORDER BY daty DESC LIMIT 1");
    $se->execute([$mp_id, $mois]);
    $ecolage_statut = $se->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Fandaharana d'aujourd'hui pour la classe
$fandaharana_kilasy = [];
try {
    $days = ['Alahady','Alatsinainy','Talata','Alarobia','Alakamisy','Zoma','Asabotsy'];
    $today = $days[(int)date('w')];
    $sf = $pdo->prepare("SELECT f.ora_fiandohana, f.ora_famaranana, f.taranja, f.salle,
            m.anarana AS mpamp_anarana
        FROM fandaharana f
        LEFT JOIN mpampianatra m ON f.mpampianatra_id = m.id
        LEFT JOIN kilasy k ON f.kilasy_id = k.id
        WHERE k.anarana = ? AND f.andro = ?
        ORDER BY f.ora_fiandohana");
    $sf->execute([$kilasy, $today]);
    $fandaharana_kilasy = $sf->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="mg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Fanabe – Mpianatra</title>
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
            <h2 class="mb-3">
                <i class="fas fa-graduation-cap text-primary me-2"></i>
                Tongasoa <?= htmlspecialchars($nom) ?>
                <small class="text-muted fs-5">(<?= htmlspecialchars($kilasy) ?>)</small>
            </h2>

            <!-- Statut écolage -->
            <?php if ($ecolage_statut): ?>
                <?php if ($ecolage_statut['statut'] === 'naloa'): ?>
                    <div class="alert alert-success d-flex align-items-center">
                        <i class="fas fa-check-circle fa-2x me-3"></i>
                        <div>Ecolage <strong>naloa</strong> androany volana. Misaotra!</div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning d-flex align-items-center">
                        <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
                        <div>Ecolage <strong>tsy naloa</strong> androany volana. Mifandraisa amin'ny fitantanana.</div>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="alert alert-info d-flex align-items-center">
                    <i class="fas fa-coins fa-2x me-3"></i>
                    <div>Tsy mbola misy fandoavana voasoratra androany volana.</div>
                </div>
            <?php endif; ?>

            <div class="row g-3">
                <!-- Fandaharana du jour -->
                <div class="col-md-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-header bg-primary text-white">
                            <i class="fas fa-calendar-day me-2"></i>Fandaharana androany
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($fandaharana_kilasy)): ?>
                                <p class="text-muted text-center py-3 px-3">Tsy misy kilasy androany.</p>
                            <?php else: ?>
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($fandaharana_kilasy as $f): ?>
                                        <li class="list-group-item">
                                            <strong><?= htmlspecialchars($f['taranja']) ?></strong>
                                            <br>
                                            <small class="text-muted">
                                                <i class="fas fa-clock me-1"></i><?= htmlspecialchars($f['ora_fiandohana']) ?>–<?= htmlspecialchars($f['ora_famaranana']) ?>
                                                | <?= htmlspecialchars($f['salle'] ?? '') ?>
                                            </small>
                                            <br><small><?= htmlspecialchars($f['mpamp_anarana'] ?? '') ?></small>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer">
                            <a href="fandaharam_potoana.php" class="btn btn-sm btn-outline-primary w-100">Fandaharana rehetra</a>
                        </div>
                    </div>
                </div>

                <!-- Mes dernières notes -->
                <div class="col-md-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-header bg-success text-white">
                            <i class="fas fa-star me-2"></i>Naoty farany
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($naoty_farany)): ?>
                                <p class="text-muted text-center py-3 px-3">Tsy misy naoty mbola.</p>
                            <?php else: ?>
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($naoty_farany as $n): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <span>
                                                <?= htmlspecialchars($n['taranja'] ?? ($n['lohateny'] ?? 'Devoir')) ?>
                                                <br><small class="text-muted">T<?= htmlspecialchars($n['telovolana'] ?? '?') ?> – <?= date('d/m', strtotime($n['daty'])) ?></small>
                                            </span>
                                            <span class="badge bg-<?= (float)$n['naoty'] >= 10 ? 'success' : 'danger' ?> fs-6">
                                                <?= htmlspecialchars($n['naoty']) ?>/20
                                            </span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer">
                            <a href="bulletin.php" class="btn btn-sm btn-outline-success w-100">Jereo bulletin</a>
                        </div>
                    </div>
                </div>

                <!-- Vaovao -->
                <div class="col-md-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-header bg-warning text-dark">
                            <i class="fas fa-bell me-2"></i>Fampahafantarana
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
                    </div>
                </div>
            </div><!-- /row -->

            <!-- Raccourcis -->
            <div class="row g-3 mt-2">
                <div class="col-6 col-md-3">
                    <a href="naoty.php" class="btn btn-outline-primary w-100 py-3">
                        <i class="fas fa-list-ol fa-lg d-block mb-1"></i> Naoty ahy
                    </a>
                </div>
                <div class="col-6 col-md-3">
                    <a href="bulletin.php" class="btn btn-outline-success w-100 py-3">
                        <i class="fas fa-file-alt fa-lg d-block mb-1"></i> Bulletin
                    </a>
                </div>
                <div class="col-6 col-md-3">
                    <a href="fandaharam_potoana.php" class="btn btn-outline-info w-100 py-3">
                        <i class="fas fa-calendar fa-lg d-block mb-1"></i> Fandaharam-potoana
                    </a>
                </div>
                <div class="col-6 col-md-3">
                    <a href="../chatbot.php" class="btn btn-outline-secondary w-100 py-3">
                        <i class="fas fa-robot fa-lg d-block mb-1"></i> Boty Malagasy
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
