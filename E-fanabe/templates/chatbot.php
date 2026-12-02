<?php
require_once __DIR__ . '/../config/auth.php';
require_role(['mpampianatra', 'mpianatra', 'admin']);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/sekoly.php';
require_once __DIR__ . '/../config/bulletin_helper.php';
require_once __DIR__ . '/../config/messaging.php';
date_default_timezone_set('Indian/Antananarivo');

$profil = $_SESSION['profil'] ?? 'mpianatra';
$userId = (int)($_SESSION['id'] ?? 0);

$backUrl = '/templates/mpianatra/lohany.php';
if ($profil === 'mpampianatra') {
    $backUrl = '/templates/mpampianatra/lohany_mpampianatra.php';
} elseif ($profil === 'admin') {
    $backUrl = '/templates/mpitantana/fandraisana.php';
}

/**
 * Construit le contexte personnalisé (profil, données, historiques) de l'utilisateur connecté
 * pour que Boty réponde en fonction de son compte et des fonctionnalités d'E-Fanabe.
 */
function build_boty_user_context(PDO $pdo, string $profil, int $userId): array
{
    $taom = get_taom_pianarana($pdo);
    $ctx = [
        'role'            => $profil,
        'user_id'         => $userId,
        'taom_pianarana'  => $taom,
        'today'           => date('Y-m-d'),
        'unread_messages' => count_unread_messages($pdo, $profil, $userId),
        'recent_messages' => [],
        'sent_messages_count' => 0,
    ];

    try {
        $sm = $pdo->prepare(
            "SELECT sender_name, sender_role, sujet, voavaky, created_at
             FROM hafatra
             WHERE recipient_role = ? AND recipient_id = ?
             ORDER BY created_at DESC, id DESC LIMIT 5"
        );
        $sm->execute([$profil, $userId]);
        $ctx['recent_messages'] = $sm->fetchAll(PDO::FETCH_ASSOC);

        $sc = $pdo->prepare("SELECT COUNT(*) FROM hafatra WHERE sender_role = ? AND sender_id = ?");
        $sc->execute([$profil, $userId]);
        $ctx['sent_messages_count'] = (int)$sc->fetchColumn();
    } catch (Throwable $e) {}

    if ($profil === 'mpianatra') {
        $profile = [];
        try {
            $sp = $pdo->prepare(
                "SELECT id, anarana, fanampiny, kilasy, taom_pianarana, solonanarana, daty_nahaterahana,
                        finday_ray, finday_reny, mailaka_ray, mailaka_reny
                 FROM mpianatra WHERE id = ?"
            );
            $sp->execute([$userId]);
            $profile = $sp->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {}

        $kilasy = $profile['kilasy'] ?? ($_SESSION['kilasy'] ?? '');
        $studentTaom = $profile['taom_pianarana'] ?? $taom;
        $ctx['profile'] = $profile;

        // Dernières notes
        try {
            $sn = $pdo->prepare(
                "SELECT matiere, note, coefficient, telovolana, taom_pianarana, type_note, date_note, appreciation
                 FROM notes
                 WHERE id_mpianatra = ?
                 ORDER BY date_note DESC, id DESC LIMIT 20"
            );
            $sn->execute([$userId]);
            $ctx['notes'] = $sn->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $ctx['notes'] = [];
        }

        // Bulletins / moyennes par trimestre
        $bulletins = [];
        foreach ([1, 2, 3] as $trim) {
            try {
                $b = build_student_bulletin($pdo, $userId, $trim, $studentTaom);
                if ($b && (!empty($b['subjects']) || $b['absences'] > 0 || $b['retards'] > 0)) {
                    $bulletins[] = [
                        'trimester'            => $trim,
                        'general_avg'          => $b['general_avg'],
                        'general_appreciation' => $b['general_appreciation'],
                        'absences'             => $b['absences'],
                        'retards'              => $b['retards'],
                        'subjects'             => array_map(static function ($s) {
                            return [
                                'matiere'      => $s['matiere'],
                                'moyenne'      => $s['moyenne'],
                                'coef'         => $s['coef'],
                                'nb_notes'     => $s['nb_notes'],
                                'appreciation' => $s['appreciation'],
                            ];
                        }, $b['subjects']),
                    ];
                }
            } catch (Throwable $e) {}
        }
        $ctx['bulletins'] = $bulletins;

        // Devoirs en attente (non rendus)
        try {
            $sd = $pdo->prepare(
                "SELECT d.id, d.matiere, d.titre, d.date_limite, d.date_pub
                 FROM devoirs d
                 WHERE d.classe = ?
                   AND NOT EXISTS (
                       SELECT 1 FROM devoirs_rendus dr
                       WHERE dr.id_devoir = d.id AND dr.id_mpianatra = ?
                   )
                 ORDER BY d.date_limite ASC, d.id DESC LIMIT 12"
            );
            $sd->execute([$kilasy, $userId]);
            $ctx['pending_devoirs'] = $sd->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $ctx['pending_devoirs'] = [];
        }

        // Historique des devoirs rendus
        try {
            $sdr = $pdo->prepare(
                "SELECT d.titre, d.matiere, dr.date_envoi, dr.appreciation
                 FROM devoirs_rendus dr
                 JOIN devoirs d ON dr.id_devoir = d.id
                 WHERE dr.id_mpianatra = ?
                 ORDER BY dr.date_envoi DESC, dr.id DESC LIMIT 10"
            );
            $sdr->execute([$userId]);
            $ctx['submitted_devoirs'] = $sdr->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $ctx['submitted_devoirs'] = [];
        }

        // Leçons (rakitra) de sa classe
        try {
            $sr = $pdo->prepare(
                "SELECT matiere, titre, date_pub
                 FROM rakitra WHERE classe = ?
                 ORDER BY date_pub DESC, id DESC LIMIT 10"
            );
            $sr->execute([$kilasy]);
            $ctx['rakitra'] = $sr->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $ctx['rakitra'] = [];
        }

        // Emploi du temps à venir & passé récent
        try {
            $sf = $pdo->prepare(
                "SELECT lohateny, karazana, daty, ora_manomboka, ora_mifarana, efitrano, mpampianatra
                 FROM fandaharana
                 WHERE kilasy = ? AND daty >= CURDATE()
                 ORDER BY daty ASC, ora_manomboka ASC LIMIT 10"
            );
            $sf->execute([$kilasy]);
            $ctx['schedule_upcoming'] = $sf->fetchAll(PDO::FETCH_ASSOC);

            $sfp = $pdo->prepare(
                "SELECT lohateny, karazana, daty, ora_manomboka, ora_mifarana, efitrano, mpampianatra
                 FROM fandaharana
                 WHERE kilasy = ? AND daty < CURDATE()
                 ORDER BY daty DESC, ora_manomboka DESC LIMIT 5"
            );
            $sfp->execute([$kilasy]);
            $ctx['schedule_past'] = $sfp->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $ctx['schedule_upcoming'] = [];
            $ctx['schedule_past'] = [];
        }

        // Historique écolage
        try {
            $se = $pdo->prepare(
                "SELECT volana, taona, vola, efa_voaloa, daty_voaloa
                 FROM ecolage WHERE id_mpianatra = ?
                 ORDER BY taona DESC, id DESC LIMIT 12"
            );
            $se->execute([$userId]);
            $ctx['ecolage'] = $se->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $ctx['ecolage'] = [];
        }

        // Historique absences & retards
        try {
            $sa = $pdo->prepare(
                "SELECT daty, karazana, fanamarihana
                 FROM fahatarana_tsy_fahatongavana
                 WHERE sokajy = 'mpianatra' AND id_persona = ?
                 ORDER BY daty DESC, id DESC LIMIT 15"
            );
            $sa->execute([$userId]);
            $ctx['attendance'] = $sa->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $ctx['attendance'] = [];
        }

        // Actualités ciblant cet élève
        try {
            $sv = $pdo->prepare(
                "SELECT lohateny, daty, mpandefa
                 FROM vaovao
                 WHERE mpandray IN ('rehetra','mpianatra',?)
                 ORDER BY daty DESC, id DESC LIMIT 5"
            );
            $sv->execute([$kilasy]);
            $ctx['vaovao'] = $sv->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $ctx['vaovao'] = [];
        }
    } elseif ($profil === 'mpampianatra') {
        $profile = [];
        try {
            $sp = $pdo->prepare(
                "SELECT id, anarana, fanampiny, solonanarana, mailaka, finday, adiresy, diploma, taranja
                 FROM mpampianatra WHERE id = ?"
            );
            $sp->execute([$userId]);
            $profile = $sp->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {}

        $profNom = $profile['anarana'] ?? ($_SESSION['anarana'] ?? '');
        $ctx['profile'] = $profile;
        $ctx['subjects'] = get_taranja_mpampianatra($pdo, $userId);

        // Classes enseignées
        $classes = [];
        try {
            $sc = $pdo->prepare(
                "SELECT DISTINCT classe AS c FROM notes WHERE id_prof = ? AND classe IS NOT NULL AND classe != ''
                 UNION
                 SELECT DISTINCT classe AS c FROM devoirs WHERE id_prof = ? AND classe IS NOT NULL AND classe != ''
                 UNION
                 SELECT DISTINCT classe AS c FROM rakitra WHERE id_prof = ? AND classe IS NOT NULL AND classe != ''
                 UNION
                 SELECT DISTINCT kilasy AS c FROM fandaharana
                 WHERE kilasy IS NOT NULL AND kilasy != ''
                   AND (mpampianatra LIKE ? OR FIND_IN_SET(?, IFNULL(mpampianatra_ids,'')))"
            );
            $sc->execute([$userId, $userId, $userId, '%' . $profNom . '%', (string)$userId]);
            $classes = array_values(array_filter($sc->fetchAll(PDO::FETCH_COLUMN) ?: []));
            sort($classes);
        } catch (Throwable $e) {}
        $ctx['classes'] = $classes;

        // Dernières notes attribuées par le prof
        try {
            $sn = $pdo->prepare(
                "SELECT n.matiere, n.classe, n.note, n.coefficient, n.telovolana, n.date_note, n.type_note,
                        m.anarana, m.fanampiny
                 FROM notes n
                 JOIN mpianatra m ON n.id_mpianatra = m.id
                 WHERE n.id_prof = ?
                 ORDER BY n.date_note DESC, n.id DESC LIMIT 20"
            );
            $sn->execute([$userId]);
            $ctx['recent_notes'] = $sn->fetchAll(PDO::FETCH_ASSOC);

            $snc = $pdo->prepare("SELECT COUNT(*) FROM notes WHERE id_prof = ?");
            $snc->execute([$userId]);
            $ctx['notes_count'] = (int)$snc->fetchColumn();
        } catch (Throwable $e) {
            $ctx['recent_notes'] = [];
            $ctx['notes_count'] = 0;
        }

        // Devoirs publiés + devoirs rendus par les élèves
        try {
            $sd = $pdo->prepare(
                "SELECT d.id, d.matiere, d.classe, d.titre, d.date_limite, d.date_pub,
                        (SELECT COUNT(*) FROM devoirs_rendus dr WHERE dr.id_devoir = d.id) AS nb_rendus
                 FROM devoirs d
                 WHERE d.id_prof = ?
                 ORDER BY d.date_pub DESC, d.id DESC LIMIT 12"
            );
            $sd->execute([$userId]);
            $ctx['devoirs'] = $sd->fetchAll(PDO::FETCH_ASSOC);

            $sdr = $pdo->prepare(
                "SELECT m.anarana, m.fanampiny, m.kilasy, d.titre, d.matiere, dr.date_envoi, dr.appreciation
                 FROM devoirs_rendus dr
                 JOIN devoirs d ON dr.id_devoir = d.id
                 JOIN mpianatra m ON dr.id_mpianatra = m.id
                 WHERE d.id_prof = ?
                 ORDER BY dr.date_envoi DESC, dr.id DESC LIMIT 15"
            );
            $sdr->execute([$userId]);
            $ctx['devoirs_rendus_recent'] = $sdr->fetchAll(PDO::FETCH_ASSOC);

            $sdu = $pdo->prepare(
                "SELECT COUNT(*) FROM devoirs_rendus dr
                 JOIN devoirs d ON dr.id_devoir = d.id
                 WHERE d.id_prof = ? AND (dr.appreciation IS NULL OR dr.appreciation = '')"
            );
            $sdu->execute([$userId]);
            $ctx['devoirs_rendus_ungraded_count'] = (int)$sdu->fetchColumn();
        } catch (Throwable $e) {
            $ctx['devoirs'] = [];
            $ctx['devoirs_rendus_recent'] = [];
            $ctx['devoirs_rendus_ungraded_count'] = 0;
        }

        // Leçons (rakitra) publiées par le prof
        try {
            $sr = $pdo->prepare(
                "SELECT matiere, classe, titre, date_pub
                 FROM rakitra WHERE id_prof = ?
                 ORDER BY date_pub DESC, id DESC LIMIT 10"
            );
            $sr->execute([$userId]);
            $ctx['rakitra'] = $sr->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $ctx['rakitra'] = [];
        }

        // Emploi du temps du prof
        try {
            $sf = $pdo->prepare(
                "SELECT lohateny, karazana, daty, ora_manomboka, ora_mifarana, efitrano, kilasy
                 FROM fandaharana
                 WHERE daty >= CURDATE() AND (mpampianatra LIKE ? OR FIND_IN_SET(?, IFNULL(mpampianatra_ids,'')))
                 ORDER BY daty ASC, ora_manomboka ASC LIMIT 10"
            );
            $sf->execute(['%' . $profNom . '%', (string)$userId]);
            $ctx['schedule_upcoming'] = $sf->fetchAll(PDO::FETCH_ASSOC);

            $sfp = $pdo->prepare(
                "SELECT lohateny, karazana, daty, ora_manomboka, ora_mifarana, efitrano, kilasy
                 FROM fandaharana
                 WHERE daty < CURDATE() AND (mpampianatra LIKE ? OR FIND_IN_SET(?, IFNULL(mpampianatra_ids,'')))
                 ORDER BY daty DESC, ora_manomboka DESC LIMIT 5"
            );
            $sfp->execute(['%' . $profNom . '%', (string)$userId]);
            $ctx['schedule_past'] = $sfp->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $ctx['schedule_upcoming'] = [];
            $ctx['schedule_past'] = [];
        }

        // Absences / retards enregistrés pour ce prof
        try {
            $sa = $pdo->prepare(
                "SELECT daty, karazana, fanamarihana
                 FROM fahatarana_tsy_fahatongavana
                 WHERE sokajy = 'mpampianatra' AND id_persona = ?
                 ORDER BY daty DESC, id DESC LIMIT 10"
            );
            $sa->execute([$userId]);
            $ctx['attendance'] = $sa->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $ctx['attendance'] = [];
        }

        // Actualités pour professeurs
        try {
            $sv = $pdo->prepare(
                "SELECT lohateny, daty, mpandefa
                 FROM vaovao
                 WHERE mpandray IN ('rehetra','mpampianatra')
                 ORDER BY daty DESC, id DESC LIMIT 5"
            );
            $sv->execute();
            $ctx['vaovao'] = $sv->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $ctx['vaovao'] = [];
        }
    } elseif ($profil === 'admin') {
        $profile = [];
        try {
            $sp = $pdo->prepare("SELECT id, anarana, mailaka FROM admins WHERE id = ?");
            $sp->execute([$userId]);
            $profile = $sp->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {}
        $ctx['profile'] = $profile;

        $stats = [];
        try {
            $stats['students'] = (int)$pdo->query("SELECT COUNT(*) FROM mpianatra")->fetchColumn();
            $stats['teachers'] = (int)$pdo->query("SELECT COUNT(*) FROM mpampianatra")->fetchColumn();
            $stats['devoirs'] = (int)$pdo->query("SELECT COUNT(*) FROM devoirs")->fetchColumn();
            $stats['notes'] = (int)$pdo->query("SELECT COUNT(*) FROM notes")->fetchColumn();
            $stats['unpaid_ecolage'] = (int)$pdo->query("SELECT COUNT(*) FROM ecolage WHERE efa_voaloa = 0")->fetchColumn();
            $stats['attendance_count'] = (int)$pdo->query("SELECT COUNT(*) FROM fahatarana_tsy_fahatongavana")->fetchColumn();
        } catch (Throwable $e) {}
        $ctx['stats'] = $stats;

        try {
            $ctx['audit_log'] = $pdo->query(
                "SELECT user_role, user_name, action, details, created_at FROM audit_log ORDER BY created_at DESC LIMIT 12"
            )->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $ctx['audit_log'] = [];
        }

        try {
            $ctx['email_logs'] = $pdo->query(
                "SELECT destinataires, sujet, statut, created_at FROM email_logs ORDER BY created_at DESC LIMIT 6"
            )->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $ctx['email_logs'] = [];
        }

        try {
            $ctx['schedule_upcoming'] = $pdo->query(
                "SELECT lohateny, karazana, daty, ora_manomboka, ora_mifarana, efitrano, kilasy, mpampianatra
                 FROM fandaharana WHERE daty >= CURDATE()
                 ORDER BY daty ASC, ora_manomboka ASC LIMIT 10"
            )->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $ctx['schedule_upcoming'] = [];
        }

        try {
            $ctx['vaovao'] = $pdo->query(
                "SELECT lohateny, daty, mpandefa, mpandray FROM vaovao ORDER BY daty DESC, id DESC LIMIT 5"
            )->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $ctx['vaovao'] = [];
        }
    }

    return $ctx;
}

/**
 * Envoie une question et le contexte utilisateur à l'API FastAPI Boty.
 */
function call_boty_api(string $question, array $context, string $endpoint = 'http://127.0.0.1:8000/manontany'): array
{
    $payload = json_encode([
        'fanontaniana' => $question,
        'lang'         => current_lang(),
        'context'      => $context,
    ], JSON_UNESCAPED_UNICODE);
    $raw = false;

    if (function_exists('curl_init')) {
        $ch = curl_init($endpoint);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 8);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($payload),
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
    } elseif (ini_get('allow_url_fopen')) {
        $ctx = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => "Content-Type: application/json\r\nContent-Length: " . strlen($payload) . "\r\n",
                'content'       => $payload,
                'timeout'       => 8,
                'ignore_errors' => true,
            ],
        ]);
        $raw = @file_get_contents($endpoint, false, $ctx);
    }

    if ($raw === false || $raw === '') {
        return [
            'ok'    => false,
            'error' => tr(
                "Tsy mbola mandeha ny mpizara Boty (http://127.0.0.1:8000).",
                "Le serveur Boty (http://127.0.0.1:8000) n'est pas joignable actuellement."
            ),
        ];
    }

    $decoded = json_decode($raw, true);
    if (is_array($decoded) && isset($decoded['valiny'])) {
        return ['ok' => true, 'valiny' => (string)$decoded['valiny']];
    }

    return [
        'ok'    => false,
        'error' => tr("Valiny tsy ara-dalàna avy amin'ny Boty.", "Réponse invalide reçue depuis Boty."),
    ];
}

