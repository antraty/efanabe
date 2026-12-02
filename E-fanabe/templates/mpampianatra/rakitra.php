<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('mpampianatra');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/sekoly.php';

$id_prof = (int)($_SESSION['id'] ?? 0);

$stmt = $pdo->query("SELECT DISTINCT kilasy FROM mpianatra WHERE kilasy IS NOT NULL AND kilasy != '' ORDER BY kilasy");
$classes = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

// Toutes les matières du prof depuis mpampianatra_taranja (avec fallback)
$matieres_list = get_taranja_mpampianatra($pdo, $id_prof);
$_SESSION['tarianja_rehetra'] = $matieres_list;
if (empty($matieres_list)) {
    $matieres_list = [tr('Tsy misy taranja', 'Aucune matière trouvée')];
}

// Sélections indépendantes par matière pour Rakitra & Devoirs
if (!isset($_SESSION['rakitra_selections'][$id_prof]) || !is_array($_SESSION['rakitra_selections'][$id_prof])) {
    $_SESSION['rakitra_selections'][$id_prof] = [];
}
foreach ($matieres_list as $m) {
    if (!isset($_SESSION['rakitra_selections'][$id_prof][$m])) {
        $_SESSION['rakitra_selections'][$id_prof][$m] = $classes[0] ?? '';
    }
}

$matiere = $_GET['matiere'] ?? ($_SESSION['matiere'] ?? ($matieres_list[0] ?? ''));
if (!in_array($matiere, $matieres_list, true)) {
    $matiere = $matieres_list[0] ?? '';
}
$_SESSION['matiere'] = $matiere;

if (isset($_GET['classe']) && in_array($_GET['classe'], $classes, true)) {
    $_SESSION['rakitra_selections'][$id_prof][$matiere] = $_GET['classe'];
}
$classe = $_SESSION['rakitra_selections'][$id_prof][$matiere] ?? ($classes[0] ?? '');

// MANAMPY FAMPIASANA
$success_devoir = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_devoir'])) {
    verify_csrf();
    $titre = $_POST['titre_devoir'] ?? '';
    $classe_post = $_POST['classe_devoir'] ?? '';
    $matiere_post = $_POST['matiere_devoir'] ?? '';
    $description = $_POST['desc_devoir'] ?? '';
    $date_limite = $_POST['date_limite'] ?: null;
    $fichier = "";
    if (isset($_FILES['fichier_devoir']) && $_FILES['fichier_devoir']['error'] == 0) {
        $fichier = "uploads/devoir/".uniqid()."_".basename($_FILES['fichier_devoir']['name']);
        @mkdir("uploads/devoir", 0777, true);
        move_uploaded_file($_FILES['fichier_devoir']['tmp_name'], $fichier);
    }
    if ($matiere_post && $classe_post) {
        $stmt = $pdo->prepare("INSERT INTO devoirs (id_prof, matiere, classe, titre, description, fichier, date_limite) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$id_prof, $matiere_post, $classe_post, $titre, $description, $fichier, $date_limite]);
        $matiere = $matiere_post;
        $classe = $classe_post;
        $_SESSION['rakitra_selections'][$id_prof][$matiere] = $classe;
        $success_devoir = "<div class='alert alert-success'>" . htmlspecialchars(tr('Devoir nampidirina soa aman-tsara!', 'Devoir ajouté avec succès !')) . "</div>";
    } else {
        $success_devoir = "<div class='alert alert-danger'>" . htmlspecialchars(tr('Tsy ampy ny kilasy na ny taranja!', 'Classe ou matière non renseignée !')) . "</div>";
    }
}

// MANAMPY RAKITRA
$success_rakitra = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_rakitra'])) {
    verify_csrf();
    $titre = $_POST['titre_rakitra'] ?? '';
    $classe_post = $_POST['classe_rakitra'] ?? '';
    $matiere_post = $_POST['matiere_rakitra'] ?? '';
    $fichier = "";
    if (isset($_FILES['fichier_rakitra']) && $_FILES['fichier_rakitra']['error'] == 0) {
        $fichier = "uploads/rakitra/".uniqid()."_".basename($_FILES['fichier_rakitra']['name']);
        @mkdir("uploads/rakitra", 0777, true);
        move_uploaded_file($_FILES['fichier_rakitra']['tmp_name'], $fichier);
    }
    if ($matiere_post && $classe_post) {
        $stmt = $pdo->prepare("INSERT INTO rakitra (id_prof, matiere, classe, titre, fichier) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$id_prof, $matiere_post, $classe_post, $titre, $fichier]);
        $matiere = $matiere_post;
        $classe = $classe_post;
        $_SESSION['rakitra_selections'][$id_prof][$matiere] = $classe;
        $success_rakitra = "<div class='alert alert-success'>" . htmlspecialchars(tr('Lesona/Rakitra nampidirina soa aman-tsara!', 'Leçon/Rakitra ajoutée avec succès !')) . "</div>";
    } else {
        $success_rakitra = "<div class='alert alert-danger'>" . htmlspecialchars(tr('Tsy ampy ny kilasy na ny taranja!', 'Classe ou matière non renseignée !')) . "</div>";
    }
}

