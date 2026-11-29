<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('mpampianatra');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/sekoly.php';

if (!isset($_SESSION['id']) || $_SESSION['profil'] !== 'mpampianatra') {
    header('Location: ../fidirana.php');
    exit;
}

$id_prof = $_SESSION['id'];

// Toutes les matières du prof (depuis session ou DB)
$tarianja_rehetra = $_SESSION['tarianja_rehetra'] ?? [];
if (empty($tarianja_rehetra)) {
    $tarianja_rehetra = get_taranja_mpampianatra($pdo, $id_prof);
    if (empty($tarianja_rehetra)) {
        $tarianja_rehetra = [$_SESSION['matiere'] ?? ''];
    }
    $_SESSION['tarianja_rehetra'] = $tarianja_rehetra;
}

// Matière active (GET param prioritaire, puis session)
if (isset($_GET['matiere']) && in_array($_GET['matiere'], $tarianja_rehetra)) {
    $_SESSION['matiere'] = $_GET['matiere'];
}
$matiere = $_SESSION['matiere'] ?? ($tarianja_rehetra[0] ?? '');

// Année scolaire
$taom_courant = get_taom_pianarana($pdo);
$taom = $_GET['taom_pianarana'] ?? $taom_courant;

// Classes disponibles
$stmt = $pdo->prepare("SELECT DISTINCT kilasy FROM mpianatra WHERE taom_pianarana=? ORDER BY kilasy");
$stmt->execute([$taom]);
$classes = $stmt->fetchAll(PDO::FETCH_COLUMN);
if (empty($classes)) {
    // Fallback sans filtre année (données anciennes sans taom_pianarana)
    $stmt2 = $pdo->prepare("SELECT DISTINCT kilasy FROM mpianatra ORDER BY kilasy");
    $stmt2->execute();
    $classes = $stmt2->fetchAll(PDO::FETCH_COLUMN);
}

$classe = $_GET['classe'] ?? ($classes[0] ?? '');