if (!isset($_SESSION['boty_history']) || !is_array($_SESSION['boty_history'])) {
    $_SESSION['boty_history'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (isset($_POST['clear_chat'])) {
        $_SESSION['boty_history'] = [];
        header('Location: chatbot.php');
        exit;
    }

    $question = trim((string)($_POST['fanontaniana'] ?? ''));
    $isAjax = !empty($_POST['ajax']);

    if ($question !== '') {
        $userContext = build_boty_user_context($pdo, $profil, $userId);
        $res = call_boty_api($question, $userContext);
        $reply = $res['ok'] ? $res['valiny'] : ('⚠️ ' . $res['error']);
        $_SESSION['boty_history'][] = [
            'q'    => $question,
            'a'    => $reply,
            'ok'   => $res['ok'],
            'time' => date('H:i'),
        ];

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok'     => $res['ok'],
                'valiny' => $reply,
                'time'   => date('H:i'),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    } elseif ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'valiny' => tr('Mampidira fanontaniana.', 'Veuillez saisir une question.')], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

$suggestions = [];
if ($profil === 'mpianatra') {
    $suggestions = [
        tr('Iza aho sy ny mombamomba ahy?', 'Qui suis-je et quel est mon profil ?'),
        tr('Inona avy ny naotiko sy ny salany?', 'Quelles sont mes notes et ma moyenne ?'),
        tr('Inona ny devoir miandry ahy?', 'Quels sont mes devoirs en attente ?'),
        tr('Inona ny fandaharam-potoanako?', 'Quel est mon emploi du temps ?'),
        tr('Ahoana ny satan\'ny écolage-ko?', 'Quel est le statut de mon écolage ?'),
        tr('Inona avy ny tantarako tato?', 'Quel est mon historique récent ?'),
        tr('Inona avy ny fiasa misy ato amin\'ny E-Fanabe?', 'Quelles sont les fonctionnalités du site ?'),
    ];
} elseif ($profil === 'mpampianatra') {
    $suggestions = [
        tr('Iza aho sy ireo taranjako?', 'Qui suis-je et quelles sont mes matières ?'),
        tr('Misy devoir nalefan\'ny mpianatra ve?', 'Y a-t-il des devoirs rendus à corriger ?'),
        tr('Inona ny fandaharam-potoanako?', 'Quel est mon emploi du temps ?'),
        tr('Inona avy ny naoty nomeko farany?', 'Quelles sont les dernières notes que j\'ai saisies ?'),
        tr('Inona avy ny tantarako tato?', 'Quel est mon historique récent ?'),
        tr('Inona avy ny fiasa misy ato amin\'ny E-Fanabe?', 'Quelles sont les fonctionnalités du site ?'),
    ];
} else {
    $suggestions = [
        tr('Fintino ny antontan\'isa sy ny tantara farany', 'Résumé des statistiques et de l\'historique récent'),
        tr('Inona ny fandaharam-potoana manaraka?', 'Quel est le prochain emploi du temps ?'),
        tr('Misy hafatra tsy voavaky ve?', 'Ai-je des messages non lus ?'),
        tr('Inona avy ny fiasa misy ato amin\'ny E-Fanabe?', 'Quelles sont les fonctionnalités du site ?'),
    ];
}
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(t('chatbot')) ?> - E-Fanabe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <?php include __DIR__ . '/pwa_head.php'; ?>
    <style>
        .votoaty, .tongotra { margin-left: 0 !important; }
        .boty-messages {
            height: 52vh;
            min-height: 300px;
            overflow-y: auto;
            background: #f4f6f9;
            padding: 16px;
            border-radius: 10px;
        }
        .boty-bubble {
            max-width: 82%;
            padding: 10px 14px;
            border-radius: 14px;
            margin-bottom: 10px;
            white-space: pre-line;
            word-break: break-word;
        }
        .boty-bubble-user {
            background: #0E3C65;
            color: #fff;
            margin-left: auto;
            border-bottom-right-radius: 4px;
        }
        .boty-bubble-bot {
            background: #fff;
            color: #212529;
            border: 1px solid #dee2e6;
            margin-right: auto;
            border-bottom-left-radius: 4px;
        }
        .boty-chip {
            border-radius: 999px;
            font-size: 0.82rem;
        }
    </style>
</head>
<body class="tany-fototra">
<?php include __DIR__ . '/loha.php'; ?>

<main class="votoaty" id="votoaty">
<div class="container py-4" style="max-width: 880px;">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i><?= htmlspecialchars(t('back')) ?>
            </a>
            <h2 class="mb-0 fs-4"><i class="fas fa-robot text-primary me-2"></i><?= htmlspecialchars(t('chatbot')) ?></h2>
        </div>
        <form method="post" class="m-0">
            <?= csrf_field() ?>
            <input type="hidden" name="clear_chat" value="1">
            <button type="submit" class="btn btn-outline-danger btn-sm">
                <i class="fas fa-trash-alt me-1"></i><?= htmlspecialchars(tr('Fafana ny resaka', 'Effacer la discussion')) ?>
            </button>
        </form>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-3">
        <?php foreach ($suggestions as $sug): ?>
            <button type="button" class="btn btn-sm btn-outline-primary boty-chip" data-question="<?= htmlspecialchars($sug, ENT_QUOTES) ?>">
                <i class="fas fa-sparkles me-1"></i><?= htmlspecialchars($sug) ?>
            </button>
        <?php endforeach; ?>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="boty-messages mb-3" id="botyMessages">
                <?php if (empty($_SESSION['boty_history'])): ?>
                    <div class="text-center text-muted py-5" id="botyEmpty">
                        <i class="fas fa-robot fa-3x mb-2 text-primary opacity-50 d-block"></i>
                        <?= htmlspecialchars(tr(
                            'Manontania an\'i Boty momba ny kaontinao (naoty, devoir, fandaharam-potoana, écolage, tantaranao) sy ny fampiasana ny sehatra E-Fanabe!',
                            'Posez une question à Boty sur votre compte (notes, devoirs, emploi du temps, écolage, votre historique) ou sur les fonctionnalités d\'E-Fanabe !'
                        )) ?>
                    </div>
                <?php else: ?>
                    <?php foreach ($_SESSION['boty_history'] as $item): ?>
                        <div class="boty-bubble boty-bubble-user">
                            <div><?= htmlspecialchars($item['q']) ?></div>
                            <small class="opacity-75 d-block text-end mt-1"><?= htmlspecialchars($item['time']) ?></small>
                        </div>
                        <div class="boty-bubble boty-bubble-bot">
                            <div><?= htmlspecialchars($item['a']) ?></div>
                            <small class="text-muted d-block mt-1"><i class="fas fa-robot me-1"></i>Boty &bull; <?= htmlspecialchars($item['time']) ?></small>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <form method="post" id="botyForm" class="d-flex gap-2">
                <?= csrf_field() ?>
                <input type="text"
                       name="fanontaniana"
                       id="botyInput"
                       class="form-control"
                       placeholder="<?= htmlspecialchars(tr('Soraty eto ny fanontanianao momba ny kaontinao na ny E-Fanabe...', 'Posez votre question sur votre compte, votre historique ou E-Fanabe...')) ?>"
                       required
                       autocomplete="off">
                <button type="submit" class="btn btn-primary px-4" id="botySendBtn">
                    <i class="fas fa-paper-plane me-1"></i><?= htmlspecialchars(tr('Alefa', 'Envoyer')) ?>
                </button>
            </form>
        </div>
    </div>
</div>
</main>

<?php include __DIR__ . '/tongony.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    const form = document.getElementById('botyForm');
    const input = document.getElementById('botyInput');
    const box = document.getElementById('botyMessages');
    const btn = document.getElementById('botySendBtn');

    function scrollBottom() {
        box.scrollTop = box.scrollHeight;
    }
    scrollBottom();

    function esc(s) {
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    async function sendQuestion(q) {
        q = q.trim();
        if (!q) return;

        const emptyEl = document.getElementById('botyEmpty');
        if (emptyEl) emptyEl.remove();

        const now = new Date().toTimeString().slice(0, 5);
        box.insertAdjacentHTML('beforeend',
            `<div class="boty-bubble boty-bubble-user"><div>${esc(q)}</div><small class="opacity-75 d-block text-end mt-1">${now}</small></div>`
        );
        scrollBottom();

        input.value = '';
        btn.disabled = true;

        try {
            const fd = new FormData(form);
            fd.set('fanontaniana', q);
            fd.set('ajax', '1');
            const resp = await fetch('chatbot.php', { method: 'POST', body: fd });
            const data = await resp.json();
            box.insertAdjacentHTML('beforeend',
                `<div class="boty-bubble boty-bubble-bot"><div>${esc(data.valiny || '')}</div><small class="text-muted d-block mt-1"><i class="fas fa-robot me-1"></i>Boty &bull; ${esc(data.time || now)}</small></div>`
            );
            scrollBottom();
        } catch (err) {
            box.insertAdjacentHTML('beforeend',
                `<div class="boty-bubble boty-bubble-bot text-danger"><?= htmlspecialchars(tr('Nisy olana tamin\'ny fifandraisana.', 'Erreur de communication avec le serveur.'), ENT_QUOTES) ?></div>`
            );
            scrollBottom();
        } finally {
            btn.disabled = false;
            input.focus();
        }
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        sendQuestion(input.value);
    });

    document.querySelectorAll('.boty-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            const q = chip.getAttribute('data-question') || '';
            if (q && !btn.disabled) {
                sendQuestion(q);
            }
        });
    });
})();
</script>
</body>
</html>
