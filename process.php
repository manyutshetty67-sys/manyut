<?php
declare(strict_types=1);

function clean(string $key): string {
    return trim((string)($_POST[$key] ?? ""));
}

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

$fields = [
    "Student Name" => clean("name"),
    "USN" => clean("usn"),
    "Date of Birth" => clean("dob"),
    "Gender" => clean("gender"),
    "Email Address" => clean("email"),
    "Mobile Number" => clean("mobile"),
    "Residential Address" => clean("address"),
    "Parent / Guardian Name" => clean("guardian_name"),
    "Guardian Mobile Number" => clean("guardian_mobile"),
    "Emergency Contact Number" => clean("emergency_contact"),
    "Previous Qualification" => clean("qualification"),
    "Course" => clean("course"),
    "Semester" => clean("semester"),
    "Admission Year" => clean("admission_year"),
    "Hobbies and Interests" => clean("hobbies")
];

$requiredKeys = [
    "name", "usn", "dob", "gender", "email", "mobile", "address",
    "guardian_name", "guardian_mobile", "emergency_contact",
    "qualification", "course", "semester", "admission_year"
];

foreach ($requiredKeys as $key) {
    if (clean($key) === "") {
        http_response_code(422);
        exit("Please go back and complete all required fields.");
    }
}

if (!filter_var($fields["Email Address"], FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    exit("Invalid email address. Please go back and try again.");
}

foreach (["Mobile Number", "Guardian Mobile Number", "Emergency Contact Number"] as $label) {
    if (!preg_match('/^[0-9]{10}$/', $fields[$label])) {
        http_response_code(422);
        exit("Invalid mobile number. Please go back and enter 10 digits.");
    }
}

if (($_POST["declaration"] ?? "") !== "accepted") {
    http_response_code(422);
    exit("Please accept the declaration before submitting.");
}

// Validate and save the uploaded photo.
if (!isset($_FILES["photo"]) || $_FILES["photo"]["error"] !== UPLOAD_ERR_OK) {
    http_response_code(422);
    exit("Photo upload failed. Please go back and select a JPG or PNG photo.");
}

$photo = $_FILES["photo"];
$maxSize = 2 * 1024 * 1024;

if ($photo["size"] > $maxSize) {
    http_response_code(422);
    exit("Photo must be 2 MB or smaller.");
}

$imageInfo = @getimagesize($photo["tmp_name"]);
if ($imageInfo === false) {
    http_response_code(422);
    exit("The uploaded file is not a valid image.");
}

$mime = $imageInfo["mime"] ?? "";
$allowed = [
    "image/jpeg" => "jpg",
    "image/png" => "png"
];

if (!isset($allowed[$mime])) {
    http_response_code(422);
    exit("Only JPG and PNG photos are allowed.");
}

$uploadDir = __DIR__ . DIRECTORY_SEPARATOR . "uploads";
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
    http_response_code(500);
    exit("Could not create the photo upload folder.");
}

$photoName = "student_" . bin2hex(random_bytes(12)) . "." . $allowed[$mime];
$photoPath = $uploadDir . DIRECTORY_SEPARATOR . $photoName;

if (!move_uploaded_file($photo["tmp_name"], $photoPath)) {
    http_response_code(500);
    exit("Could not save the uploaded photo. Please try again.");
}

$photoUrl = "uploads/" . rawurlencode($photoName);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Successful</title>
    <link rel="stylesheet" href="style.css?v=4">
</head>
<body class="result-page">
    <main class="result-card">
        <div class="result-icon" aria-hidden="true">✓</div>
        <h1>Application Submitted Successfully!</h1>
        <p class="result-message">Thank you. Your student admission application has been received.</p>
        <div class="result-divider"></div>
        <h2>Submitted Student Details</h2>
        <div class="result-photo">
            <img src="<?= e($photoUrl) ?>" alt="Student passport photo">
        </div>

        <div class="result-grid">
            <?php foreach ($fields as $label => $value): ?>
                <?php if ($value !== ""): ?>
                    <div class="result-item <?= in_array($label, ["Residential Address", "Hobbies and Interests"], true) ? "result-full" : "" ?>">
                        <span><?= e($label) ?></span>
                        <strong><?= nl2br(e($value)) ?></strong>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <a class="back-button" href="index.php">Back to Registration</a>
        <p class="result-footer">Student Admission Portal</p>
    </main>
</body>
</html>
