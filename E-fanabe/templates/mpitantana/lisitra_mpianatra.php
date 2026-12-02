<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/sekoly.php';

$taom_courant = get_taom_pianarana($pdo);
$taom = $_GET['taom_pianarana'] ?? $taom_courant;
$kilasy_voafantina = $_GET['kilasy'] ?? '';

// Classes filtrées par année
$stmt_k = $pdo->prepare("SELECT DISTINCT kilasy FROM mpianatra WHERE taom_pianarana=? ORDER BY kilasy ASC");
$stmt_k->execute([$taom]);
$kilasy_liste = $stmt_k->fetchAll(PDO::FETCH_COLUMN);
// Si pas de données pour cette année, montrer toutes les classes
if (empty($kilasy_liste)) {
    $kilasy_liste = $pdo->query("SELECT DISTINCT kilasy FROM mpianatra ORDER BY kilasy ASC")->fetchAll(PDO::FETCH_COLUMN);
}

// Requête principale
$where = ["taom_pianarana = ?"];
$params = [$taom];
if ($kilasy_voafantina && in_array($kilasy_voafantina, $kilasy_liste)) {
    $where[] = "kilasy = ?";
    $params[] = $kilasy_voafantina;
}
$sql = "SELECT * FROM mpianatra WHERE " . implode(' AND ', $where) . " ORDER BY kilasy, anarana ASC";
$fanontaniana = $pdo->prepare($sql);
$fanontaniana->execute($params);
$mpianatra_rehetra = $fanontaniana->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(tr('Lisitry ny Mpianatra', 'Liste des Élèves')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <style>.profil-mpianatra { width: 40px; height: 40px; object-fit: cover; border-radius: 50%; }</style>
    <?php include __DIR__ . '/../pwa_head.php'; ?>
</head>
<body class="tany-fototra">
<?php include("../loha.php"); ?>
<?php include("../sisiny_mpitantana.php"); ?>
<main class="votoaty" id="votoaty">
    <div class="container-fluid py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2><i class="fas fa-users me-2"></i><?= htmlspecialchars(tr('Lisitry ny Mpianatra', 'Liste des Élèves')) ?></h2>
            <a href="fanoratana_mpianatra.php" class="btn btn-success btn-sm">
                <i class="fas fa-plus me-1"></i><?= htmlspecialchars(tr('Hanampy mpianatra', 'Ajouter un élève')) ?>
            </a>
        </div>

        <!-- Filtres -->
        <form method="get" id="filtreForm" class="row g-2 mb-3 align-items-end">
            <div class="col-auto">
                <label class="form-label mb-1"><i class="fas fa-calendar me-1"></i><?= htmlspecialchars(t('school_year')) ?></label>
                <?= select_taom_pianarana('taom_pianarana', $taom, 'form-select form-select-sm') ?>
            </div>
            <div class="col-auto">
                <label class="form-label mb-1"><i class="fas fa-users me-1"></i><?= htmlspecialchars(t('class')) ?></label>
                <select class="form-select form-select-sm" name="kilasy">
                    <option value=""><?= htmlspecialchars(tr('Kilasy rehetra', 'Toutes les classes')) ?></option>
                    <?php foreach ($kilasy_liste as $kilasy): ?>
                    <option value="<?= htmlspecialchars($kilasy) ?>" <?= $kilasy_voafantina === $kilasy ? 'selected' : '' ?>>
                        <?= htmlspecialchars($kilasy) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="fas fa-filter me-1"></i><?= htmlspecialchars(t('filter')) ?>
                </button>
            </div>
            <div class="col-auto ms-auto">
                <input type="search" id="searchMpianatra" class="form-control form-control-sm"
                       placeholder="<?= htmlspecialchars(tr('Hitady anarana...', 'Rechercher un nom...')) ?>" style="width:180px;">
            </div>
            <div class="col-auto d-flex gap-1">
                <a href="export_csv.php?type=mpianatra&taom_pianarana=<?= urlencode($taom) ?>" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-file-export me-1"></i>CSV
                </a>
                <a href="import_mpianatra.php" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-file-import me-1"></i><?= htmlspecialchars(tr('Import', 'Importer')) ?>
                </a>
            </div>
        </form>

        <!-- Badge résumé -->
        <div class="mb-2">
            <span class="badge bg-success"><?= count($mpianatra_rehetra) ?> <?= htmlspecialchars(tr('mpianatra', 'élève(s)')) ?></span>
            <span class="badge bg-primary ms-1"><?= htmlspecialchars($taom) ?></span>
            <?php if ($kilasy_voafantina): ?>
            <span class="badge bg-secondary ms-1"><?= htmlspecialchars($kilasy_voafantina) ?></span>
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
                                <th><?= htmlspecialchars(tr('Daty nahaterahana', 'Date de naissance')) ?></th>
                                <th><?= htmlspecialchars(tr('Sexe', 'Sexe')) ?></th>
                                <th><?= htmlspecialchars(tr('Tel. ray', 'Tél. père')) ?></th>
                                <th><?= htmlspecialchars(tr('Tel. reny', 'Tél. mère')) ?></th>
                                <th><?= htmlspecialchars(t('class')) ?></th>
                                <th><?= htmlspecialchars(t('school_year')) ?></th>
                                <th><?= htmlspecialchars(tr('Fahatongavana', 'Présences')) ?></th>
                                <th><?= htmlspecialchars(tr('Écolage', 'Écolage')) ?></th>
                                <th><?= htmlspecialchars(tr('Hetsika', 'Actions')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($mpianatra_rehetra as $mpianatra): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($mpianatra['sary'])): ?>
                                        <img src="rakitra_sary/mpianatra/<?= htmlspecialchars($mpianatra['sary']) ?>"
                                             class="profil-mpianatra" alt="Sary">
                                    <?php else: ?>
                                        <span class="text-muted"><i class="fas fa-user-circle fa-2x"></i></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($mpianatra['anarana']) ?></td>
                                <td><?= htmlspecialchars($mpianatra['fanampiny']) ?></td>
                                <td><?= htmlspecialchars($mpianatra['daty_nahaterahana']) ?></td>
                                <td><?= htmlspecialchars(ucfirst($mpianatra['lahy_vavy'])) ?></td>
                                <td><?= htmlspecialchars($mpianatra['finday_ray'] ?? '') ?></td>
                                <td><?= htmlspecialchars($mpianatra['finday_reny'] ?? '') ?></td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($mpianatra['kilasy']) ?></span></td>
                                <td><span class="badge bg-primary"><?= htmlspecialchars($mpianatra['taom_pianarana'] ?? '') ?></span></td>
                                <td>
                                    <a href="fampidirana_fahatarana.php?sokajy=mpianatra&id_persona=<?= $mpianatra['id'] ?>"
                                        class="btn btn-sm btn-outline-secondary" title="<?= htmlspecialchars(tr('Fampidirana fahatongavana', 'Saisir retard / absence')) ?>">
                                        <i class="fas fa-clock"></i>
                                    </a>
                                </td>
                                <td>
                                    <a href="ecolage_mpianatra.php?id=<?= $mpianatra['id'] ?>"
                                       class="btn btn-sm btn-outline-info" title="<?= htmlspecialchars(tr('Tantaran\'ny écolage', 'Historique écolage')) ?>">
                                        <i class="fas fa-money-check"></i>
                                    </a>
                                </td>
                                <td class="text-nowrap">
                                    <a href="bulletin.php?id=<?= $mpianatra['id'] ?>"
                                       class="btn btn-sm btn-outline-success" title="<?= htmlspecialchars(tr('Bulletin', 'Bulletin')) ?>">
                                        <i class="fas fa-file-alt"></i>
                                    </a>
                                    <a href="ovaina_mpianatra.php?id=<?= $mpianatra['id'] ?>"
                                       class="btn btn-sm btn-outline-primary" title="<?= htmlspecialchars(tr('Ovaina', 'Modifier')) ?>">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="fafana_mpianatra.php?id=<?= $mpianatra['id'] ?>"
                                       class="btn btn-sm btn-outline-danger"
                                       onclick="return confirm('<?= htmlspecialchars(tr('Tena hofafana ve?', 'Voulez-vous vraiment supprimer ?'), ENT_QUOTES) ?>');" title="<?= htmlspecialchars(tr('Fafana', 'Supprimer')) ?>">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($mpianatra_rehetra)): ?>
                            <tr>
                                <td colspan="12" class="text-center text-muted py-4">
                                    <i class="fas fa-info-circle me-1"></i><?= htmlspecialchars(tr("Tsy misy mpianatra amin'ity taom-pianarana ity", "Aucun élève pour cette année scolaire")) ?> (<?= htmlspecialchars($taom) ?>).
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
<script>
document.getElementById('searchMpianatra')?.addEventListener('input', function() {
    var q = this.value.toLowerCase();
    document.querySelectorAll('table tbody tr').forEach(function(tr) {
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});
// Auto-submit quand on change l'année
document.querySelector('select[name="taom_pianarana"]')?.addEventListener('change', function(){
    document.getElementById('filtreForm').submit();
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</html>
