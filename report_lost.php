<?php

declare(strict_types=1);

require 'db.php';
require 'helpers.php';

session_start();
csrf_check();

if (!isset($_SESSION['user'])) {
    redirect('index.php');
}

$userId  = $_SESSION['user']['User_id'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';
    $petId       = post_id('pet_id');
    $reportDate  = date('Y-m-d');

    $stmt = $pdo->prepare("
        SELECT 1 FROM lostandfound lf
        JOIN reports r ON lf.Report_id = r.Report_id
        WHERE r.Pet_id = ? AND lf.Status = 'Lost'
    ");
    $stmt->execute([$petId]);
    $alreadyLost = $stmt->fetch();

    $stmt = $pdo->prepare('SELECT 1 FROM ownedpets WHERE Pet_id = ? AND User_id = ?');
    $stmt->execute([$petId, $userId]);
    $ownsPet = $stmt->fetch();

    if ($description === '') {
        $message = '<div class="alert alert-danger">Please describe the pet and where it was last seen.</div>';
    } elseif ($alreadyLost) {
        $message = '<div class="alert alert-warning">This pet is already registered as lost.</div>';
    } elseif (!$ownsPet) {
        $message = '<div class="alert alert-danger">That pet is not in your adopted pet list.</div>';
    } else {
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO lostandfound (Status, ReportDate, Description) VALUES (?, ?, ?)')
            ->execute(['Lost', $reportDate, $description]);
        $reportId = $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO reports (User_id, Report_id, Pet_id) VALUES (?, ?, ?)')
            ->execute([$userId, $reportId, $petId]);
        $pdo->commit();
        $message = '<div class="alert alert-success">Report submitted successfully.</div>';
    }
}

// Pets the user owns that are not already flagged as lost.
$stmt = $pdo->prepare("
    SELECT p.Pet_id, p.Name
    FROM ownedpets op
    JOIN pet p ON op.Pet_id = p.Pet_id
    WHERE op.User_id = ? AND NOT EXISTS (
        SELECT 1 FROM reports r
        JOIN lostandfound lf ON r.Report_id = lf.Report_id
        WHERE r.Pet_id = p.Pet_id AND lf.Status = 'Lost'
    )
");
$stmt->execute([$userId]);
$pets = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report a Lost Pet — PawsAndQueries</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<?php include 'user_header.php'; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h4 class="mb-0">Report a Lost Pet</h4>
                </div>
                <div class="card-body">
                    <?= $message ?>
                    <form method="POST">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <input type="text" class="form-control" id="description" name="description" required>
                        </div>
                        <div class="mb-3">
                            <label for="pet_id" class="form-label">Select Pet</label>
                            <select class="form-select" id="pet_id" name="pet_id" required>
                                <option value="" disabled selected>Select your pet</option>
                                <?php foreach ($pets as $pet): ?>
                                    <option value="<?= e((string) $pet['Pet_id']) ?>"><?= e($pet['Name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-dark">Submit Report</button>
                    </form>
                    <div class="mt-3">
                        Did you find your pet?
                        <a href="foundpet.php">Mark it as found here.</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
