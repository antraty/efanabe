<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/sekoly.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM mpampianatra WHERE id=?");
$stmt->execute([$id]);
$mpampianatra = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$mpampianatra) { echo "Mpampianatra tsy hita."; exit; }

// Charger les matières actuelles
$tarianja_existants = get_taranja_mpampianatra($pdo, $id);

$hafatra = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $anarana           = htmlspecialchars($_POST['anarana']);
    $fanampiny         = htmlspecialchars($_POST['fanampiny']);
    $cin               = htmlspecialchars($_POST['cin']);
    $daty_nahaterahana = $_POST['daty_nahaterahana'];
    $lahy_vavy         = $_POST['lahy_vavy'];
    $finday            = htmlspecialchars($_POST['finday'] ?? '');
    $mailaka           = trim($_POST['mailaka'] ?? '');
    $adiresy           = htmlspecialchars($_POST['adiresy'] ?? '');
    $diploma           = htmlspecialchars($_POST['diploma'] ?? '');
    $solonanarana      = trim($_POST['solonanarana'] ?? '');
    $tenimiafina_vaovao= $_POST['tenimiafina_vaovao'] ?? '';

    // Multi-matières
    $tarianja_brut = $_POST['tarianja'] ?? [];
    if (!is_array($tarianja_brut)) $tarianja_brut = [];
    $nouvelles_tarianja = array_filter(array_map('trim', $tarianja_brut));
    $taranja_principal = !empty($nouvelles_tarianja) ? implode(', ', $nouvelles_tarianja) : '';

    $chk = $pdo->prepare("SELECT id FROM mpampianatra WHERE solonanarana = ? AND id != ?");
    $chk->execute([$solonanarana, $id]);
    if ($solonanarana === '' || $chk->fetch()) {
        $hafatra = '<div class="alert alert-danger">Efa misy mampiasa io solon\'anarana io na foana.</div>';
    } else {
        $anarana_sary = $mpampianatra['sary'];
        if (isset($_FILES['sary']) && $_FILES['sary']['error'] === UPLOAD_ERR_OK) {
            $fanitarana = strtolower(pathinfo($_FILES['sary']['name'], PATHINFO_EXTENSION));
            if (in_array($fanitarana, ['jpg','jpeg','png','gif','webp'])) {
                if (!is_dir('rakitra_sary/mpampianatra')) mkdir('rakitra_sary/mpampianatra', 0777, true);
                $anarana_sary = uniqid('mpampianatra_').'.'.$fanitarana;
                move_uploaded_file($_FILES['sary']['tmp_name'], 'rakitra_sary/mpampianatra/'.$anarana_sary);
            }
        }

        if ($tenimiafina_vaovao !== '') {
            $hash = password_hash($tenimiafina_vaovao, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE mpampianatra
                SET anarana=?, fanampiny=?, cin=?, daty_nahaterahana=?,
                    lahy_vavy=?, finday=?, mailaka=?, adiresy=?, diploma=?, taranja=?, solonanarana=?, tenimiafina=?, sary=?
                WHERE id=?");
            $ok = $stmt->execute([$anarana, $fanampiny, $cin, $daty_nahaterahana,
                $lahy_vavy, $finday, $mailaka ?: null, $adiresy, $diploma, $taranja_principal, $solonanarana, $hash, $anarana_sary, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE mpampianatra
                SET anarana=?, fanampiny=?, cin=?, daty_nahaterahana=?,
                    lahy_vavy=?, finday=?, mailaka=?, adiresy=?, diploma=?, taranja=?, solonanarana=?, sary=?
                WHERE id=?");
            $ok = $stmt->execute([$anarana, $fanampiny, $cin, $daty_nahaterahana,
                $lahy_vavy, $finday, $mailaka ?: null, $adiresy, $diploma, $taranja_principal, $solonanarana, $anarana_sary, $id]);
        }

        if ($ok) {
            // Mettre à jour les matières
            set_taranja_mpampianatra($pdo, $id, $nouvelles_tarianja);
            header('Location: lisitra_mpampianatra.php?ok=1');
            exit;
        } else {
            $hafatra = '<div class="alert alert-danger">Nisy olana tamin\'ny fanavaozana.</div>';
        }
    }
    // Recharger les matières pour affichage
    $tarianja_existants = array_filter(array_map('trim', $_POST['tarianja'] ?? []));
}
$tarianja_json = json_encode(array_values($tarianja_existants));
?>
<!DOCTYPE html>
<html lang="mg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ovaina mpampianatra</title>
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
    <h2 class="mb-4"><i class="fas fa-user-edit me-2"></i>Ovaina mpampianatra</h2>
    <?php if ($hafatra) echo $hafatra; ?>
    <form class="row g-3" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="col-md-6">
            <label class="form-label">Anarana</label>
            <input type="text" class="form-control" name="anarana" value="<?= htmlspecialchars($mpampianatra['anarana']) ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Fanampiny</label>
            <input type="text" class="form-control" name="fanampiny" value="<?= htmlspecialchars($mpampianatra['fanampiny']) ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">CIN</label>
            <input type="text" class="form-control" name="cin" value="<?= htmlspecialchars($mpampianatra['cin']) ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label">Daty nahaterahana</label>
            <input type="date" class="form-control" name="daty_nahaterahana" value="<?= htmlspecialchars($mpampianatra['daty_nahaterahana']) ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label">Lahy/Vavy</label>
            <select class="form-select" name="lahy_vavy">
                <option value="lahy" <?= $mpampianatra['lahy_vavy']==='lahy'?'selected':'' ?>>Lahy</option>
                <option value="vavy" <?= $mpampianatra['lahy_vavy']==='vavy'?'selected':'' ?>>Vavy</option>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label">Nomeraon-telefaonina</label>
            <input type="tel" class="form-control" name="finday" value="<?= htmlspecialchars($mpampianatra['finday'] ?? '') ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label">Mailaka (Email)</label>
            <input type="email" class="form-control" name="mailaka" value="<?= htmlspecialchars($mpampianatra['mailaka'] ?? '') ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label">Adiresy</label>
            <input type="text" class="form-control" name="adiresy" value="<?= htmlspecialchars($mpampianatra['adiresy'] ?? '') ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label">Diploma</label>
            <input type="text" class="form-control" name="diploma" value="<?= htmlspecialchars($mpampianatra['diploma'] ?? '') ?>">
        </div>

        <!-- === MULTI-MATIÈRES === -->
        <div class="col-12">
            <label class="form-label fw-bold"><i class="fas fa-book me-1"></i>Taranja ampianarina (azo maromaro)</label>
            <div class="card border-primary">
                <div class="card-body">
                    <div id="tarianja-container" class="mb-3"></div>
                    <div class="input-group">
                        <input type="text" id="taranja-input" class="form-control"
                            placeholder="Ex: Matematika, Fizika...">
                        <button type="button" class="btn btn-outline-primary" onclick="ajouterTaranja()">
                            <i class="fas fa-plus"></i> Ampio
                        </button>
                    </div>
                    <small class="text-muted">Tsindrio "Ampio" na Enter aorian'ny fanoratana ny taranja tsirairay.</small>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <label class="form-label">Solon'anarana (Username)</label>
            <input type="text" class="form-control" name="solonanarana" value="<?= htmlspecialchars($mpampianatra['solonanarana'] ?? '') ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Tenimiafina vaovao <small class="text-muted">(avelao foana raha tsy ovaina)</small></label>
            <input type="password" class="form-control" name="tenimiafina_vaovao" autocomplete="new-password" placeholder="••••••••">
        </div>
        <div class="col-md-6">
            <label class="form-label">Sary vaovao (optionnel)</label>
            <input type="file" class="form-control" name="sary" accept="image/*">
            <?php if (!empty($mpampianatra['sary'])): ?>
                <div class="mt-1">
                    <img src="../rakitra_sary/mpampianatra/<?= htmlspecialchars($mpampianatra['sary']) ?>"
                         alt="Photo" style="height:50px;border-radius:50%;object-fit:cover;">
                    <small class="text-muted ms-2"><?= htmlspecialchars($mpampianatra['sary']) ?></small>
                </div>
            <?php endif; ?>
        </div>
        <div class="col-12 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Tehirizo</button>
            <a href="lisitra_mpampianatra.php" class="btn btn-secondary">Hiala</a>
        </div>
    </form>
</div>
</main>
<?php include("../tongony.php"); ?>
<script src="../script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const tarianja = <?= $tarianja_json ?>;

function ajouterTaranja() {
    const input = document.getElementById('taranja-input');
    const val = input.value.trim();
    if (!val) return;
    if (tarianja.includes(val)) { input.value = ''; return; }
    tarianja.push(val);
    afficherTarianja();
    input.value = '';
    input.focus();
}

function retirerTaranja(idx) {
    tarianja.splice(idx, 1);
    afficherTarianja();
}

function afficherTarianja() {
    const container = document.getElementById('tarianja-container');
    if (tarianja.length === 0) {
        container.innerHTML = '<p class="text-muted small mb-0">Tsy mbola nisy taranja nampidirina.</p>';
        return;
    }
    let html = '<div class="d-flex flex-wrap gap-2">';
    tarianja.forEach((t, i) => {
        html += `<span class="badge bg-primary fs-6 d-flex align-items-center gap-1">
            <i class="fas fa-book-open"></i> ${escHtml(t)}
            <input type="hidden" name="tarianja[]" value="${escHtml(t)}">
            <button type="button" class="btn-close btn-close-white ms-1" style="font-size:0.6rem"
                onclick="retirerTaranja(${i})" aria-label="Retirez"></button>
        </span>`;
    });
    html += '</div>';
    container.innerHTML = html;
}

function escHtml(s) {
    return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

document.getElementById('taranja-input').addEventListener('keydown', function(e){
    if (e.key === 'Enter') { e.preventDefault(); ajouterTaranja(); }
});

afficherTarianja();
</script>
</body>
</html>
