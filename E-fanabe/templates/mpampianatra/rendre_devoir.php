<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('mpampianatra');
header('Location: rakitra.php');
exit;
