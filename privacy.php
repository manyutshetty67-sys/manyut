<?php
declare(strict_types=1);

require __DIR__ . "/bootstrap.php";
app_send_security_headers();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Notice</title>
    <link rel="stylesheet" href="style.css?v=5">
</head>
<body class="result-page">
    <main class="result-card privacy-card">
        <h1>Privacy Notice</h1>
        <p class="result-message">This notice explains how the institution operating this portal handles admission applications.</p>
        <?php if (app_is_demo()): ?>
            <p class="demo-notice" role="note">
                This public demo does not accept or store applications or photos. Do not enter real personal information.
            </p>
        <?php endif; ?>
        <div class="privacy-copy">
            <h2>Information collected</h2>
            <p>We collect the details entered in the application form, including contact and guardian details, academic information, and the uploaded photo.</p>

            <h2>Purpose and access</h2>
            <p>The information is used only to review and administer the admission application. Application details and photos are stored in a private database hosted by Render and are available only to authorized admissions staff through the protected administration page.</p>

            <h2>Photo handling</h2>
            <p>Uploaded photos are validated and re-encoded to remove embedded metadata before storage. They are not served from a public uploads folder.</p>

            <h2>Retention</h2>
            <p>Applications and photos are automatically deleted 180 days after submission. A scheduled cleanup runs hourly.</p>

            <h2>Questions</h2>
            <p>The institution operating this portal is responsible for the application data. For privacy questions, contact that institution through its official admissions channels.</p>
        </div>
        <a class="back-button" href="index.php">Back to Registration</a>
    </main>
</body>
</html>
