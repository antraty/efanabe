<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('mpianatra');
require_once __DIR__ . '/../../config/db.php';

$id_mpianatra = (int)($_SESSION['id'] ?? 0);
$matiere = trim((string)($_GET['matiere'] ?? $_POST['matiere'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: taranja_manokana.php?matiere=' . urlencode($matiere));
    exit;
}

verify_csrf();

$id_devoir = (int)($_POST['id_devoir'] ?? 0);
if ($id_devoir <= 0) {
    header('Location: taranja_manokana.php?matiere=' . urlencode($matiere) . '&err=invalid');
    exit;
}

// Vérifier que le devoir existe
$stmtD = $pdo->prepare("SELECT id, matiere FROM devoirs WHERE id = ?");
$stmtD->execute([$id_devoir]);
$devoir = $stmtD->fetch(PDO::FETCH_ASSOC);
if (!$devoir) {
    header('Location: taranja_manokana.php?matiere=' . urlencode($matiere) . '&err=notfound');
    exit;
}
if ($matiere === '' && !empty($devoir['matiere'])) {
    $matiere = $devoir['matiere'];
}

// Empêcher le double envoi
$stmtChk = $pdo->prepare("SELECT COUNT(*) FROM devoirs_rendus WHERE id_devoir = ? AND id_mpianatra = ?");
$stmtChk->execute([$id_devoir, $id_mpianatra]);
if ((int)$stmtChk->fetchColumn() > 0) {
    header('Location: taranja_manokana.php?matiere=' . urlencode($matiere) . '&rendu=1');
    exit;
}

if (!isset($_FILES['fichier']) || $_FILES['fichier']['error'] !== UPLOAD_ERR_OK) {
    header('Location: taranja_manokana.php?matiere=' . urlencode($matiere) . '&err=upload');
    exit;
}

$uploadDir = __DIR__ . '/../mpampianatra/uploads/devoirs_rendus';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0777, true);
}

$originalName = basename($_FILES['fichier']['name']);
$safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $originalName);
$filename = uniqid() . '_' . $safeName;
$targetPath = $uploadDir . '/' . $filename;

if (!move_uploaded_file($_FILES['fichier']['tmp_name'], $targetPath)) {
    header('Location: taranja_manokana.php?matiere=' . urlencode($matiere) . '&err=move');
    exit;
}

$dbPath = 'uploads/devoirs_rendus/' . $filename;
$stmt = $pdo->prepare("INSERT INTO devoirs_rendus (id_devoir, id_mpianatra, fichier, date_envoi) VALUES (?, ?, ?, NOW())");
$stmt->execute([$id_devoir, $id_mpianatra, $dbPath]);

header('Location: taranja_manokana.php?matiere=' . urlencode($matiere) . '&rendu=1');
exit;
