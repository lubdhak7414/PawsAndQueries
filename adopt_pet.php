<?php

declare(strict_types=1);

require 'db.php';
require 'helpers.php';

session_start();
csrf_check();

if (!isset($_SESSION['user'])) {
    redirect('index.php');
}

$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pet_id          = post_id('pet_id');
    $user_id         = $_SESSION['user']['User_id'];
    $applicationDate = date('Y-m-d');

    try {
        $pdo->beginTransaction();

        // The form only lists available pets; check again for hand-made requests.
        $stmt = $pdo->prepare('SELECT AdoptionStatus FROM pet WHERE Pet_id = ? FOR UPDATE');
        $stmt->execute([$pet_id]);
        $status = $stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT 1 FROM adoptionapplication WHERE Pet_id = ? AND Status = 'Pending' FOR UPDATE");
        $stmt->execute([$pet_id]);

        if ($status === false || (int) $status !== 0 || $stmt->fetchColumn()) {
            $notice = 'That pet is not available for adoption.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO adoptionapplication (ApplicationDate, User_id, Pet_id, Status)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$applicationDate, $user_id, $pet_id, 'Pending']);
            $notice = 'Application submitted successfully.';
        }
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log($e->getMessage());
        $notice = 'Could not submit the application. Please try again.';
    }
}

// Optional search + type filter from the query string.
$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$type   = is_string($_GET['type'] ?? null) ? trim($_GET['type']) : '';

// Pets that are still available and have no pending application against them.
$conditions = [
    'p.AdoptionStatus = 0',
    "(latest.Status IS NULL OR latest.Status <> 'Pending')",
];
$params = [];

if ($search !== '') {
    $conditions[] = 'p.Name LIKE ?';
    $params[]     = '%' . $search . '%';
}
if ($type !== '') {
    $conditions[] = 'p.Type = ?';
    $params[]     = $type;
}

$sql = '
    SELECT DISTINCT p.Pet_id, p.Name, p.Type, p.Breed, p.Age, p.Image_url,
           latest.Status AS Last_Status
    FROM pet p
    LEFT JOIN (
        SELECT Pet_id, Status
        FROM adoptionapplication aa
        WHERE Application_id = (
            SELECT MAX(Application_id)
            FROM adoptionapplication
            WHERE Pet_id = aa.Pet_id
        )
    ) latest ON p.Pet_id = latest.Pet_id
    WHERE ' . implode(' AND ', $conditions) . '
    ORDER BY p.Name';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$pets = $stmt->fetchAll();

// Distinct pet types, for the filter dropdown.
$types = $pdo->query('SELECT DISTINCT Type FROM pet WHERE Type IS NOT NULL ORDER BY Type')
    ->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Pets — PawsAndQueries</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="styles.css">
</head>
<body class="bg-light">
<?php include 'user_header.php'; ?>

<div class="container py-5">
    <h2 class="mb-4">Available Pets for Adoption</h2>

    <?php if ($notice !== ''): ?>
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <?= e($notice) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <form class="row g-2 mb-4" method="GET">
        <div class="col-sm-6 col-md-5">
            <input type="text" name="q" value="<?= e($search) ?>" class="form-control"
                   placeholder="Search by name…">
        </div>
        <div class="col-sm-4 col-md-3">
            <select name="type" class="form-select">
                <option value="">All types</option>
                <?php foreach ($types as $t): ?>
                    <option value="<?= e($t) ?>"<?= $type === $t ? ' selected' : '' ?>><?= e($t) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-2 col-md-2 d-grid">
            <button type="submit" class="btn btn-dark">Filter</button>
        </div>
        <?php if ($search !== '' || $type !== ''): ?>
            <div class="col-sm-12 col-md-2 d-grid">
                <a href="adopt_pet.php" class="btn btn-outline-secondary">Clear</a>
            </div>
        <?php endif; ?>
    </form>

    <div class="row">
        <?php foreach ($pets as $pet): ?>
            <div class="col-md-4 mb-4">
                <div class="card pet-card shadow-sm h-100">
                    <img src=".<?= e($pet['Image_url']) ?>"
                         alt="Picture of <?= e($pet['Name']) ?>"
                         class="card-img-top"
                         onerror="this.onerror=null; this.src='images/placeholder.svg';">
                    <div class="card-body text-center">
                        <h4 class="card-title mb-3"><?= e($pet['Name']) ?></h4>
                        <p class="card-text mb-1"><strong>Type:</strong> <?= e($pet['Type']) ?></p>
                        <p class="card-text mb-1"><strong>Breed:</strong> <?= e($pet['Breed']) ?></p>
                        <p class="card-text mb-3"><strong>Age:</strong> <?= e((string) $pet['Age']) ?></p>
                        <form method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="pet_id" value="<?= e((string) $pet['Pet_id']) ?>">
                            <button type="submit" class="btn btn-adopt w-100">Apply to Adopt</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if (count($pets) === 0): ?>
            <p class="text-muted">There are no pets available for adoption right now. Check back soon!</p>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
