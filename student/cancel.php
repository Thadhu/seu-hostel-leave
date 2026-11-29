<?php
require __DIR__ . '/../includes/layout.php';
$user = require_role('student');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('student/my_leaves.php');
csrf_verify();

$st = db()->prepare('UPDATE leaves SET status = "cancelled" WHERE id = ? AND user_id = ? AND status = "pending"');
$st->execute([(int)($_POST['id'] ?? 0), $user['id']]);
flash($st->rowCount() ? 'Leave request cancelled.' : 'Only pending requests can be cancelled.', $st->rowCount() ? 'ok' : 'warn');
redirect('student/my_leaves.php');
