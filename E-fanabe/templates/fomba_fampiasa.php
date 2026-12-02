<?php
require_once __DIR__ . '/../config/lang.php';
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(tr("Fepetra amin'ny Fampiasana", "Conditions d'utilisation")) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php include __DIR__ . '/pwa_head.php'; ?>
</head>
<body class="bg-light">
<div class="container my-5">
    <div class="d-flex justify-content-end mb-3">
        <?= render_lang_switcher('light') ?>
    </div>
    <h1 class="mb-4 text-center"><?= htmlspecialchars(tr("Fepetra amin'ny Fampiasana", "Conditions d'utilisation")) ?></h1>
    <div class="card shadow-sm">
        <div class="card-body">
            <?php if (current_lang() === 'fr'): ?>
            <p>
                Ces conditions s'appliquent à toute personne accédant à la plateforme « E-Fanabe ».
                En l'utilisant, vous acceptez sans réserve les termes décrits ci-dessous.
            </p>
            <h4>1. Objectif de la plateforme</h4>
            <p>
                Espace dédié à l'apprentissage et à la gestion scolaire : partage de cours, devoirs, notes, emploi du temps et messagerie interne.
            </p>
            <h4>2. Inscription et accès</h4>
            <p>
                L'accès est réservé aux utilisateurs autorisés par l'administration. Les informations fournies doivent être exactes.
            </p>
            <h4>3. Contenus publiés</h4>
            <p>
                Chaque utilisateur est responsable des textes, fichiers et images qu'il publie sur la plateforme.
            </p>
            <h4>4. Données et confidentialité</h4>
            <p>
                Les données collectées sont utilisées exclusivement pour le fonctionnement pédagogique et administratif de l'établissement.
            </p>
            <h4>5. Modifications</h4>
            <p>
                L'administration peut mettre à jour ces conditions à tout moment.
            </p>
            <hr>
            <p class="text-muted"><em>Pour toute question, veuillez contacter l'administration via la messagerie interne.</em></p>
            <?php else: ?>
            <p>
                Ireto fepetra ireto dia mihatra amin'ny olona rehetra miditra sy mampiasa ny sehatra fitsapana “E-Fanabe”. 
                Amin'ny fidirana sy fampiasana ity sehatra ity dia manaiky tsy misy fepetra ianao amin'ny voalaza eto ambany, na dia sehatra andrana aza io.
            </p>
            <h4>1. Tanjona amin'ny sehatra</h4>
            <p>
                Sehatra natao ho an'ny fitsapana sy fianarana, ahafahan'ny mpampiasa mizara rakitra, mandefa na mandray devoir, ary mifandray amin'ny fomba ara-pampianarana. 
                Tsy misy asa ara-barotra na mari-pahaizana ofisialy omena amin'ity sehatra ity.
            </p>
            <h4>2. Fisoratana anarana sy fidirana</h4>
            <p>
                Ny fisoratana anarana dia natokana ho an'ireo mpampiasa nahazo fankatoavana. 
                Tsy maintsy marina sy havaozina raha ilaina ny vaovao omena.
            </p>
            <h4>3. Fampiasana votoaty</h4>
            <p>
                Tompon'andraikitra amin'ny zavatra apetrany ny mpampiasa tsirairay (lahatsoratra, rakitra, sary, sns). 
                Tsy azo ekena ny famoahana votoaty manala-baraka, manohintohina, na manohitra ny lalàna na ny tanjon'ny sehatra.
            </p>
            <h4>4. Angon-drakitra sy tsiambaratelo</h4>
            <p>
                Tsy tokony hisy angon-drakitra saro-pady atao eto. 
                Ny vaovao angonina dia ampiasaina fotsiny amin'ny fikarakarana sy fanatsarana ny sehatra fitsapana, ary tsy omena antoko fahatelo.
            </p>
            <h4>5. Fahafahana sy fanavaozana</h4>
            <p>
                Mety hisy fahatapahana, fiovana, na fitsapana tsy misy filazana mialoha amin'ny sehatra. 
                Tsy voatery ho azo antoka ny fitohizan'ny asa sy ny fahavononan'ny data.
            </p>
            <h4>6. Andraikitry ny mpampiasa</h4>
            <p>
                Tokony hanaraka lalàna, etika, ary ny fitsipika voalaza eto ny rehetra. 
                Ny mpampiasa dia tompon'andraikitra amin'ny tahiry manokanany, ary tsy hanana zo hitaraina amin'ny fahaverezan-dato.
            </p>
            <h4>7. Fanovana ny fepetra</h4>
            <p>
                Azon'ny mpitantana havaozina na ovaina araka izay ilaina ireto fepetra ireto. 
                Hampahafantarina amin'ny alalan'ny sehatra ireo fanovana lehibe.
            </p>
            <hr>
            <p class="text-muted"><em>
                Ny fandraisana anjara sy fampiasana ny sehatra dia midika ho fankatoavana ireo fepetra ireo. 
                Raha misy fanontaniana dia mifandraisa amin'ny mpikarakara amin'ny alalan'ny pejy fifandraisana.
            </em></p>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
