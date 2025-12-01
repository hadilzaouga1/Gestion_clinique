<?php
require_once __DIR__.'/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';

$id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare('DELETE FROM consultations WHERE id=?');
$stmt->execute([$id]);
header('Location: /gestion/consultations/list_consultations.php');
exit;