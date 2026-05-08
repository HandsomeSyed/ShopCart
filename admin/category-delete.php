<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAdmin()) {
    redirect(SITE_URL . '/admin/login.php');
}

$id = intval($_GET['id'] ?? 0);
$db = getDB();

$stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

redirect('categories.php?toast=' . urlencode('Category deleted.') . '&type=success');
