<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');
$currentRole = 'admin';
$sidebarPath = __DIR__ . '/../sisiny_mpitantana.php';
require __DIR__ . '/../hafatra_shared.php';
