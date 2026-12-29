<?php
declare(strict_types=1);

require __DIR__ . "/bootstrap.php";
app_send_security_headers();
app_require_admin();
app_start_session();

try {
    $database = app_db();
    app_delete_expired_applications($database);

    $page = filter_input(INPUT_GET, "page", FILTER_VALIDATE_INT);
    $page = is_int($page) && $page > 0 ? $page : 1;
    $pageSize = 50;

    $total = (int)$database->query("SELECT COUNT(*) FROM admission_applications")->fetchColumn();
    $statement = $database->prepare(
        "SELECT id, reference, student_name, usn, date_of_birth, gender, email,
            mobile, address, guardian_name, guardian_mobile, emergency_contact,
            qualification, course, semester, admission_year, hobbies, created_at
        FROM admission_applications
        ORDER BY created_at DESC
        LIMIT :page_size OFFSET :page_offset"
    );
    $statement->bindValue(":page_size", $pageSize, PDO::PARAM_INT);
    $statement->bindValue(":page_offset", ($page - 1) * $pageSize, PDO::PARAM_INT);
    $statement->execute();
    $applications = $statement->fetchAll();
} catch (PDOException | RuntimeException $exception) {
    error_log("Admissions admin database operation failed: " . $exception->getMessage());
    http_response_code(503);
    exit("Admissions records are temporarily unavailable.");
}

$csrfToken = app_csrf_token();
$totalPages = max(1, (int)ceil($total / $pageSize));
$applicationFields = [
    "Student Name" => "student_name",
    "USN" => "usn",
    "Date of Birth" => "date_of_birth",
    "Gender" => "gender",
    "Email Address" => "email",
    "Mobile Number" => "mobile",
    "Residential Address" => "address",
    "Parent / Guardian Name" => "guardian_name",
    "Guardian Mobile Number" => "guardian_mobile",
    "Emergency Contact Number" => "emergency_contact",
    "Previous Qualification" => "qualification",
    "Course" => "course",
    "Semester" => "semester",
    "Admission Year" => "admission_year",
    "Hobbies and Interests" => "hobbies"
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admissions Administration</title>
    <link rel="stylesheet" href="style.css?v=5">
</head>
<body class="admin-page">
    <main class="admin-shell">
        <header class="admin-header">
            <div>
                <span class="eyebrow">PRIVATE ADMINISTRATION</span>
                <h1>Admission Applications</h1>
                <p><?= $total ?> active application<?= $total === 1 ? "" : "s" ?></p>
            </div>
            <a class="back-button" href="index.php">Open application form</a>
        </header>

        <?php if ($applications === []): ?>
            <p class="admin-empty">No active applications.</p>
        <?php endif; ?>

        <?php foreach ($applications as $application): ?>
            <article class="admin-application">
                <header class="admin-application-header">
                    <div>
                        <h2><?= e(trim($application["student_name"])) ?></h2>
                        <p>Reference <?= e(trim($application["reference"])) ?> · Submitted <?= e($application["created_at"]) ?> UTC</p>
                    </div>
                    <div class="admin-actions">
                        <a class="admin-photo-link" href="admin-photo.php?id=<?= (int)$application["id"] ?>">View private photo</a>
                        <form method="POST" action="delete-application.php">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int)$application["id"] ?>">
                            <button class="delete-btn" type="submit">Delete application</button>
                        </form>
                    </div>
                </header>
                <dl class="admin-details">
                    <?php foreach ($applicationFields as $label => $field): ?>
                        <?php if ($application[$field] !== null && $application[$field] !== ""): ?>
                            <div>
                                <dt><?= e($label) ?></dt>
                                <dd><?= nl2br(e((string)$application[$field])) ?></dd>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </dl>
            </article>
        <?php endforeach; ?>

        <?php if ($totalPages > 1): ?>
            <nav class="admin-pagination" aria-label="Application pages">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?>">Newer applications</a>
                <?php endif; ?>
                <span>Page <?= $page ?> of <?= $totalPages ?></span>
                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?= $page + 1 ?>">Older applications</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </main>
</body>
</html>
