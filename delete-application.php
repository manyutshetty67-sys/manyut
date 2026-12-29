<?php
declare(strict_types=1);

require __DIR__ . "/bootstrap.php";
app_send_security_headers();
app_require_admin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    header("Allow: POST");
    exit("Method not allowed.");
}

app_start_session();
if (!app_csrf_is_valid()) {
    http_response_code(403);
    exit("Your session expired. Reload the administration page and try again.");
}

$id = filter_var(post_value("id"), FILTER_VALIDATE_INT);
if (!is_int($id) || $id < 1) {
    http_response_code(422);
    exit("Invalid application.");
}

try {
    $database = app_db();
    $statement = $database->prepare("DELETE FROM admission_applications WHERE id = :id");
    $statement->execute(["id" => $id]);
} catch (PDOException | RuntimeException $exception) {
    error_log("Admissions deletion database operation failed: " . $exception->getMessage());
    http_response_code(503);
    exit("The application could not be deleted right now.");
}

header("Location: admin.php", true, 303);
