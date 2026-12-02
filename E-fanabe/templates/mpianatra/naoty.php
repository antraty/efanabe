<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('mpianatra');
require_once __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['id']) || $_SESSION['profil'] !== 'mpianatra') {
    header('Location: ../fidirana.php');
    exit;
}
$id_mpianatra = $_SESSION['id'];

$stmt = $pdo->prepare("SELECT * FROM notes WHERE id_mpianatra=? ORDER BY matiere, date_note DESC");
$stmt->execute([$id_mpianatra]);
$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(tr('Ireo naoty rehetra', 'Toutes mes notes')) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/../pwa_head.php'; ?>
</head>
<body class="tany-fototra">
    <?php include("../loha.php"); ?>
    <?php include("../sisiny_mpianatra.php"); ?>
<main class="votoaty" id="votoaty">
<div class="container py-4">
    <h2><?= htmlspecialchars(tr('Ireo naoty rehetra', 'Toutes mes notes')) ?></h2>
    <table class="table table-striped">
        <thead>
            <tr>
                <th><?= htmlspecialchars(t('subject')) ?></th>
                <th><?= htmlspecialchars(tr('Naoty', 'Note')) ?></th>
                <th><?= htmlspecialchars(tr('Daty', 'Date')) ?></th>
                <th><?= htmlspecialchars(tr('Karazany', 'Type')) ?></th>
                <th><?= htmlspecialchars(tr('Fanamarihana', 'Appréciation')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($notes as $n): ?>
            <tr>
                <td><?= htmlspecialchars($n['matiere']) ?></td>
                <td><?= htmlspecialchars($n['note']) ?></td>
                <td><?= htmlspecialchars($n['date_note']) ?></td>
                <td><?= htmlspecialchars($n['type_note']) ?></td>
                <td><?= htmlspecialchars($n['appreciation']) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if(!$notes): ?>
            <tr><td colspan="5" class="text-muted"><?= htmlspecialchars(tr('Tsy misy naoty.', 'Aucune note.')) ?></td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</main>
<?php include("../tongony.php"); ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
<script src="../script.js"></script>
</html>