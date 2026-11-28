 <nav class="menu-ankavia" id="menu-ankavia">
        <div class="pt-3 pb-2 text-center">
            <div class="logo-container">
    <img src="../../logo.png" alt="sary-famantarana" class="logo-img">
</div>
<h5 class="mb-0">Ny kaontinao</h5>
        </div>
        <button class="tsindry-hamburger" id="tsindry-hamburger" aria-label="Afficher le menu">
    <i class="fas fa-bars"></i>
</button>
        <div class="mt-3">
            <a href="lohany_mpampianatra.php"><i class="fas fa-home"></i> Pejy fandraisana</a>
            <a href="naoty_omena.php"><i class="fas fa-pen"></i> Fitantanana naoty</a>
            <a href="fandaharam_potoana_mpampianatra.php"><i class="fas fa-calendar-alt"></i> Fandaharam-potoana</a>
            <a href="rakitra.php"><i class="fas fa-folder-open"></i> Rakitra & Cours</a>
            <a href="vaovao.php"><i class="fas fa-newspaper"></i> Vaovao</a>
            <a href="hafatra.php"><i class="fas fa-comments"></i> Hafatra<?php
                if (!empty($_SESSION['id'])) {
                    require_once __DIR__ . '/../config/messaging.php';
                    $nbMsg = count_unread_messages($pdo, 'mpampianatra', (int)$_SESSION['id']);
                    if ($nbMsg > 0) echo " <span class='badge bg-danger ms-1'>{$nbMsg}</span>";
                }
            ?></a>
            <a href="rendre_devoir.php"><i class="fas fa-file-upload"></i> Devoirs</a>
            <a href="../chatbot.php"><i class="fas fa-robot"></i> Boty Malagasy</a>
            <a href="profil.php"><i class="fas fa-id-card"></i> Profil ahy</a>
            <a href="../mivoaka.php"><i class="fas fa-sign-out"></i> Hivoaka</a>
        </div>
    </nav>