$stmt = $pdo->prepare("SELECT * FROM devoirs WHERE id_prof=? AND matiere=? AND classe=? ORDER BY date_limite DESC, id DESC");
$stmt->execute([$id_prof, $matiere, $classe]);
$devoirs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT d.id, d.titre, d.classe, e.anarana, e.fanampiny, dr.fichier, dr.date_envoi, dr.appreciation
    FROM devoirs d
    JOIN devoirs_rendus dr ON dr.id_devoir = d.id
    JOIN mpianatra e ON dr.id_mpianatra = e.id
    WHERE d.id_prof=? AND d.matiere=? AND d.classe=?
    ORDER BY dr.date_envoi DESC");
$stmt->execute([$id_prof, $matiere, $classe]);
$devoirs_rendus = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT * FROM rakitra WHERE id_prof=? AND matiere=? AND classe=? ORDER BY id DESC");
$stmt->execute([$id_prof, $matiere, $classe]);
$rakitras = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(tr('Fitantanana Rakitra & Devoirs', 'Gestion Rakitra & Devoirs')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
    <?php include __DIR__ . '/../pwa_head.php'; ?>
</head>
<body class="tany-fototra">
<?php
include("../loha.php");
include("../sisiny_mpampianatra.php");
?>
<main class="votoaty" id="votoaty">
    <div class="container py-3">
        <form class="row g-2 mb-3 align-items-end" method="get">
            <div class="col-auto">
                <label for="matiere" class="form-label mb-1 fw-bold"><?= htmlspecialchars(t('subject')) ?> :</label>
                <select name="matiere" id="matiere" class="form-select form-select-sm" onchange="this.form.submit()">
                    <?php foreach($matieres_list as $m): ?>
                        <option value="<?= htmlspecialchars($m) ?>" <?= $matiere==$m?'selected':'' ?>><?= htmlspecialchars($m) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <label for="classe" class="form-label mb-1 fw-bold"><?= htmlspecialchars(t('class')) ?> :</label>
                <select name="classe" id="classe" class="form-select form-select-sm" onchange="this.form.submit()">
                    <?php foreach($classes as $c): ?>
                        <option value="<?= htmlspecialchars($c) ?>" <?= $classe==$c?'selected':'' ?>><?= htmlspecialchars($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
        <div class="row g-4">
            <!-- Fampiasana -->
            <div class="col-lg-6">
                <div class="card mb-3">
                    <div class="card-header bg-primary text-white"><?= htmlspecialchars(tr('Hanampy devoir', 'Ajouter un devoir')) ?></div>
                    <div class="card-body">
                        <?= $success_devoir ?>
                        <form method="post" enctype="multipart/form-data" class="row g-2">
                            <?= csrf_field() ?>
                            <input type="hidden" name="add_devoir" value="1">
                            <div class="col-md-6">
                                <select name="matiere_devoir" class="form-select" required>
                                    <option value=""><?= htmlspecialchars(tr('Safidio ny taranja', 'Choisir la matière')) ?></option>
                                    <?php foreach($matieres_list as $m): ?>
                                        <option value="<?= htmlspecialchars($m) ?>" <?= $matiere==$m?'selected':'' ?>><?= htmlspecialchars($m) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <select name="classe_devoir" class="form-select" required>
                                    <option value=""><?= htmlspecialchars(tr('Safidio ny kilasy', 'Choisir la classe')) ?></option>
                                    <?php foreach($classes as $c): ?>
                                        <option value="<?= htmlspecialchars($c) ?>" <?= $classe==$c?'selected':'' ?>><?= htmlspecialchars($c) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <input type="text" name="titre_devoir" class="form-control" required placeholder="<?= htmlspecialchars(tr('Lohatenin\'ny devoir', 'Titre du devoir')) ?>">
                            </div>
                            <div class="col-12">
                                <textarea name="desc_devoir" class="form-control" placeholder="<?= htmlspecialchars(tr('Fanazavana / toromarika', 'Description / consignes')) ?>"></textarea>
                            </div>
                            <div class="col-md-6">
                                <input type="file" name="fichier_devoir" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <input type="date" name="date_limite" class="form-control" title="<?= htmlspecialchars(tr('Daty farany', 'Date limite')) ?>">
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-success w-100" type="submit"><?= htmlspecialchars(tr('Ampio', 'Ajouter')) ?></button>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="card mb-3">
                    <div class="card-header bg-light fw-bold"><?= htmlspecialchars(tr('Devoirs tokony hatao', 'Devoirs à faire')) ?> (<?= htmlspecialchars($classe) ?>, <?= htmlspecialchars($matiere) ?>)</div>
                    <div class="card-body p-2">
                        <ul class="list-group">
                            <?php foreach($devoirs as $d): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><?= htmlspecialchars($d['titre'] ?? '') ?></strong>
                                        <?php if($d['date_limite']): ?>
                                            <span class="badge bg-info ms-2"><?= htmlspecialchars($d['date_limite']) ?></span>
                                        <?php endif; ?>
                                        <br>
                                        <small><?= htmlspecialchars($d['description'] ?? '') ?></small>
                                        <?php if(!empty($d['fichier'])): ?>
                                            <a href="<?= htmlspecialchars(resolve_upload_url($d['fichier'])) ?>" target="_blank" class="btn btn-sm btn-outline-primary ms-2"><i class="fas fa-eye"></i> <?= htmlspecialchars(tr('Jereo', 'Voir')) ?></a>
                                        <?php endif; ?>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                            <?php if(!$devoirs): ?>
                                <li class="list-group-item text-muted"><?= htmlspecialchars(tr('Tsy misy devoir tokony hatao.', 'Aucun devoir à faire.')) ?></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header bg-light fw-bold"><?= htmlspecialchars(tr("Devoirs nalefan'ny mpianatra", "Devoirs envoyés par les élèves")) ?></div>
                    <div class="card-body p-2">
                        <ul class="list-group">
                            <?php foreach($devoirs_rendus as $r): ?>
                                <li class="list-group-item">
                                    <strong><?= htmlspecialchars($r['anarana']) ?> <?= htmlspecialchars($r['fanampiny']) ?></strong>
                                    - <span class="text-muted"><?= htmlspecialchars(tr('Devoir:', 'Devoir :')) ?> <?= htmlspecialchars($r['titre']) ?></span>
                                    <?php if(!empty($r['fichier'])): ?>
                                        <a href="<?= htmlspecialchars(resolve_upload_url($r['fichier'])) ?>" target="_blank" class="btn btn-sm btn-outline-primary ms-2"><i class="fas fa-eye"></i> <?= htmlspecialchars(tr('Jereo', 'Voir')) ?></a>
                                    <?php endif; ?>
                                    <span class="badge bg-secondary ms-2"><?= htmlspecialchars($r['date_envoi']) ?></span>
                                    <?php if($r['appreciation']): ?>
                                        <span class="badge bg-success ms-2"><?= htmlspecialchars($r['appreciation']) ?></span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                            <?php if(!$devoirs_rendus): ?>
                                <li class="list-group-item text-muted"><?= htmlspecialchars(tr('Tsy misy devoir voaray.', 'Aucun devoir rendu.')) ?></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>
            <!-- RAKITRA -->
            <div class="col-lg-6">
                <div class="card mb-3">
                    <div class="card-header bg-warning text-dark"><?= htmlspecialchars(tr('Hanampy lesona / rakitra', 'Ajouter une leçon / rakitra')) ?></div>
                    <div class="card-body">
                        <?= $success_rakitra ?>
                        <form method="post" enctype="multipart/form-data" class="row g-2">
                            <?= csrf_field() ?>
                            <input type="hidden" name="add_rakitra" value="1">
                            <div class="col-md-6">
                                <select name="matiere_rakitra" class="form-select" required>
                                    <option value=""><?= htmlspecialchars(tr('Safidio ny taranja', 'Choisir la matière')) ?></option>
                                    <?php foreach($matieres_list as $m): ?>
                                        <option value="<?= htmlspecialchars($m) ?>" <?= $matiere==$m?'selected':'' ?>><?= htmlspecialchars($m) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <select name="classe_rakitra" class="form-select" required>
                                    <option value=""><?= htmlspecialchars(tr('Safidio ny kilasy', 'Choisir la classe')) ?></option>
                                    <?php foreach($classes as $c): ?>
                                        <option value="<?= htmlspecialchars($c) ?>" <?= $classe==$c?'selected':'' ?>><?= htmlspecialchars($c) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <input type="text" name="titre_rakitra" class="form-control" required placeholder="<?= htmlspecialchars(tr('Lohatenin\'ny lesona', 'Titre de la leçon')) ?>">
                            </div>
                            <div class="col-md-9">
                                <input type="file" name="fichier_rakitra" class="form-control" required>
                            </div>
                            <div class="col-md-3">
                                <button class="btn btn-success w-100" type="submit"><?= htmlspecialchars(tr('Ampio', 'Ajouter')) ?></button>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header bg-light fw-bold"><?= htmlspecialchars(tr('Lesona / Rakitra nalefa', 'Leçons / Rakitra envoyés')) ?> (<?= htmlspecialchars($classe) ?>, <?= htmlspecialchars($matiere) ?>)</div>
                    <div class="card-body p-2">
                        <ul class="list-group">
                            <?php foreach($rakitras as $r): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span><?= htmlspecialchars($r['titre'] ?? '') ?></span>
                                    <?php if(!empty($r['fichier'])): ?>
                                        <a href="<?= htmlspecialchars(resolve_upload_url($r['fichier'])) ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i> <?= htmlspecialchars(tr('Jereo', 'Voir')) ?></a>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                            <?php if(!$rakitras): ?>
                                <li class="list-group-item text-muted"><?= htmlspecialchars(tr('Tsy misy lesona/rakitra nalefa.', 'Aucune leçon/rakitra envoyée.')) ?></li>
                            <?php endif; ?>
                        </ul>
                    </div>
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
