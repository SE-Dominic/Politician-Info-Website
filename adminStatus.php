<?php
require_once __DIR__ . '/laceSession.php';
startLaceSession();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

echo json_encode([
    'isAdmin' => ($_SESSION['role'] ?? null) === 'admin',
]);
