<?php
require __DIR__ . '/../config/auth.php';
header('Content-Type: application/json');
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail(405, 'Method not allowed');
}

end_session();

echo json_encode(['message' => 'Logged out']);
