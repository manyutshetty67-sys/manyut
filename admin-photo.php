<?php
declare(strict_types=1);

require __DIR__ . "/bootstrap.php";
app_send_security_headers();
app_require_admin();

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if (!is_int($id) || $id < 1) {
    http_response_code(404);
    exit("Photo not found.");
}

try {
    $database = app_db();
    app_delete_expired_applications($database);
    $statement = $database->prepare(
        "SELECT photo_mime, encode(photo_data, 'base64') AS photo_data
        FROM admission_applications
        WHERE id = :id"
    );
    $statement->execute(["id" => $id]);
    $photo = $statement->fetch();
} catch (PDOException | RuntimeException $exception) {
    error_log("Admissions photo database operation failed: " . $exception->getMessage());
    http_response_code(503);
    exit("The photo is temporarily unavailable.");
}

if ($photo === false) {
    http_response_code(404);
    exit("Photo not found.");
}

$photoBytes = base64_decode($photo["photo_data"], true);
if (!is_string($photoBytes)) {
    error_log("Stored admission photo could not be decoded.");
    http_response_code(500);
    exit("The photo could not be displayed.");
}

$extension = $photo["photo_mime"] === "image/png" ? "png" : "jpg";
header("Content-Type: " . $photo["photo_mime"]);
header("Content-Length: " . strlen($photoBytes));
header('Content-Disposition: inline; filename="application-photo-' . $id . "." . $extension . '"');
header("Cache-Control: private, no-store");
header("X-Content-Type-Options: nosniff");
echo $photoBytes;
