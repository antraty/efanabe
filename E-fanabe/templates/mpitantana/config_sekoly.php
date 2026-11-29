<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/sekoly.php';

$taom_courant = get_taom_pianarana($pdo);
$hafatra = '';

// Changement de l'année scolaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['changer_taom'])) {
    verify_csrf();
    $nouveau_taom = trim($_POST['taom_pianarana'] ?? '');
    if (preg_match('/^\d{4}-\d{4}$/', $nouveau_taom)) {
        set_taom_pianarana($pdo, $nouveau_taom);
        $taom_courant = $nouveau_taom;
        $hafatra = '<div class="alert alert-success"><i class="fas fa-check-circle me-1"></i>Taom-pianarana nanova soa aman-tsara : <strong>' . htmlspecialchars($nouveau_taom) . '</strong></div>';
    } else {
        $hafatra = '<div class="alert alert-danger">Format diso (tokony ho YYYY-YYYY).</div>';
    }
}

// Stats par année
$stats = $pdo->query("SELECT taom_pianarana, COUNT(*) as isa FROM mpianatra GROUP BY taom_pianarana ORDER BY taom_pianarana DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="mg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Config Sekoly — Taom-pianarana</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/../pwa_head.php'; ?>
</head>
<body class="tany-fototra">
<?php include("../loha.php"); ?>
<?php include("../sisiny_mpitantana.php"); ?>
<main class="votoaty" id="votoaty">
<div class="container py-4">
    <h2><i class="fas fa-cog me-2"></i>Fitanterana sekoly — Taom-pianarana</h2>
    <?= $hafatra ?>

    <div class="row g-4">
        <div class="col-md-6">
            <div class="card border-primary">
                <div class="card-header bg-primary text-white fw-bold">
                    <i class="fas fa-calendar-alt me-1"></i>Taom-pianarana ankehitriny
                </div>
                <div class="card-body">
                    <div class="display-6 text-primary mb-3"><?= htmlspecialchars($taom_courant) ?></div>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="changer_taom" value="1">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Ovàna ny taom-pianarana</label>
                            <?= select_taom_pianarana('taom_pianarana', $taom_courant) ?>
                            <small class="text-muted d-block mt-1">
                                Ity no hanampy amin'ny fampidirana mpianatra vaovao sy hafa rehetra.
                            </small>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Ovàna
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header fw-bold">
                    <i class="fas fa-chart-bar me-1"></i>Mpianatra isan'ny taom-pianarana
                </div>
                <div class="card-body p-0">
                    <table class="table mb-0">
                        <thead class="table-light">
                            <tr><th>Taom-pianarana</th><th>Mpianatra</th><th></th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($stats as $s): ?>
                            <tr>
                                <td>
                                    <span class="badge <?= $s['taom_pianarana'] === $taom_courant ? 'bg-primary' : 'bg-secondary' ?>">
                                        <?= htmlspecialchars($s['taom_pianarana'] ?? 'N/A') ?>
                                    </span>
                                    <?php if ($s['taom_pianarana'] === $taom_courant): ?>
                                        <small class="text-primary ms-1">(courant)</small>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= $s['isa'] ?></strong></td>
                                <td>
                                    <a href="lisitra_mpianatra.php?taom_pianarana=<?= urlencode($s['taom_pianarana'] ?? '') ?>"
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($stats)): ?>
                            <tr><td colspan="3" class="text-muted text-center">Tsy misy data.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</main>
<?php include("../tongony.php"); ?>
</body>
<script src="../script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</html>
