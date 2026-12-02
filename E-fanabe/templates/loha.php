<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/lang.php';

$avatar = "https://via.placeholder.com/40"; // sary par défaut

if (isset($_SESSION['id']) && isset($_SESSION['profil'])) {
    $id = $_SESSION['id'];
    $profil = $_SESSION['profil'];
    if ($profil === 'mpampianatra') {
        $stmt = $pdo->prepare("SELECT sary FROM mpampianatra WHERE id=?");
        $stmt->execute([$id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!empty($user['sary'])) {
            $avatar = "/templates/mpitantana/rakitra_sary/mpampianatra/" . htmlspecialchars($user['sary']);
        }
    } elseif ($profil === 'mpianatra') {
        $stmt = $pdo->prepare("SELECT sary FROM mpianatra WHERE id=?");
        $stmt->execute([$id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!empty($user['sary'])) {
            $avatar = "/templates/mpitantana/rakitra_sary/mpianatra/" . htmlspecialchars($user['sary']);
        }
    }
}
?>
<header class="lohany">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center">
                <button class="tsindry-hamburger" id="tsindry-hamburger">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="h4 mb-0">E-Fanabe</h1>
            </div>
            <div class="d-flex align-items-center gap-2">
                <?= render_lang_switcher('header') ?>
                <button type="button" id="efanabe-header-pwa-btn" class="btn btn-sm btn-outline-light"
                        onclick="window.efanabeInstallPWA && window.efanabeInstallPWA()"
                        title="<?= htmlspecialchars(t('install_app')) ?>"
                        style="display:inline-flex;align-items:center;gap:5px;">
                    <i class="fas fa-download"></i><span class="d-none d-md-inline">App</span>
                </button>
                <span class="d-none d-lg-inline"><?= htmlspecialchars(t('welcome')) ?></span>
                <img src="<?= $avatar ?>" alt="<?= htmlspecialchars(tr("Sarin'ny mpampiasa", "Photo de profil")) ?>" class="rounded-circle" style="width:36px;height:36px;object-fit:cover;">
                <a href="/templates/mivoaka.php"
                   class="btn btn-sm btn-warning text-white d-inline-flex align-items-center gap-1"
                   title="<?= htmlspecialchars(t('logout')) ?>">
                    <i class="fas fa-sign-out-alt"></i>
                    <span class="d-none d-sm-inline"><?= htmlspecialchars(t('logout')) ?></span>
                </a>
            </div>
        </div>
    </div>
</header>
