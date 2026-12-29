<?php
declare(strict_types=1);

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}

function post_value(string $key): string
{
    $value = $_POST[$key] ?? "";
    return is_string($value) ? trim($value) : "";
}

function app_is_demo(): bool
{
    return getenv("APP_MODE") === "demo";
}

function app_send_security_headers(): void
{
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: DENY");
    header("Referrer-Policy: no-referrer");
    header("Permissions-Policy: camera=(), microphone=(), geolocation=()");
    header("Cache-Control: no-store");
    header(
        "Content-Security-Policy: default-src 'self'; "
        . "script-src 'self' https://code.jquery.com; "
        . "style-src 'self' https://fonts.googleapis.com; "
        . "font-src 'self' https://fonts.gstatic.com; "
        . "img-src 'self' data:; form-action 'self'; base-uri 'self'; frame-ancestors 'none'"
    );

    $forwardedProtocol = $_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "";
    if (
        (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off")
        || $forwardedProtocol === "https"
    ) {
        header("Strict-Transport-Security: max-age=31536000");
    }
}

function app_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $forwardedProtocol = $_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "";
    $isHttps = (
        (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off")
        || $forwardedProtocol === "https"
    );

    session_name("admission_session");
    session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/",
        "secure" => $isHttps,
        "httponly" => true,
        "samesite" => "Strict"
    ]);
    if (!session_start()) {
        throw new RuntimeException("Could not start the application session.");
    }
}

function app_csrf_token(): string
{
    if (!isset($_SESSION["csrf_token"]) || !is_string($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf_token"];
}

function app_csrf_is_valid(): bool
{
    $submitted = $_POST["csrf_token"] ?? null;
    $expected = $_SESSION["csrf_token"] ?? null;

    return is_string($submitted)
        && is_string($expected)
        && hash_equals($expected, $submitted);
}

/**
 * @return array{mime: string, bytes: string}
 */
function normalize_uploaded_photo(string $path, int $maximumSize): array
{
    $size = filesize($path);
    if ($size === false || $size > $maximumSize) {
        throw new InvalidArgumentException("Photo must be 2 MB or smaller.");
    }

    $imageInfo = @getimagesize($path);
    if (
        $imageInfo === false
        || $imageInfo[0] > 6000
        || $imageInfo[1] > 6000
        || ($imageInfo[0] * $imageInfo[1]) > 30000000
    ) {
        throw new InvalidArgumentException("The uploaded file is not a supported image.");
    }

    $mime = $imageInfo["mime"] ?? "";
    if (!in_array($mime, ["image/jpeg", "image/png"], true)) {
        throw new InvalidArgumentException("Only JPG and PNG photos are allowed.");
    }

    $image = $mime === "image/jpeg"
        ? @imagecreatefromjpeg($path)
        : @imagecreatefrompng($path);
    if ($image === false) {
        throw new InvalidArgumentException("The uploaded file could not be decoded as an image.");
    }

    ob_start();
    $encoded = $mime === "image/jpeg"
        ? imagejpeg($image, null, 90)
        : imagepng($image);
    $bytes = ob_get_clean();

    if (!$encoded || !is_string($bytes)) {
        throw new RuntimeException("Could not re-encode the uploaded image.");
    }

    return ["mime" => $mime, "bytes" => $bytes];
}

function app_db(): PDO
{
    static $database = null;
    if ($database instanceof PDO) {
        return $database;
    }

    $databaseUrl = getenv("DATABASE_URL");
    $parts = is_string($databaseUrl) ? parse_url($databaseUrl) : false;
    if (
        $parts === false
        || !in_array(strtolower($parts["scheme"] ?? ""), ["postgres", "postgresql"], true)
        || empty($parts["host"])
        || empty($parts["user"])
        || !array_key_exists("pass", $parts)
        || empty($parts["path"])
    ) {
        throw new RuntimeException("A valid PostgreSQL DATABASE_URL is required.");
    }

    $databaseName = rawurldecode(ltrim($parts["path"], "/"));
    $port = (int)($parts["port"] ?? 5432);
    $dsn = sprintf(
        "pgsql:host=%s;port=%d;dbname=%s;sslmode=require",
        $parts["host"],
        $port,
        $databaseName
    );

    $database = new PDO(
        $dsn,
        rawurldecode($parts["user"]),
        rawurldecode($parts["pass"]),
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5
        ]
    );
    $database->exec("SET TIME ZONE 'UTC'");
    $database->exec(
        "CREATE TABLE IF NOT EXISTS admission_applications (
            id BIGINT GENERATED BY DEFAULT AS IDENTITY PRIMARY KEY,
            reference CHAR(16) NOT NULL UNIQUE,
            student_name VARCHAR(80) NOT NULL,
            usn VARCHAR(20) NOT NULL,
            date_of_birth DATE NOT NULL,
            gender VARCHAR(20) NOT NULL,
            email VARCHAR(120) NOT NULL,
            mobile VARCHAR(10) NOT NULL,
            address VARCHAR(500) NOT NULL,
            guardian_name VARCHAR(80) NOT NULL,
            guardian_mobile VARCHAR(10) NOT NULL,
            emergency_contact VARCHAR(10) NOT NULL,
            qualification VARCHAR(40) NOT NULL,
            course VARCHAR(100) NOT NULL,
            semester VARCHAR(20) NOT NULL,
            admission_year VARCHAR(4) NOT NULL,
            hobbies VARCHAR(500),
            photo_mime VARCHAR(12) NOT NULL CHECK (photo_mime IN ('image/jpeg', 'image/png')),
            photo_data BYTEA NOT NULL,
            created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
        )"
    );
    $database->exec(
        "CREATE INDEX IF NOT EXISTS admission_applications_created_at_idx
        ON admission_applications (created_at)"
    );

    return $database;
}

function app_delete_expired_applications(PDO $database): int
{
    return $database->exec(
        "DELETE FROM admission_applications
        WHERE created_at < CURRENT_TIMESTAMP - INTERVAL '180 days'"
    );
}

function app_require_admin(): void
{
    if (app_is_demo()) {
        http_response_code(404);
        exit("Not found.");
    }

    $expectedUsername = getenv("ADMIN_USERNAME");
    $expectedPassword = getenv("ADMIN_PASSWORD");

    if (
        !is_string($expectedUsername)
        || $expectedUsername === ""
        || !is_string($expectedPassword)
        || strlen($expectedPassword) < 32
    ) {
        http_response_code(503);
        exit("Admin access is not configured.");
    }

    $providedUsername = $_SERVER["PHP_AUTH_USER"] ?? "";
    $providedPassword = $_SERVER["PHP_AUTH_PW"] ?? "";
    if (
        !is_string($providedUsername)
        || !is_string($providedPassword)
        || !hash_equals($expectedUsername, $providedUsername)
        || !hash_equals($expectedPassword, $providedPassword)
    ) {
        header('WWW-Authenticate: Basic realm="Admissions", charset="UTF-8"');
        http_response_code(401);
        exit("Authentication required.");
    }

    header("Cache-Control: no-store");
}
