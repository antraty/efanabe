<?php require_once __DIR__ . '/../config/lang.php'; ?>
<nav class="menu-ankavia" id="menu-ankavia">
    <div class="pt-3 pb-2 text-center">
        <div class="logo-container">
            <img src="../../logo.png" alt="sary-famantarana" class="logo-img">
        </div>
        <h5 class="mb-0"><?= htmlspecialchars(t('your_account')) ?></h5>
    </div>
    <div class="mt-3">
        <a href="fandraisana.php"><i class="fas fa-home"></i> <?= htmlspecialchars(t('home')) ?></a>
        <a href="fanoratana_mpianatra.php"><i class="fas fa-user-plus"></i> <?= htmlspecialchars(tr("Fisoratana anarana mpianatra", "Inscription élève")) ?></a>
        <a href="fanoratana_mpampianatra.php"><i class="fas fa-user-tie"></i> <?= htmlspecialchars(tr("Fisoratana anarana mpampianatra", "Inscription professeur")) ?></a>
        <a href="lisitra_mpampianatra.php"><i class="fas fa-users"></i> <?= htmlspecialchars(tr("Lisitry ny mpampianatra", "Liste des professeurs")) ?></a>
        <a href="lisitra_mpianatra.php"><i class="fas fa-users"></i> <?= htmlspecialchars(tr("Lisitry ny mpianatra", "Liste des élèves")) ?></a>
        <a href="import_mpianatra.php"><i class="fas fa-file-import"></i> <?= htmlspecialchars(tr("Hanafatra mpianatra (CSV)", "Importer élèves (CSV)")) ?></a>
        <a href="bulletin.php"><i class="fas fa-file-alt"></i> <?= htmlspecialchars(tr("Bulletin naoty", "Bulletins de notes")) ?></a>
        <a href="lisitra_fandaharana.php"><i class="fas fa-calendar-alt"></i> <?= htmlspecialchars(tr("Lisitry ny fandaharam-potoana", "Liste emploi du temps")) ?></a>
        <a href="fampidirana_fandaharana.php"><i class="fas fa-calendar-plus"></i> <?= htmlspecialchars(tr("Hanampy fandaharam-potoana", "Ajouter emploi du temps")) ?></a>
        <a href="liste_vaovao.php"><i class="fas fa-newspaper"></i> <?= htmlspecialchars(tr("Lisitry ny vaovao", "Liste des actualités")) ?></a>
        <a href="fampahafantarana.php"><i class="fas fa-info-circle"></i> <?= htmlspecialchars(tr("Hanampy vaovao/fampahafantarana", "Publier une actualité")) ?></a>
        <a href="email_groupe.php"><i class="fas fa-envelope-open-text"></i> <?= htmlspecialchars(tr("Email iombonana", "Email groupé")) ?></a>
        <a href="hafatra.php"><i class="fas fa-comments"></i> <?= htmlspecialchars(t('messages')) ?><?php
            if (!empty($_SESSION['id'])) {
                require_once __DIR__ . '/../config/messaging.php';
                $nbMsg = count_unread_messages($pdo, 'admin', (int)$_SESSION['id']);
                if ($nbMsg > 0) echo " <span class='badge bg-danger ms-1'>{$nbMsg}</span>";
            }
        ?></a>
        <a href="fahatarana_tsy_fahatongavana.php"><i class="fas fa-user-clock"></i> <?= htmlspecialchars(tr("Fahatarana sy tsy fahantongavana", "Retards et absences")) ?></a>
        <a href="historique.php"><i class="fas fa-history"></i> <?= htmlspecialchars(tr("Tantaran'ny hetsika", "Historique d'activité")) ?></a>
        <a href="config_sekoly.php"><i class="fas fa-cog"></i> <?= htmlspecialchars(tr("Fitanterana sekoly (taom-pianarana)", "Configuration école (année)")) ?></a>
    </div>
</nav>
