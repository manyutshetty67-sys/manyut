<?php
declare(strict_types=1);

require __DIR__ . "/bootstrap.php";
app_send_security_headers();
header("Content-Type: text/plain; charset=UTF-8");
header("Cache-Control: no-store");

if (app_is_demo()) {
    echo "ok";
    exit;
}

try {
    app_db();
    echo "ok";
} catch (PDOException | RuntimeException $exception) {
    error_log("Admissions health check could not reach the database.");
    http_response_code(503);
    echo "unavailable";
}
