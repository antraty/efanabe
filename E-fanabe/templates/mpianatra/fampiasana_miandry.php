<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('mpianatra');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/sekoly.php';

$classe = $_SESSION['kilasy'] ?? '';
$id_mpianatra = (int)$_SESSION['id'];

// Devoirs non rendus par l'élève
$stmt = $pdo->prepare("
    SELECT d.*, 'devoir' as type_fampiasana FROM devoirs d
    WHERE d.classe=?
      AND NOT EXISTS (
        SELECT 1 FROM devoirs_rendus dr
        WHERE dr.id_devoir = d.id AND dr.id_mpianatra = ?
      )
    ORDER BY d.date_limite DESC
");
$stmt->execute([$classe, $id_mpianatra]);
$devoirs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Leçons (rakitra) pour la classe
$stmt = $pdo->prepare("SELECT r.*, 'rakitra' as type_fampiasana FROM rakitra r WHERE r.classe=? ORDER BY r.date_pub DESC");
$stmt->execute([$classe]);
$lecons = $stmt->fetchAll(PDO::FETCH_ASSOC);

$fampiasana = array_merge($devoirs, $lecons);

usort($fampiasana, function($a, $b) {
    $dateA = $a['type_fampiasana'] === 'devoir' ? ($a['date_limite'] ?? '') : ($a['date_pub'] ?? '');
    $dateB = $b['type_fampiasana'] === 'devoir' ? ($b['date_limite'] ?? '') : ($b['date_pub'] ?? '');
    if ($dateA === '' && $dateB === '') return 0;
    if ($dateA === '') return 1;
    if ($dateB === '') return -1;
    return strcmp($dateB, $dateA);
});
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(tr('Fampiasana & Lesona miandry', 'Devoirs & Leçons en attente')) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/../pwa_head.php'; ?>
</head>
<body class="tany-fototra">
<?php include("../loha.php"); include("../sisiny_mpianatra.php"); ?>
<main class="votoaty" id="votoaty">
<div class="container py-4">
    <h2><?= htmlspecialchars(tr('Ireo fampiasana/devoirs & leçons miandry', 'Devoirs & leçons en attente')) ?> (<?= htmlspecialchars(t('class')) ?> <?= htmlspecialchars($classe) ?>)</h2>
    <div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th><?= htmlspecialchars(tr('Karazany', 'Type')) ?></th>
                <th><?= htmlspecialchars(t('subject')) ?></th>
                <th><?= htmlspecialchars(tr('Lohateny', 'Titre')) ?></th>
                <th><?= htmlspecialchars(tr('Daty farany fandefasana', 'Date limite / publication')) ?></th>
                <th><?= htmlspecialchars(tr('Hetsika', 'Actions')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($fampiasana as $f): ?>
            <tr>
                <td>
                    <?php if(($f['type_fampiasana'] ?? '') === 'devoir'): ?>
                        <span class="badge bg-warning text-dark"><?= htmlspecialchars(tr('Fampiasana', 'Devoir')) ?></span>
                    <?php else: ?>
                        <span class="badge bg-info text-dark"><?= htmlspecialchars(tr('Lesona', 'Leçon')) ?></span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php
                        $matiere = $f['matiere'] ?? '';
                        if ($f['type_fampiasana'] === 'rakitra' && !$matiere) {
                            echo "<span class='text-danger'>" . htmlspecialchars(tr('Tsy misy taranja', 'Sans matière')) . "</span>";
                        } else {
                            echo htmlspecialchars($matiere);
                        }
                    ?>
                </td>
                <td><?= htmlspecialchars($f['titre'] ?? '') ?></td>
                <td>
                    <?php if(($f['type_fampiasana'] ?? '') === 'devoir'): ?>
                        <?= htmlspecialchars($f['date_limite'] ?? '') ?>
                    <?php else: ?>
                        <?= htmlspecialchars($f['date_pub'] ?? '') ?>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if(!empty($f['fichier'])): ?>
                        <a href="<?= htmlspecialchars(resolve_upload_url($f['fichier'])) ?>" class="btn btn-sm btn-info" target="_blank">
                            <?= htmlspecialchars(tr('Alaina', 'Télécharger')) ?>
                        </a>
                    <?php endif; ?>
                    <?php if(($f['type_fampiasana'] ?? '') === 'devoir'): ?>
                        <a href="taranja_manokana.php?matiere=<?= urlencode($f['matiere'] ?? '') ?>" class="btn btn-sm btn-success ms-2">
                            <?= htmlspecialchars(tr('Alefa', 'Rendre')) ?>
                        </a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if(!$fampiasana): ?>
            <tr><td colspan="5" class="text-muted"><?= htmlspecialchars(tr('Tsy misy fampiasana/devoir na leçon miandry.', 'Aucun devoir ou leçon en attente.')) ?></td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
    <div class="alert alert-info mt-3">
        <b>NB :</b> <?= htmlspecialchars(tr("Raha misy lesona eto tsy misy taranja, dia tsy ho hita n'aiza n'aiza izany. Manontania ny mpitantana.", "Si une leçon n'a pas de matière assignée, contactez l'administration.")) ?>
    </div>
</div>
</main>
<?php include("../tongony.php"); ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../script.js"></script>
</body>
</html>
