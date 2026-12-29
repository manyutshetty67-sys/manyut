<?php
declare(strict_types=1);

if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit;
}

require __DIR__ . "/bootstrap.php";

try {
    $deleted = app_delete_expired_applications(app_db());
    echo "Expired applications removed: " . $deleted . PHP_EOL;
} catch (PDOException | RuntimeException $exception) {
    error_log("Scheduled admissions cleanup failed.");
    exit(1);
}
