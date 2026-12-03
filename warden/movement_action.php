<?php
require __DIR__ . '/../includes/layout.php';
$warden = require_role('warden');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('warden/special_hours.php');
csrf_verify();

$id = (int)($_POST['request_id'] ?? 0);
$decision = $_POST['decision'] ?? '';
$remark = trim($_POST['remark'] ?? '');
$back = in_array($_POST['back'] ?? '', ['pending', 'approved', 'rejected', 'all'], true) ? $_POST['back'] : 'pending';

if (!in_array($decision, ['approve', 'reject'], true)) redirect('warden/special_hours.php');
if ($decision === 'reject' && mb_strlen($remark) < 3) {
    flash('Add a short reason so the student knows why the request was rejected.', 'err');
    redirect('warden/special_hours.php?status=' . $back);
}

$st = db()->prepare('UPDATE movement_requests SET status = ?, warden_remark = ?, decided_by = ?, decided_at = NOW() WHERE id = ? AND status = "pending"');
$st->execute([$decision === 'approve' ? 'approved' : 'rejected', $remark !== '' ? mb_substr($remark, 0, 255) : null, $warden['id'], $id]);

if ($st->rowCount()) flash('Special-hours request #' . $id . ($decision === 'approve' ? ' approved.' : ' rejected.'));
else flash('That request was already decided or cancelled by the student.', 'warn');
redirect('warden/special_hours.php?status=' . $back);
