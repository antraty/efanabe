<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('mpampianatra');
require_once __DIR__ . '/../../config/db.php';

// Pas de filtre semaine : on récupère tout ce qui concerne les professeurs
$stmt = $pdo->prepare("
    SELECT * FROM vaovao 
    WHERE (mpandray='rehetra' OR mpandray='mpampianatra')
    ORDER BY daty DESC, ora DESC
");
$stmt->execute();
$actu = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(tr('Vaovao mpampianatra', 'Actualités professeur')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/../pwa_head.php'; ?>
</head>
<body class="tany-fototra">
    <?php include("../loha.php"); ?>
    <?php include("../sisiny_mpampianatra.php"); ?>
<main class="votoaty" id="votoaty">
<div class="container py-4">
    <h2><i class="fas fa-newspaper me-2"></i><?= htmlspecialchars(tr('Vaovao sy Fampandrenesana rehetra', 'Toutes les actualités et annonces')) ?></h2>
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0"><?= htmlspecialchars(tr("Fanavaozam-baovao avy amin'ny sekoly", "Actualités de l'établissement")) ?></h5>
        </div>
        <div class="card-body">
            <ul class="list-group list-group-flush">
            <?php foreach ($actu as $v): ?>
                <li class="list-group-item">
                    <strong><?= date('d/m/Y', strtotime($v['daty'])) ?> <?= substr($v['ora'],0,5) ?> :</strong>
                    <b><?= htmlspecialchars($v['lohateny']) ?></b>
                    <br>
                    <?= nl2br(htmlspecialchars($v['votoaty'])) ?>
                </li>
            <?php endforeach; ?>
            <?php if (!$actu): ?>
                <li class="list-group-item text-muted"><?= htmlspecialchars(tr('Tsy misy vaovao.', 'Aucune actualité.')) ?></li>
            <?php endif; ?>
            </ul>
        </div>
    </div>
</div>
</main>
<?php include("../tongony.php"); ?>
</body>
<script src="../script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</html>