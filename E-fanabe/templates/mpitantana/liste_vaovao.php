<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');
require_once __DIR__ . '/../../config/db.php';

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $pdo->prepare("DELETE FROM vaovao WHERE id=?")->execute([$id]);
    header("Location: liste_vaovao.php");
    exit;
}

$stmt = $pdo->query("SELECT * FROM vaovao ORDER BY daty DESC, ora DESC");
$actu = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(tr('Vaovao - Admin', 'Actualités - Admin')) ?></title>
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
    <h2><i class="fas fa-newspaper me-2"></i> <?= htmlspecialchars(tr('Fampahafantarana/vaovao (Admin)', 'Actualités / Annonces (Admin)')) ?></h2>
    <a href="fampahafantarana.php" class="btn btn-success mb-3">+ <?= htmlspecialchars(tr('Vaovao/Fampahafantarana', 'Nouvelle annonce')) ?></a>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th><?= htmlspecialchars(tr('Lohateny', 'Titre')) ?></th>
                    <th><?= htmlspecialchars(tr('Daty', 'Date')) ?></th>
                    <th><?= htmlspecialchars(tr('Ora', 'Heure')) ?></th>
                    <th><?= htmlspecialchars(tr('Mpandefa', 'Auteur')) ?></th>
                    <th><?= htmlspecialchars(tr('Mpandray', 'Destinataires')) ?></th>
                    <th><?= htmlspecialchars(tr('Votoaty', 'Contenu')) ?></th>
                    <th><?= htmlspecialchars(tr('Hetsika', 'Actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($actu as $v): ?>
                <tr>
                    <td><?= htmlspecialchars($v['lohateny']) ?></td>
                    <td><?= htmlspecialchars($v['daty']) ?></td>
                    <td><?= htmlspecialchars($v['ora']) ?></td>
                    <td><?= htmlspecialchars($v['mpandefa']) ?></td>
                    <td><?= htmlspecialchars($v['mpandray']) ?></td>
                    <td><?= nl2br(htmlspecialchars($v['votoaty'])) ?></td>
                    <td>
                        <a href="fampahafantarana.php?id=<?= $v['id'] ?>" class="btn btn-sm btn-outline-primary"><?= htmlspecialchars(tr('Ovaina', 'Modifier')) ?></a>
                        <a href="?delete=<?= $v['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('<?= htmlspecialchars(tr('Hofafana ve?', 'Supprimer ?'), ENT_QUOTES) ?>');"><?= htmlspecialchars(tr('Fafana', 'Supprimer')) ?></a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$actu): ?>
                <tr><td colspan="7" class="text-center text-muted"><?= htmlspecialchars(tr('Tsy misy vaovao.', 'Aucune actualité.')) ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</main>
<?php
include("../tongony.php");  
?>

</body>
<script src="../script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</html>