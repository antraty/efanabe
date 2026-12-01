<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('mpianatra');
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['id']) || $_SESSION['profil'] !== 'mpianatra') {
    header('Location: ../fidirana.php');
    exit;
}

$id_mpianatra = (int)$_SESSION['id'];
$classe = $_SESSION['kilasy'] ?? '';
$matiere = $_GET['matiere'] ?? 'Matematika';

// Helper pour résoudre l'URL d'un fichier uploadé
function resolve_upload_url(string $path): string {
    if ($path === '') return '';
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
        return $path;
    }
    if (file_exists(__DIR__ . '/' . $path)) {
        return $path;
    }
    return '../mpampianatra/' . $path;
}

// Rakitra/Leçons pour cette matière et cette classe
$stmt = $pdo->prepare("SELECT * FROM rakitra WHERE matiere=? AND classe=? ORDER BY date_pub DESC, id DESC");
$stmt->execute([$matiere, $classe]);
$rakitras = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Devoirs pour cette matière et cette classe
$stmt = $pdo->prepare("SELECT * FROM devoirs WHERE matiere=? AND classe=? ORDER BY date_limite DESC, id DESC");
$stmt->execute([$matiere, $classe]);
$devoirs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Devoirs déjà rendus par cet élève (indexés par id_devoir)
$rendus_map = [];
$stmtR = $pdo->prepare("SELECT * FROM devoirs_rendus WHERE id_mpianatra=?");
$stmtR->execute([$id_mpianatra]);
foreach ($stmtR->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $rendus_map[(int)$r['id_devoir']] = $r;
}

