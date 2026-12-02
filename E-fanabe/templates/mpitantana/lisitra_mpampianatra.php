<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/sekoly.php';

$taranja_filtre = $_GET['taranja'] ?? '';
$search = $_GET['q'] ?? '';

// Toutes les matières disponibles (depuis la nouvelle table + l'ancienne colonne)
$tarianja_dispo = $pdo->query("
    SELECT DISTINCT taranja FROM mpampianatra_taranja ORDER BY taranja
")->fetchAll(PDO::FETCH_COLUMN);

// Requête principale avec matières depuis mpampianatra_taranja
$sql = "SELECT p.*, GROUP_CONCAT(mt.taranja ORDER BY mt.taranja SEPARATOR ', ') AS tarianja_liste
        FROM mpampianatra p
        LEFT JOIN mpampianatra_taranja mt ON mt.mpampianatra_id = p.id";
$where = [];
$params = [];
if ($taranja_filtre) {
    $where[] = "EXISTS (SELECT 1 FROM mpampianatra_taranja mt2 WHERE mt2.mpampianatra_id=p.id AND mt2.taranja=?)";
    $params[] = $taranja_filtre;
}
if ($search) {
    $where[] = "(p.anarana LIKE ? OR p.fanampiny LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= $where ? " WHERE " . implode(' AND ', $where) : '';
$sql .= " GROUP BY p.id ORDER BY p.anarana ASC";
$fanontaniana = $pdo->prepare($sql);
$fanontaniana->execute($params);
$profs = $fanontaniana->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(tr('Lisitry ny Mpampianatra', 'Liste des Professeurs')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <style>.profil-mpampianatra { width: 40px; height: 40px; object-fit: cover; border-radius: 50%; }</style>
    <?php include __DIR__ . '/../pwa_head.php'; ?>
</head>
<body class="tany-fototra">
<?php include("../loha.php"); ?>
<?php include("../sisiny_mpitantana.php"); ?>
<main class="votoaty" id="votoaty">
    <div class="container-fluid py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2><i class="fas fa-users me-2"></i><?= htmlspecialchars(tr('Lisitry ny Mpampianatra', 'Liste des Professeurs')) ?></h2>
            <a href="fanoratana_mpampianatra.php" class="btn btn-success">
                <i class="fas fa-plus me-1"></i><?= htmlspecialchars(tr('Hanampy mpampianatra', 'Ajouter un professeur')) ?>
            </a>
        </div>

        <!-- Filtres -->
        <form method="get" id="filtreForm" class="row g-2 mb-3 align-items-end">
            <div class="col-auto">
                <label class="form-label mb-1"><i class="fas fa-book me-1"></i><?= htmlspecialchars(t('subject')) ?></label>
                <select class="form-select form-select-sm" name="taranja" onchange="this.form.submit()">
                    <option value=""><?= htmlspecialchars(tr('Taranja rehetra', 'Toutes les matières')) ?></option>
                    <?php foreach ($tarianja_dispo as $t): ?>
                    <option value="<?= htmlspecialchars($t) ?>" <?= $taranja_filtre === $t ? 'selected' : '' ?>>
                        <?= htmlspecialchars($t) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <label class="form-label mb-1"><?= htmlspecialchars(tr('Hitady', 'Rechercher')) ?></label>
                <input type="search" name="q" class="form-control form-control-sm" value="<?= htmlspecialchars($search) ?>"
                       placeholder="<?= htmlspecialchars(tr('Anarana...', 'Nom...')) ?>">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="fas fa-filter me-1"></i><?= htmlspecialchars(t('filter')) ?>
                </button>
                <a href="lisitra_mpampianatra.php" class="btn btn-sm btn-outline-secondary ms-1"><?= htmlspecialchars(tr('Reset', 'Réinitialiser')) ?></a>
            </div>
        </form>

        <div class="mb-2">
            <span class="badge bg-primary"><?= count($profs) ?> <?= htmlspecialchars(tr('mpampianatra', 'professeur(s)')) ?></span>
            <?php if ($taranja_filtre): ?>
            <span class="badge bg-info ms-1"><i class="fas fa-book me-1"></i><?= htmlspecialchars($taranja_filtre) ?></span>
            <?php endif; ?>
        </div>

        <div class="card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th><?= htmlspecialchars(tr('Sary', 'Photo')) ?></th>
                                <th><?= htmlspecialchars(tr('Anarana', 'Nom')) ?></th>
                                <th><?= htmlspecialchars(tr('Fanampiny', 'Prénom')) ?></th>
                                <th>CIN</th>
                                <th><?= htmlspecialchars(tr('Daty nahaterahana', 'Date de naissance')) ?></th>
                                <th><?= htmlspecialchars(tr('Sexe', 'Sexe')) ?></th>
                                <th><?= htmlspecialchars(tr('Telefaona', 'Téléphone')) ?></th>
                                <th><?= htmlspecialchars(t('subject')) ?></th>
                                <th><?= htmlspecialchars(tr('Fahatongavana', 'Présences')) ?></th>
                                <th><?= htmlspecialchars(tr('Hetsika', 'Actions')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($profs as $p): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($p['sary'])): ?>
                                        <img src="rakitra_sary/mpampianatra/<?= htmlspecialchars($p['sary']) ?>"
                                             class="profil-mpampianatra" alt="Sary">
                                    <?php else: ?>
                                        <span class="text-muted"><i class="fas fa-user-circle fa-2x"></i></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($p['anarana']) ?></td>
                                <td><?= htmlspecialchars($p['fanampiny']) ?></td>
                                <td><?= htmlspecialchars($p['cin']) ?></td>
                                <td><?= htmlspecialchars($p['daty_nahaterahana']) ?></td>
                                <td><?= htmlspecialchars(ucfirst($p['lahy_vavy'])) ?></td>
                                <td><?= htmlspecialchars($p['finday'] ?? '') ?></td>
                                <td>
                                    <?php
                                    $t_list = $p['tarianja_liste'] ?? $p['taranja'] ?? '';
                                    if ($t_list):
                                        foreach (explode(', ', $t_list) as $t):
                                    ?>
                                        <span class="badge bg-primary mb-1"><?= htmlspecialchars(trim($t)) ?></span>
                                    <?php endforeach; endif; ?>
                                </td>
                                <td>
                                    <a href="fampidirana_fahatarana.php?sokajy=mpampianatra&id_persona=<?= $p['id'] ?>"
                                       class="btn btn-sm btn-outline-secondary">
                                        <i class="fas fa-clock"></i>
                                    </a>
                                </td>
                                <td class="text-nowrap">
                                    <a href="ovaina_mpampianatra.php?id=<?= $p['id'] ?>"
                                       class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i></a>
                                    <a href="fafana_mpampianatra.php?id=<?= $p['id'] ?>"
                                       class="btn btn-sm btn-outline-danger"
                                       onclick="return confirm('<?= htmlspecialchars(tr('Tena hofafana ve?', 'Voulez-vous vraiment supprimer ?'), ENT_QUOTES) ?>');"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($profs)): ?>
                            <tr>
                                <td colspan="10" class="text-center text-muted py-4">
                                    <i class="fas fa-info-circle me-1"></i><?= htmlspecialchars(tr('Tsy misy mpampianatra hita.', 'Aucun professeur trouvé.')) ?>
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
</body>
<script src="../script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</html>
