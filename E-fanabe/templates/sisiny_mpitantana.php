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
        <a href="fandraisana.php"><i class="fas fa-home"></i> Pejy fandraisana</a>
        <a href="fanoratana_mpianatra.php"><i class="fas fa-user-plus"></i> Fisoratana anarana mpianatra</a>
        <a href="fanoratana_mpampianatra.php"><i class="fas fa-user-tie"></i> Fisoratana anarana mpampianatra</a>
        <a href="lisitra_mpampianatra.php"><i class="fas fa-users"></i> Lisitry ny mpampianatra</a>
        <a href="lisitra_mpianatra.php"><i class="fas fa-users"></i> Lisitry ny mpianatra</a>
        <a href="import_mpianatra.php"><i class="fas fa-file-import"></i> Hanafatra mpianatra (CSV)</a>
        <a href="bulletin.php"><i class="fas fa-file-alt"></i> Bulletin naoty</a>
        <a href="lisitra_fandaharana.php"><i class="fas fa-calendar-alt"></i> Lisitry ny fandaharam-potoana</a>
        <a href="fampidirana_fandaharana.php"><i class="fas fa-calendar-plus"></i> Hanampy fandaharam-potoana</a>
        <a href="liste_vaovao.php"><i class="fas fa-newspaper"></i> Lisitry ny vaovao</a>
        <a href="fampahafantarana.php"><i class="fas fa-info-circle"></i> Hanampy vaovao/fampahafantarana</a>
        <a href="email_groupe.php"><i class="fas fa-envelope-open-text"></i> Email iombonana</a>
        <a href="hafatra.php"><i class="fas fa-comments"></i> Hafatra<?php
            if (!empty($_SESSION['id'])) {
                require_once __DIR__ . '/../config/messaging.php';
                $nbMsg = count_unread_messages($pdo, 'admin', (int)$_SESSION['id']);
                if ($nbMsg > 0) echo " <span class='badge bg-danger ms-1'>{$nbMsg}</span>";
            }
        ?></a>
        <a href="fahatarana_tsy_fahatongavana.php"><i class="fas fa-user-clock"></i> Fahatarana sy tsy fahantongavana</a>
        <a href="historique.php"><i class="fas fa-history"></i> Tantaran'ny hetsika</a>
        <a href="config_sekoly.php"><i class="fas fa-cog"></i> Fitanterana sekoly (taom-pianarana)</a>
        <a href="../mivoaka.php"><i class="fas fa-sign-out-alt"></i> Hivoaka</a>
    </div>
</nav>