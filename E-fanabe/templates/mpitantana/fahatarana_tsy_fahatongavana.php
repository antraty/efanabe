<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');
require_once __DIR__ . '/../../config/db.php';
$fanontaniana = $pdo->query("SELECT * FROM fahatarana_tsy_fahatongavana ORDER BY daty DESC");
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(tr('Fahatarana sy tsy fahatongavana', 'Retards et absences')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/../pwa_head.php'; ?>
</head>
<body class="tany-fototra">
     <?php include("../loha.php"); ?>
     <?php include("../sisiny_mpitantana.php"); ?>

<main class="votoaty" id="votoaty">
    <div class="container-fluid">
        <h2><?= htmlspecialchars(tr('Fitantanana fahatarana sy tsy fahantongavana', 'Gestion des retards et absences')) ?></h2>
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th><?= htmlspecialchars(tr('Sokajy', 'Catégorie')) ?></th>
                                <th><?= htmlspecialchars(tr('Anarana', 'Nom')) ?></th>
                                <th><?= htmlspecialchars(tr('Fanampiny', 'Prénom')) ?></th>
                                <th><?= htmlspecialchars(t('class')) ?></th>
                                <th><?= htmlspecialchars(tr('Daty', 'Date')) ?></th>
                                <th><?= htmlspecialchars(tr('Karazana', 'Type')) ?></th>
                                <th><?= htmlspecialchars(tr('Fanamarihana', 'Remarque')) ?></th>
                                <th><?= htmlspecialchars(tr('Hetsika', 'Actions')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while($f = $fanontaniana->fetch(PDO::FETCH_ASSOC)): ?>
                            <tr>
                                <td><?= htmlspecialchars($f['sokajy']) ?></td>
                                <td><?= htmlspecialchars($f['anarana']) ?></td>
                                <td><?= htmlspecialchars($f['fanampiny']) ?></td>
                                <td><?= htmlspecialchars($f['kilasy']) ?></td>
                                <td><?= htmlspecialchars($f['daty']) ?></td>
                                <td><?= htmlspecialchars($f['karazana']) ?></td>
                                <td><?= htmlspecialchars($f['fanamarihana']) ?></td>
                                <td>
                                    <a href="ovaina_fahatarana.php?id=<?= $f['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i></a>
                                    <a href="fafana_fahatarana.php?id=<?= $f['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('<?= htmlspecialchars(tr('Tena hofafana ve?', 'Supprimer ?'), ENT_QUOTES) ?>');"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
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
