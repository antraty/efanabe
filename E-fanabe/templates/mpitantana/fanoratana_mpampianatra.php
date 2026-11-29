<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/sekoly.php';

$hafatra = "";
$taom_courant = get_taom_pianarana($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $anarana       = htmlspecialchars($_POST['anarana']);
    $fanampiny     = htmlspecialchars($_POST['fanampiny']);
    $cin           = htmlspecialchars($_POST['cin']);
    $daty_nahaterahana = $_POST['daty_nahaterahana'];
    $lahy_vavy     = $_POST['lahy_vavy'];
    $finday        = htmlspecialchars($_POST['finday'] ?? '');
    $mailaka       = trim($_POST['mailaka'] ?? '');
    $adiresy       = htmlspecialchars($_POST['adiresy'] ?? '');
    $diploma       = htmlspecialchars($_POST['diploma'] ?? '');
    $solonanarana  = trim($_POST['solonanarana']);
    $tenimiafina   = password_hash($_POST['tenimiafina'], PASSWORD_DEFAULT);

    // Multi-matières
    $tarianja_brut = $_POST['tarianja'] ?? [];
    if (!is_array($tarianja_brut)) $tarianja_brut = [];
    $tarianja = array_filter(array_map('trim', $tarianja_brut));
    $taranja_principal = !empty($tarianja) ? implode(', ', $tarianja) : '';

    // Photo
    $anarana_sary = null;
    if (isset($_FILES['sary']) && $_FILES['sary']['error'] === UPLOAD_ERR_OK) {
        $fanitarana = strtolower(pathinfo($_FILES['sary']['name'], PATHINFO_EXTENSION));
        if (in_array($fanitarana, ['jpg','jpeg','png','gif','webp'])) {
            if (!is_dir('rakitra_sary/mpampianatra')) mkdir('rakitra_sary/mpampianatra', 0777, true);
            $anarana_sary = uniqid('mpampianatra_').'.'.$fanitarana;
            move_uploaded_file($_FILES['sary']['tmp_name'], 'rakitra_sary/mpampianatra/'.$anarana_sary);
        }
    }

    $chk = $pdo->prepare("SELECT id FROM mpampianatra WHERE solonanarana = ?");
    $chk->execute([$solonanarana]);
    if ($chk->fetch()) {
        $hafatra = '<div class="alert alert-danger">Ce nom d\'utilisateur existe déjà.</div>';
    } else {
        $fanoratra = $pdo->prepare("INSERT INTO mpampianatra
            (anarana, fanampiny, cin, daty_nahaterahana, lahy_vavy, finday, mailaka, adiresy, diploma, taranja, solonanarana, tenimiafina, sary)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $ok = $fanoratra->execute([
            $anarana, $fanampiny, $cin, $daty_nahaterahana, $lahy_vavy,
            $finday, $mailaka ?: null, $adiresy, $diploma, $taranja_principal,
            $solonanarana, $tenimiafina, $anarana_sary
        ]);
        if ($ok) {
            $profId = (int)$pdo->lastInsertId();
            set_taranja_mpampianatra($pdo, $profId, $tarianja);
            $hafatra = '<div class="alert alert-success"><i class="fas fa-check-circle me-1"></i>Mpampianatra voasoratra soa aman-tsara!</div>';
        } else {
            $hafatra = '<div class="alert alert-danger">Nisy olana tamin\'ny fisoratana anarana.</div>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="mg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fisoratana anarana mpampianatra</title>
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
        <h2><i class="fas fa-user-tie me-2"></i>Fisoratana anarana mpampianatra</h2>
        <?php if ($hafatra) echo $hafatra; ?>
        <form class="row g-3 mt-2" method="post" enctype="multipart/form-data" autocomplete="off">
            <?php echo csrf_field(); ?>
            <div class="col-md-6">
                <label class="form-label">Anarana</label>
                <input type="text" class="form-control" name="anarana" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Fanampiny</label>
                <input type="text" class="form-control" name="fanampiny" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Nomerao CIN</label>
                <input type="text" class="form-control" name="cin" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Daty nahaterahana</label>
                <input type="date" class="form-control" name="daty_nahaterahana" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Lahy/Vavy</label>
                <select class="form-select" name="lahy_vavy" required>
                    <option value="lahy">Lahy</option>
                    <option value="vavy">Vavy</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Nomeraon-telefaonina</label>
                <input type="tel" class="form-control" name="finday">
            </div>
            <div class="col-md-6">
                <label class="form-label">Mailaka (Email)</label>
                <input type="email" class="form-control" name="mailaka" placeholder="exemple@email.mg">
            </div>
            <div class="col-md-6">
                <label class="form-label">Adiresy</label>
                <input type="text" class="form-control" name="adiresy">
            </div>
            <div class="col-md-6">
                <label class="form-label">Diploma</label>
                <input type="text" class="form-control" name="diploma">
            </div>

            <!-- === MULTI-MATIÈRES === -->
            <div class="col-12">
                <label class="form-label fw-bold"><i class="fas fa-book me-1"></i>Taranja ampianarina (azo maromaro)</label>
                <div class="card border-primary">
                    <div class="card-body">
                        <div id="tarianja-container" class="mb-3">
                            <!-- Les matières ajoutées s'affichent ici -->
                        </div>
                        <div class="input-group">
                            <input type="text" id="taranja-input" class="form-control"
                                placeholder="Ex: Matematika, Fizika, Siansa..." >
                            <button type="button" class="btn btn-outline-primary" onclick="ajouterTaranja()">
                                <i class="fas fa-plus"></i> Ampio
                            </button>
                        </div>
                        <small class="text-muted">Tsindrio "Ampio" na Enter aorian'ny fanoratana ny taranja tsirairay.</small>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <label class="form-label"><span class="text-danger">*</span> Solon'anarana (Username)</label>
                <input type="text" class="form-control" name="solonanarana" required>
            </div>
            <div class="col-md-6">
                <label class="form-label"><span class="text-danger">*</span> Tenimiafina</label>
                <input type="password" class="form-control" name="tenimiafina" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Sary (photo de profil)</label>
                <input type="file" class="form-control" name="sary" accept="image/*">
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Tehirizo</button>
            </div>
        </form>
    </div>
</main>
<?php include("../tongony.php"); ?>
</body>
<script src="../script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const tarianja = [];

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

// Permettre Enter pour ajouter
document.getElementById('taranja-input').addEventListener('keydown', function(e){
    if (e.key === 'Enter') { e.preventDefault(); ajouterTaranja(); }
});

// Init
afficherTarianja();
</script>
</html>