// Notes pour cette matière et cet élève
$stmt = $pdo->prepare("SELECT * FROM notes WHERE matiere=? AND id_mpianatra=? ORDER BY date_note DESC");
$stmt->execute([$matiere, $id_mpianatra]);
$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$msg_ok = isset($_GET['ok']) ? '<div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-1"></i>Devoir voaray soa aman-tsara!<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>' : '';
$msg_err = '';
if (isset($_GET['err'])) {
    $msg_err = '<div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-triangle me-1"></i>Nisy olana tamin\'ny fandefasana ny rakitra. Hamarino ny haben\'ny rakitra na andramo indray.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}
?>
<!DOCTYPE html>
<html lang="mg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($matiere) ?> (Matière)</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/../pwa_head.php'; ?>
</head>
<body class="tany-fototra">
<?php
include("../loha.php");
include("../sisiny_mpianatra.php");
?>
<main class="votoaty" id="votoaty">
<div class="container py-4">
    <h2><i class="fas fa-book-open text-primary me-2"></i><?= htmlspecialchars($matiere) ?> – Kilasy <?= htmlspecialchars($classe) ?></h2>
    <?= $msg_ok ?>
    <?= $msg_err ?>

    <div class="row mt-4 g-3">
        <div class="col-md-8">
            <!-- Devoirs matière -->
            <div class="card mb-3">
                <div class="card-header bg-primary text-white fw-bold">
                    <i class="fas fa-tasks me-1"></i>Devoirs amin'ity matière ity
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <?php foreach ($devoirs as $d):
                            $rendu = $rendus_map[(int)$d['id']] ?? null;
                            $devoir_url = !empty($d['fichier']) ? resolve_upload_url($d['fichier']) : '';
                        ?>
                        <li class="list-group-item py-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                <div>
                                    <strong class="fs-6"><?= htmlspecialchars($d['titre'] ?? '') ?></strong>
                                    <?php if (!empty($d['date_limite'])): ?>
                                        <span class="badge bg-info text-dark ms-2">
                                            <i class="fas fa-clock me-1"></i>Daty farany : <?= htmlspecialchars($d['date_limite']) ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if (!empty($d['description'])): ?>
                                        <p class="small text-muted mb-1 mt-1"><?= nl2br(htmlspecialchars($d['description'])) ?></p>
                                    <?php endif; ?>
                                </div>
                                <?php if ($devoir_url): ?>
                                    <a href="<?= htmlspecialchars($devoir_url) ?>" class="btn btn-sm btn-outline-primary" target="_blank" download>
                                        <i class="fas fa-download me-1"></i>Télécharger devoir
                                    </a>
                                <?php endif; ?>
                            </div>

                            <div class="mt-2 pt-2 border-top">
                                <?php if (!$rendu): ?>
                                    <form method="post" enctype="multipart/form-data" action="rendre_devoir.php?matiere=<?= urlencode($matiere) ?>" class="d-flex flex-wrap align-items-center gap-2">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id_devoir" value="<?= (int)$d['id'] ?>">
                                        <input type="file" name="fichier" required class="form-control form-control-sm" style="max-width:280px;">
                                        <button class="btn btn-sm btn-success" type="submit">
                                            <i class="fas fa-paper-plane me-1"></i>Handefa valiny
                                        </button>
                                    </form>
                                <?php else:
                                    $rendu_url = !empty($rendu['fichier']) ? resolve_upload_url($rendu['fichier']) : '';
                                ?>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <span class="badge bg-success"><i class="fas fa-check me-1"></i>Efa nalefa (<?= htmlspecialchars($rendu['date_envoi'] ?? '') ?>)</span>
                                        <?php if ($rendu_url): ?>
                                            <a href="<?= htmlspecialchars($rendu_url) ?>" class="btn btn-sm btn-outline-secondary" target="_blank" download>
                                                <i class="fas fa-file-download me-1"></i>Ny valiny nalefako
                                            </a>
                                        <?php endif; ?>
                                        <?php if (!empty($rendu['appreciation'])): ?>
                                            <span class="badge bg-warning text-dark">Fanamarihana: <?= htmlspecialchars($rendu['appreciation']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </li>
                        <?php endforeach; ?>
                        <?php if (!$devoirs): ?>
                        <li class="list-group-item text-muted">Tsy misy devoir.</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

            <!-- Rakitra/Leçons -->
            <div class="card mb-3">
                <div class="card-header bg-warning text-dark fw-bold">
                    <i class="fas fa-folder-open me-1"></i>Ireo rakitra / lesona misy
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <?php foreach ($rakitras as $r):
                            $rakitra_url = !empty($r['fichier']) ? resolve_upload_url($r['fichier']) : '';
                        ?>
                        <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <strong><?= htmlspecialchars($r['titre'] ?? '') ?></strong>
                                <?php if (!empty($r['date_pub'])): ?>
                                    <small class="text-muted ms-2"><?= htmlspecialchars($r['date_pub']) ?></small>
                                <?php endif; ?>
                            </div>
                            <?php if ($rakitra_url): ?>
                                <a href="<?= htmlspecialchars($rakitra_url) ?>" class="btn btn-sm btn-primary" target="_blank" download>
                                    <i class="fas fa-download me-1"></i>Télécharger
                                </a>
                            <?php endif; ?>
                        </li>
                        <?php endforeach; ?>
                        <?php if (!$rakitras): ?>
                        <li class="list-group-item text-muted">Tsy misy rakitra.</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Notes matière -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header fw-bold"><i class="fas fa-star text-warning me-1"></i>Naoty (<?= htmlspecialchars($matiere) ?>)</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="table-light">
                                <tr><th>Naoty</th><th>Daty</th><th>Karazana</th><th>Fanamarihana</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($notes as $n): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($n['note'] ?? '') ?></strong>/20</td>
                                    <td><?= htmlspecialchars($n['date_note'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($n['type_note'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($n['appreciation'] ?? '') ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$notes): ?>
                            <tr><td colspan="4" class="text-muted text-center py-3">Tsy misy naoty.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</main>
<?php include("../tongony.php"); ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../script.js"></script>
</body>
</html>