$eleves = [];
if (!empty($classe)) {
    $stmt = $pdo->prepare("SELECT * FROM mpianatra WHERE kilasy=? ORDER BY anarana");
    $stmt->execute([$classe]);
    $eleves = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

// Ajout de notes
$info = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_naoty']) && !empty($classe)) {
    verify_csrf();
    $telovolana  = max(1, min(3, (int)($_POST['telovolana'] ?? 1)));
    $coefficient = max(0.5, (float)($_POST['coefficient'] ?? 1.0));
    $taom_post   = $_POST['taom_pianarana'] ?? $taom;
    $matiere_post = $matiere;
    if (!empty($_POST['note']) && is_array($_POST['note'])) {
        foreach ($_POST['note'] as $id_mpianatra => $note) {
            $type_note   = $_POST['type_note'][$id_mpianatra] ?? '';
            $appreciation= $_POST['appreciation'][$id_mpianatra] ?? '';
            $date_note   = $_POST['date_note'][$id_mpianatra] ?? date('Y-m-d');
            if (is_numeric($note) && $note >= 0 && $note <= 20 && !empty($type_note)) {
                $stmt = $pdo->prepare("INSERT INTO notes (id_prof, id_mpianatra, matiere, classe, note, coefficient, telovolana, date_note, type_note, appreciation, taom_pianarana)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$id_prof, $id_mpianatra, $matiere_post, $classe, $note, $coefficient, $telovolana, $date_note, $type_note, $appreciation, $taom_post]);
            }
        }
        $info = "<div class='alert alert-success'><i class='fas fa-check-circle me-1'></i>Naoty nampidirina!</div>";
    }
}

// Notes existantes
$notes = [];
if (!empty($classe) && !empty($matiere)) {
    $stmt = $pdo->prepare("SELECT n.*, m.anarana, m.fanampiny FROM notes n
        JOIN mpianatra m ON n.id_mpianatra=m.id
        WHERE n.id_prof=? AND n.matiere=? AND n.classe=? AND n.taom_pianarana=?
        ORDER BY n.date_note DESC");
    $stmt->execute([$id_prof, $matiere, $classe, $taom]);
    $notes = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}
?>
<!DOCTYPE html>
<html lang="mg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fitantanana naoty</title>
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
    <h2><i class="fas fa-star me-2"></i>Fitantanana naoty</h2>
    <?= $info ?>

    <!-- === FILTRES MATIÈRE + KILASY + ANNÉE === -->
    <form class="row g-2 mb-4 align-items-end" method="get" action="">
        <?php if (count($tarianja_rehetra) > 1): ?>
        <div class="col-auto">
            <label class="form-label mb-1 fw-bold"><i class="fas fa-book me-1"></i>Taranja</label>
            <select name="matiere" class="form-select" onchange="this.form.submit()">
                <?php foreach ($tarianja_rehetra as $t): ?>
                <option value="<?= htmlspecialchars($t) ?>" <?= $t === $matiere ? 'selected' : '' ?>>
                    <?= htmlspecialchars($t) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php else: ?>
        <div class="col-auto">
            <label class="form-label mb-1 fw-bold"><i class="fas fa-book me-1"></i>Taranja</label>
            <div class="form-control bg-light"><?= htmlspecialchars($matiere) ?></div>
            <input type="hidden" name="matiere" value="<?= htmlspecialchars($matiere) ?>">
        </div>
        <?php endif; ?>

        <div class="col-auto">
            <label class="form-label mb-1"><i class="fas fa-users me-1"></i>Kilasy</label>
            <select name="classe" class="form-select" onchange="this.form.submit()">
                <?php foreach ($classes as $c): ?>
                <option value="<?= htmlspecialchars($c) ?>" <?= $c === $classe ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-auto">
            <label class="form-label mb-1"><i class="fas fa-calendar me-1"></i>Taom-pianarana</label>
            <?= select_taom_pianarana('taom_pianarana', $taom) ?>
        </div>

        <div class="col-auto">
            <button type="submit" class="btn btn-outline-secondary">
                <i class="fas fa-filter me-1"></i>Hamafio
            </button>
        </div>
    </form>

    <!-- Badge matière + kilasy active -->
    <div class="mb-3">
        <span class="badge bg-primary fs-6"><i class="fas fa-book-open me-1"></i><?= htmlspecialchars($matiere) ?></span>
        <span class="badge bg-secondary fs-6 ms-1"><i class="fas fa-users me-1"></i><?= htmlspecialchars($classe) ?></span>
        <span class="badge bg-success fs-6 ms-1"><i class="fas fa-calendar me-1"></i><?= htmlspecialchars($taom) ?></span>
    </div>

    <!-- === FORMULAIRE D'AJOUT DE NOTES === -->
    <?php if (!empty($classe) && count($eleves) > 0): ?>
    <form method="post" class="mb-4">
        <?= csrf_field() ?>
        <input type="hidden" name="add_naoty" value="1">
        <input type="hidden" name="taom_pianarana" value="<?= htmlspecialchars($taom) ?>">
        <div class="card">
            <div class="card-header fw-bold">
                <i class="fas fa-plus-circle me-1"></i>Ampidiro ny naoty — <?= htmlspecialchars($matiere) ?> / <?= htmlspecialchars($classe) ?>
            </div>
            <div class="card-body">
                <div class="row g-2 mb-3">
                    <div class="col-auto">
                        <label class="form-label mb-0">Telovolana</label>
                        <select name="telovolana" class="form-select form-select-sm">
                            <option value="1">Telovolana 1</option>
                            <option value="2">Telovolana 2</option>
                            <option value="3">Telovolana 3</option>
                        </select>
                    </div>
                    <div class="col-auto">
                        <label class="form-label mb-0">Coefficient</label>
                        <input type="number" name="coefficient" value="1" min="0.5" max="10" step="0.5"
                               class="form-control form-control-sm" style="width:90px;">
                    </div>
                </div>
                <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead class="table-light">
                        <tr>
                            <th>Anarana</th>
                            <th>Fanampiny</th>
                            <th style="width:90px">Naoty (/20)</th>
                            <th>Type</th>
                            <th>Appreciation</th>
                            <th>Daty</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($eleves as $el): ?>
                        <tr>
                            <td><?= htmlspecialchars($el['anarana']) ?></td>
                            <td><?= htmlspecialchars($el['fanampiny']) ?></td>
                            <td>
                                <input type="number" name="note[<?= $el['id'] ?>]"
                                       class="form-control form-control-sm" min="0" max="20" step="0.01">
                            </td>
                            <td>
                                <select name="type_note[<?= $el['id'] ?>]" class="form-select form-select-sm">
                                    <option value="Fanadinana">Fanadinana</option>
                                    <option value="Devoir">Devoir</option>
                                    <option value="TP">TP</option>
                                    <option value="Participation">Participation</option>
                                </select>
                            </td>
                            <td>
                                <input type="text" name="appreciation[<?= $el['id'] ?>]" class="form-control form-control-sm">
                            </td>
                            <td>
                                <input type="date" name="date_note[<?= $el['id'] ?>]"
                                       class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <button class="btn btn-success" type="submit">
                    <i class="fas fa-save me-1"></i>Tehirizo ny naoty
                </button>
            </div>
        </div>
    </form>
    <?php elseif (!empty($classe)): ?>
        <div class="alert alert-info">Tsy misy mpianatra amin'ity kilasy ity (<?= htmlspecialchars($taom) ?>).</div>
    <?php endif; ?>

    <!-- === NOTES EXISTANTES === -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-list me-1"></i>Naoty efa misy —
            <b><?= htmlspecialchars($matiere) ?></b> / <?= htmlspecialchars($classe) ?> / <?= htmlspecialchars($taom) ?>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead>
                    <tr>
                        <th>Anarana</th>
                        <th>Fanampiny</th>
                        <th>Naoty</th>
                        <th>Coef</th>
                        <th>Telovolana</th>
                        <th>Type</th>
                        <th>Daty</th>
                        <th>Appreciation</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($notes as $n): ?>
                    <tr>
                        <td><?= htmlspecialchars($n['anarana']) ?></td>
                        <td><?= htmlspecialchars($n['fanampiny']) ?></td>
                        <td><strong><?= htmlspecialchars($n['note']) ?></strong>/20</td>
                        <td><?= htmlspecialchars($n['coefficient']) ?></td>
                        <td>T<?= htmlspecialchars($n['telovolana']) ?></td>
                        <td><?= htmlspecialchars($n['type_note']) ?></td>
                        <td><?= htmlspecialchars($n['date_note']) ?></td>
                        <td><?= htmlspecialchars($n['appreciation']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$notes): ?>
                    <tr><td colspan="8" class="text-muted text-center py-3">Tsy misy naoty.</td></tr>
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
