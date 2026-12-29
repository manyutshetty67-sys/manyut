<?php
declare(strict_types=1);

require __DIR__ . "/bootstrap.php";
app_send_security_headers();

if (app_is_demo()) {
    http_response_code(410);
    header("Content-Type: text/plain; charset=UTF-8");
    exit("This public demo does not accept submissions. Do not enter real personal information.");
}

function reject_submission(string $message, int $status = 422): never
{
    http_response_code($status);
    header("Content-Type: text/plain; charset=UTF-8");
    exit($message);
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php", true, 303);
    exit;
}

app_start_session();
if (!app_csrf_is_valid()) {
    reject_submission("Your form session expired. Please reload the form and try again.", 403);
}

if (($_POST["declaration"] ?? null) !== "accepted") {
    reject_submission("Please accept the declaration and privacy notice before submitting.");
}

$fields = [
    "student_name" => post_value("name"),
    "usn" => post_value("usn"),
    "date_of_birth" => post_value("dob"),
    "gender" => post_value("gender"),
    "email" => post_value("email"),
    "mobile" => post_value("mobile"),
    "address" => post_value("address"),
    "guardian_name" => post_value("guardian_name"),
    "guardian_mobile" => post_value("guardian_mobile"),
    "emergency_contact" => post_value("emergency_contact"),
    "qualification" => post_value("qualification"),
    "course" => post_value("course"),
    "semester" => post_value("semester"),
    "admission_year" => post_value("admission_year"),
    "hobbies" => post_value("hobbies")
];

$requiredFields = [
    "student_name", "usn", "date_of_birth", "gender", "email", "mobile",
    "address", "guardian_name", "guardian_mobile", "emergency_contact",
    "qualification", "course", "semester", "admission_year"
];

foreach ($requiredFields as $field) {
    if ($fields[$field] === "") {
        reject_submission("Please go back and complete all required fields.");
    }
}

$maximumLengths = [
    "student_name" => 80,
    "usn" => 20,
    "gender" => 20,
    "email" => 120,
    "address" => 500,
    "guardian_name" => 80,
    "qualification" => 40,
    "course" => 100,
    "semester" => 20,
    "admission_year" => 4,
    "hobbies" => 500
];

foreach ($maximumLengths as $field => $maximumLength) {
    if (mb_strlen($fields[$field]) > $maximumLength) {
        reject_submission("One or more fields exceed the allowed length.");
    }
}

$allowedValues = [
    "gender" => ["Male", "Female", "Other"],
    "qualification" => ["SSLC", "PUC / 12th", "Diploma", "Other"],
    "course" => [
        "Computer Science and Engineering",
        "Artificial Intelligence and Machine Learning",
        "Electronics and Communication Engineering",
        "Information Science and Engineering",
        "Mechanical Engineering",
        "Civil Engineering",
        "Electrical and Electronics Engineering",
        "Other"
    ],
    "semester" => [
        "1st Semester", "2nd Semester", "3rd Semester", "4th Semester",
        "5th Semester", "6th Semester", "7th Semester", "8th Semester"
    ],
    "admission_year" => ["2024", "2025", "2026", "2027", "2028"]
];

foreach ($allowedValues as $field => $values) {
    if (!in_array($fields[$field], $values, true)) {
        reject_submission("One or more selected values are invalid.");
    }
}

if (!filter_var($fields["email"], FILTER_VALIDATE_EMAIL)) {
    reject_submission("Invalid email address. Please go back and try again.");
}

foreach (["mobile", "guardian_mobile", "emergency_contact"] as $field) {
    if (!preg_match('/^[0-9]{10}$/', $fields[$field])) {
        reject_submission("Enter a valid 10-digit number in all mobile number fields.");
    }
}

$dateOfBirth = DateTimeImmutable::createFromFormat("!Y-m-d", $fields["date_of_birth"]);
$dateErrors = DateTimeImmutable::getLastErrors();
if (
    $dateOfBirth === false
    || ($dateErrors !== false && ($dateErrors["warning_count"] > 0 || $dateErrors["error_count"] > 0))
    || $dateOfBirth->format("Y-m-d") !== $fields["date_of_birth"]
) {
    reject_submission("Invalid date of birth.");
}

$photo = $_FILES["photo"] ?? null;
if (
    !is_array($photo)
    || ($photo["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
    || !is_string($photo["tmp_name"] ?? null)
    || !is_uploaded_file($photo["tmp_name"])
) {
    reject_submission("Photo upload failed. Please select a JPG or PNG photo.");
}

$maximumPhotoSize = 2 * 1024 * 1024;
try {
    $normalizedPhoto = normalize_uploaded_photo($photo["tmp_name"], $maximumPhotoSize);
} catch (InvalidArgumentException $exception) {
    reject_submission($exception->getMessage());
} catch (RuntimeException $exception) {
    error_log("Admission photo re-encoding failed.");
    reject_submission("The photo could not be processed. Please try again.", 500);
}

$mime = $normalizedPhoto["mime"];
$photoBytes = $normalizedPhoto["bytes"];

$reference = bin2hex(random_bytes(8));

try {
    $database = app_db();
    app_delete_expired_applications($database);
    $statement = $database->prepare(
        "INSERT INTO admission_applications (
            reference, student_name, usn, date_of_birth, gender, email, mobile,
            address, guardian_name, guardian_mobile, emergency_contact,
            qualification, course, semester, admission_year, hobbies,
            photo_mime, photo_data
        ) VALUES (
            :reference, :student_name, :usn, :date_of_birth, :gender, :email, :mobile,
            :address, :guardian_name, :guardian_mobile, :emergency_contact,
            :qualification, :course, :semester, :admission_year, :hobbies,
            :photo_mime, decode(:photo_data, 'base64')
        )"
    );
    $statement->execute([
        ...$fields,
        "reference" => $reference,
        "photo_mime" => $mime,
        "photo_data" => base64_encode($photoBytes)
    ]);
} catch (PDOException | RuntimeException $exception) {
    error_log("Admission database operation failed: " . $exception->getMessage());
    reject_submission("Admissions are temporarily unavailable. Please try again later.", 503);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Received</title>
    <link rel="stylesheet" href="style.css?v=5">
</head>
<body class="result-page">
    <main class="result-card">
        <div class="result-icon" aria-hidden="true">✓</div>
        <h1>Application Received</h1>
        <p class="result-message">Your application was stored securely. Keep this reference number for your records.</p>
        <p class="application-reference"><?= e($reference) ?></p>
        <a class="back-button" href="index.php">Back to Registration</a>
        <p class="result-footer">Your application and photo will be deleted after 180 days.</p>
    </main>
</body>
</html>
