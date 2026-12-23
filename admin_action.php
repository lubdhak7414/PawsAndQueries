<?php

declare(strict_types=1);

require 'db.php';
require 'helpers.php';

session_start();
csrf_check();

if (!isset($_SESSION['admin'])) {
    redirect('index.php');
}

$action         = $_POST['action'] ?? '';
$application_id = $_POST['application_id'] ?? '';

$new_status = match ($action) {
    'approve' => 'Approved',
    'reject'  => 'Rejected',
    default   => null,
};

if ($new_status === null) {
    exit('Invalid action.');
}

$pdo->beginTransaction();

// Only a pending application can be decided, and only once.
$stmt = $pdo->prepare('SELECT User_id, Pet_id, Status FROM adoptionapplication WHERE Application_id = ? FOR UPDATE');
$stmt->execute([$application_id]);
$app = $stmt->fetch();

if (!$app || $app['Status'] !== 'Pending') {
    $pdo->rollBack();
    redirect('admin_approval.php');
}

// On approval, record ownership and mark the pet as adopted.
if ($action === 'approve') {
    $stmt = $pdo->prepare('SELECT AdoptionStatus FROM pet WHERE Pet_id = ? FOR UPDATE');
    $stmt->execute([$app['Pet_id']]);

    if ((int) $stmt->fetchColumn() !== 0) {
        $new_status = 'Rejected'; // already adopted by someone else
    } else {
        $pdo->prepare('INSERT INTO ownedpets (User_id, Pet_id, ApprovalDate) VALUES (?, ?, CURDATE())')
            ->execute([$app['User_id'], $app['Pet_id']]);
        $pdo->prepare('UPDATE pet SET AdoptionStatus = 1 WHERE Pet_id = ?')->execute([$app['Pet_id']]);
        $pdo->prepare("UPDATE adoptionapplication SET Status = 'Rejected' WHERE Pet_id = ? AND Status = 'Pending' AND Application_id <> ?")
            ->execute([$app['Pet_id'], $application_id]);
    }
}

$pdo->prepare('UPDATE adoptionapplication SET Status = ? WHERE Application_id = ?')
    ->execute([$new_status, $application_id]);
$pdo->commit();

redirect('admin_approval.php');
