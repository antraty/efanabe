<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');
require_once __DIR__ . '/../../config/db.php';
$id = $_GET['id'] ?? 0;
$stmt = $mpampifandray->prepare("DELETE FROM mpianatra WHERE id = ?");
$stmt->execute([$id]);
header('Location: lisitra_mpianatra.php');
exit;
?>