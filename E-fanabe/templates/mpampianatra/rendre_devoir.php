<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('mpampianatra');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/sekoly.php';

$id_prof = (int)$_SESSION['id'];
$info = '';

// Enregistrer une appréciation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_appreciation'])) {
    verify_csrf();
    $rendu_id = (int)($_POST['rendu_id'] ?? 0);
    $appreciation = trim($_POST['appreciation'] ?? '');
    if ($rendu_id > 0) {
        $upd = $pdo->prepare("UPDATE devoirs_rendus dr
            JOIN devoirs d ON dr.id_devoir = d.id
            SET dr.appreciation = ?
            WHERE dr.id = ? AND d.id_prof = ?");
        $upd->execute([$appreciation, $rendu_id, $id_prof]);
        $info = '<div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-1"></i>Fanamarihana voatahiry!<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}

$classes = $pdo->query("SELECT DISTINCT kilasy FROM mpianatra ORDER BY kilasy")->fetchAll(PDO::FETCH_COLUMN);
$matieres = get_taranja_mpampianatra($pdo, $id_prof);
if (empty($matieres) && !empty($_SESSION['matiere'])) {
    $matieres = [$_SESSION['matiere']];
}

$classe = $_GET['classe'] ?? '';
$matiere = $_GET['matiere'] ?? '';

$where = ["d.id_prof = ?"];
$params = [$id_prof];
if ($classe !== '') {
    $where[] = "d.classe = ?";
    $params[] = $classe;
}
if ($matiere !== '') {
    $where[] = "d.matiere = ?";
    $params[] = $matiere;
}

$sql = "SELECT dr.id AS rendu_id, dr.fichier, dr.date_envoi, dr.appreciation,
               d.titre, d.matiere, d.classe, d.date_limite,
               m.anarana, m.fanampiny
        FROM devoirs_rendus dr
        JOIN devoirs d ON dr.id_devoir = d.id
        JOIN mpianatra m ON dr.id_mpianatra = m.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY dr.date_envoi DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rendus = $stmt->fetchAll(PDO::FETCH_ASSOC);

function resolve_devoir_rendu_url(string $path): string {
    if ($path === '') return '';
    if (file_exists(__DIR__ . '/' . $path)) return $path;
    if (file_exists(__DIR__ . '/../mpianatra/' . $path)) return '../mpianatra/' . $path;
    return $path;
}
?>
<!DOCTYPE html>
<html lang="mg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Devoirs nalefan'ny mpianatra</title>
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
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0"><i class="fas fa-file-upload text-primary me-2"></i>Devoirs nalefan'ny mpianatra</h2>
        <a href="rakitra.php" class="btn btn-primary btn-sm">
            <i class="fas fa-plus me-1"></i>Hanampy devoir / rakitra
        </a>
    </div>

    <?= $info ?>

    <form method="get" class="row g-2 mb-3 align-items-end">
        <div class="col-auto">
            <label class="form-label mb-1 small fw-bold">Kilasy</label>
            <select name="classe" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Kilasy rehetra</option>
                <?php foreach ($classes as $c): ?>
                    <option value="<?= htmlspecialchars($c) ?>" <?= $classe === $c ? 'selected' : '' ?>><?= htmlspecialchars($c) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto">
            <label class="form-label mb-1 small fw-bold">Taranja</label>
            <select name="matiere" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Taranja rehetra</option>
                <?php foreach ($matieres as $m): ?>
                    <option value="<?= htmlspecialchars($m) ?>" <?= $matiere === $m ? 'selected' : '' ?>><?= htmlspecialchars($m) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto">
            <a href="rendre_devoir.php" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Mpianatra</th>
                            <th>Kilasy</th>
                            <th>Taranja</th>
                            <th>Devoir</th>
                            <th>Daty nalefa</th>
                            <th>Rakitra</th>
                            <th>Fanamarihana (Appréciation)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rendus as $r):
                            $url = resolve_devoir_rendu_url($r['fichier'] ?? '');
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($r['anarana'] . ' ' . $r['fanampiny']) ?></strong></td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars($r['classe']) ?></span></td>
                            <td><span class="badge bg-primary"><?= htmlspecialchars($r['matiere']) ?></span></td>
                            <td><?= htmlspecialchars($r['titre']) ?></td>
                            <td><small class="text-muted"><?= htmlspecialchars($r['date_envoi'] ?? '') ?></small></td>
                            <td>
                                <?php if ($url): ?>
                                    <a href="<?= htmlspecialchars($url) ?>" target="_blank" download class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-download me-1"></i>Télécharger
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="post" class="d-flex gap-1">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="save_appreciation" value="1">
                                    <input type="hidden" name="rendu_id" value="<?= (int)$r['rendu_id'] ?>">
                                    <input type="text" name="appreciation" class="form-control form-control-sm"
                                           value="<?= htmlspecialchars($r['appreciation'] ?? '') ?>" placeholder="Tsara, Tohizo..." style="min-width:130px;">
                                    <button type="submit" class="btn btn-sm btn-success" title="Tehirizo"><i class="fas fa-save"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($rendus)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="fas fa-inbox me-1"></i>Tsy mbola misy devoir nalefan'ny mpianatra.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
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
