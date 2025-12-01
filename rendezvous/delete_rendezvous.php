<?php
require_once __DIR__.'/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';

$id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare('DELETE FROM rendezvous WHERE id=?');
$stmt->execute([$id]);
header('Location: list_rendezvous.php');
exit;