<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('mpianatra');
require_once __DIR__ . '/../../config/db.php';

$id_mpianatra = (int)$_SESSION['id'];
$matiere = $_GET['matiere'] ?? ($_POST['matiere'] ?? '');
$redirect_base = 'taranja_manokana.php?matiere=' . urlencode($matiere);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $redirect_base);
    exit;
}

verify_csrf();

$id_devoir = (int)($_POST['id_devoir'] ?? 0);
if ($id_devoir <= 0) {
    header('Location: ' . $redirect_base . '&err=devoir');
    exit;
}

if (!isset($_FILES['fichier']) || $_FILES['fichier']['error'] !== UPLOAD_ERR_OK) {
    header('Location: ' . $redirect_base . '&err=upload');
    exit;
}

// Vérifier que le devoir existe
$chkD = $pdo->prepare("SELECT id FROM devoirs WHERE id = ?");
$chkD->execute([$id_devoir]);
if (!$chkD->fetch()) {
    header('Location: ' . $redirect_base . '&err=devoir');
    exit;
}

// Dossier centralisé dans templates/mpampianatra/uploads/devoirs_rendus/
$upload_dir_fs = __DIR__ . '/../mpampianatra/uploads/devoirs_rendus';
if (!is_dir($upload_dir_fs)) {
    @mkdir($upload_dir_fs, 0775, true);
}

$original_name = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($_FILES['fichier']['name']));
$filename = uniqid('rendu_') . '_' . $original_name;
$dest_fs = $upload_dir_fs . '/' . $filename;
$db_path = 'uploads/devoirs_rendus/' . $filename;

if (!move_uploaded_file($_FILES['fichier']['tmp_name'], $dest_fs)) {
    header('Location: ' . $redirect_base . '&err=move');
    exit;
}

// Vérifier si déjà rendu -> mise à jour ou insertion
$chkR = $pdo->prepare("SELECT id FROM devoirs_rendus WHERE id_devoir = ? AND id_mpianatra = ?");
$chkR->execute([$id_devoir, $id_mpianatra]);
$existing_id = $chkR->fetchColumn();

if ($existing_id) {
    $upd = $pdo->prepare("UPDATE devoirs_rendus SET fichier = ?, date_envoi = NOW() WHERE id = ?");
    $upd->execute([$db_path, $existing_id]);
} else {
    $ins = $pdo->prepare("INSERT INTO devoirs_rendus (id_devoir, id_mpianatra, fichier, date_envoi) VALUES (?, ?, ?, NOW())");
    $ins->execute([$id_devoir, $id_mpianatra, $db_path]);
}

header('Location: ' . $redirect_base . '&ok=1');
exit;
