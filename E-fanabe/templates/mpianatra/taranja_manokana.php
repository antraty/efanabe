<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('mpianatra');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/sekoly.php';

$id_mpianatra = (int)$_SESSION['id'];
$classe = $_SESSION['kilasy'] ?? '';
$matiere = $_GET['matiere'] ?? 'Matematika';

// Rakitra/Leçons pour cette matière et cette classe
$stmt = $pdo->prepare("SELECT * FROM rakitra WHERE matiere=? AND classe=? ORDER BY date_pub DESC");
$stmt->execute([$matiere, $classe]);
$rakitras = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Devoirs pour cette matière et cette classe
$stmt = $pdo->prepare("SELECT * FROM devoirs WHERE matiere=? AND classe=? ORDER BY date_limite DESC");
$stmt->execute([$matiere, $classe]);
$devoirs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Notes pour cette matière et cet élève
$stmt = $pdo->prepare("SELECT * FROM notes WHERE matiere=? AND id_mpianatra=? ORDER BY date_note DESC");
$stmt->execute([$matiere, $id_mpianatra]);
$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$feedback = '';
if (isset($_GET['rendu']) && $_GET['rendu'] === '1') {
    $feedback = '<div class="alert alert-success"><i class="fas fa-check-circle me-1"></i>' . htmlspecialchars(tr('Lasa soa aman-tsara ny devoir-nao!', 'Votre devoir a été envoyé avec succès !')) . '</div>';
} elseif (isset($_GET['err'])) {
    $feedback = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-1"></i>' . htmlspecialchars(tr('Nisy olana tamin\'ny fandefasana ny rakitra.', 'Erreur lors de l\'envoi du fichier.')) . '</div>';
}
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($matiere) ?> (<?= htmlspecialchars(t('subject')) ?>)</title>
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
    <h2><?= htmlspecialchars($matiere) ?> – <?= htmlspecialchars(t('class')) ?> <?= htmlspecialchars($classe) ?></h2>
    <?= $feedback ?>
    <div class="row mt-4">
        <div class="col-md-8">
            <!-- Devoirs matière -->
            <div class="card mb-3">
                <div class="card-header"><?= htmlspecialchars(tr("Devoirs amin'ity taranja ity", "Devoirs pour cette matière")) ?></div>
                <div class="card-body">
                    <ul class="list-group">
                        <?php foreach($devoirs as $d): ?>
                        <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <strong><?= htmlspecialchars($d['titre'] ?? '') ?></strong><br>
                                <span class="small text-muted"><?= htmlspecialchars(tr('Daty farany :', 'Date limite :')) ?> <?= htmlspecialchars($d['date_limite'] ?? '') ?></span>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <?php if(!empty($d['fichier'])): ?>
                                    <a href="<?= htmlspecialchars(resolve_upload_url($d['fichier'])) ?>" class="btn btn-sm btn-info" target="_blank">
                                        <i class="fas fa-download me-1"></i><?= htmlspecialchars(tr('Alaina', 'Télécharger')) ?>
                                    </a>
                                <?php endif; ?>
                                <?php
                                    $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM devoirs_rendus WHERE id_devoir=? AND id_mpianatra=?");
                                    $stmt2->execute([$d['id'], $id_mpianatra]);
                                    $deja_rendu = $stmt2->fetchColumn();
                                ?>
                                <?php if(!$deja_rendu): ?>
                                    <form method="post" enctype="multipart/form-data" action="rendre_devoir.php?matiere=<?= urlencode($matiere) ?>" class="d-flex flex-column gap-1">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id_devoir" value="<?= (int)$d['id'] ?>">
                                        <input type="file" name="fichier" required class="form-control form-control-sm">
                                        <button class="btn btn-sm btn-success" type="submit"><?= htmlspecialchars(tr('Alefa', 'Envoyer')) ?></button>
                                    </form>
                                <?php else: ?>
                                    <span class="badge bg-success"><?= htmlspecialchars(tr('Efa nalefa', 'Déjà envoyé')) ?></span>
                                <?php endif; ?>
                            </div>
                        </li>
                        <?php endforeach; ?>
                        <?php if(!$devoirs): ?>
                        <li class="list-group-item text-muted"><?= htmlspecialchars(tr('Tsy misy devoir.', 'Aucun devoir.')) ?></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            <!-- Rakitra/Leçons -->
            <div class="card mb-3">
                <div class="card-header"><?= htmlspecialchars(tr('Ireo rakitra misy', 'Leçons & fichiers disponibles')) ?></div>
                <div class="card-body">
                    <ul class="list-group">
                        <?php foreach($rakitras as $r): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><?= htmlspecialchars($r['titre'] ?? '') ?></span>
                            <?php if(!empty($r['fichier'])): ?>
                                <a href="<?= htmlspecialchars(resolve_upload_url($r['fichier'])) ?>" class="btn btn-sm btn-primary ms-2" target="_blank">
                                    <i class="fas fa-download me-1"></i><?= htmlspecialchars(tr('Alaina', 'Télécharger')) ?>
                                </a>
                            <?php endif; ?>
                        </li>
                        <?php endforeach; ?>
                        <?php if(!$rakitras): ?>
                        <li class="list-group-item text-muted"><?= htmlspecialchars(tr('Tsy misy rakitra.', 'Aucun fichier disponible.')) ?></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
        <!-- Notes matière -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header"><?= htmlspecialchars(tr('Naoty', 'Notes')) ?> (<?= htmlspecialchars($matiere) ?>)</div>
                <div class="card-body">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th><?= htmlspecialchars(tr('Naoty', 'Note')) ?></th>
                                <th><?= htmlspecialchars(tr('Daty', 'Date')) ?></th>
                                <th><?= htmlspecialchars(tr('Karazany', 'Type')) ?></th>
                                <th><?= htmlspecialchars(tr('Fanamarihana', 'Appréciation')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach($notes as $n): ?>
                            <tr>
                                <td><?= htmlspecialchars($n['note'] ?? '') ?></td>
                                <td><?= htmlspecialchars($n['date_note'] ?? '') ?></td>
                                <td><?= htmlspecialchars($n['type_note'] ?? '') ?></td>
                                <td><?= htmlspecialchars($n['appreciation'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if(!$notes): ?>
                        <tr><td colspan="4" class="text-muted"><?= htmlspecialchars(tr('Tsy misy naoty.', 'Aucune note.')) ?></td></tr>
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
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../script.js"></script>
</body>
</html>
