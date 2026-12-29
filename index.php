<?php
declare(strict_types=1);

require __DIR__ . "/bootstrap.php";
app_send_security_headers();
app_start_session();
$csrfToken = app_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= app_is_demo() ? "Student Admission Application Demo" : "Student Admission Application" ?></title>
    <link rel="stylesheet" href="style.css?v=5">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="script.js?v=5" defer></script>
</head>
<body>
<main class="page-shell">
    <section class="form-card">
        <header class="form-header">
            <span class="eyebrow">STUDENT PORTAL</span>
            <h1>Student Admission Application</h1>
            <p><?= app_is_demo() ? "Public preview only - application submissions are disabled." : "Please complete all the required information carefully." ?></p>
        </header>

        <?php if (app_is_demo()): ?>
            <div class="demo-notice" role="note">
                <strong>Public demo only:</strong> Submissions are disabled and nothing is stored.
                Do not enter real student or personal information.
            </div>
        <?php endif; ?>

        <form action="process.php" method="POST" enctype="multipart/form-data" id="regForm">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <fieldset class="demo-form-fieldset" <?= app_is_demo() ? "disabled" : "" ?>>
            <section class="form-section">
                <h2 class="section-title"><span>01</span> Personal Information</h2>

                <div class="photo-section">
                    <div class="photo-frame">
                        <img id="photoPreview" src="" alt="Passport photo preview" hidden>
                        <div id="photoPlaceholder">
                            <span class="camera-icon">📷</span>
                            <strong>Passport Photo</strong>
                            <small>120 × 150 px</small>
                        </div>
                    </div>
                    <div class="photo-upload">
                        <label for="photo">Upload Passport Size Photo <span class="required">*</span></label>
                        <input type="file" name="photo" id="photo" accept="image/jpeg,image/png" required>
                        <small>JPG or PNG format. Maximum size 2 MB.</small>
                        <p class="file-error" id="photoError" aria-live="polite"></p>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="name">Student Name <span class="required">*</span></label>
                        <input type="text" name="name" id="name" placeholder="Enter your full name" required maxlength="80">
                    </div>
                    <div class="form-group">
                        <label for="usn">USN <span class="required">*</span></label>
                        <input type="text" name="usn" id="usn" placeholder="Enter your university seat number" required maxlength="20">
                    </div>
                    <div class="form-group">
                        <label for="dob">Date of Birth <span class="required">*</span></label>
                        <input type="date" name="dob" id="dob" required>
                    </div>
                    <div class="form-group">
                        <label>Gender <span class="required">*</span></label>
                        <div class="radio-group">
                            <label><input type="radio" name="gender" value="Male" required> Male</label>
                            <label><input type="radio" name="gender" value="Female"> Female</label>
                            <label><input type="radio" name="gender" value="Other"> Other</label>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address <span class="required">*</span></label>
                        <input type="email" name="email" id="email" placeholder="example@gmail.com" required maxlength="120">
                    </div>
                    <div class="form-group">
                        <label for="mobile">Mobile Number <span class="required">*</span></label>
                        <input type="tel" name="mobile" id="mobile" placeholder="10-digit mobile number" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" required>
                    </div>
                    <div class="form-group full-width">
                        <label for="address">Residential Address <span class="required">*</span></label>
                        <textarea name="address" id="address" placeholder="Enter your complete residential address" rows="3" required maxlength="500"></textarea>
                    </div>
                </div>
            </section>

            <section class="form-section">
                <h2 class="section-title"><span>02</span> Parent / Guardian Information</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="guardian_name">Parent / Guardian Name <span class="required">*</span></label>
                        <input type="text" name="guardian_name" id="guardian_name" placeholder="Enter guardian name" required maxlength="80">
                    </div>
                    <div class="form-group">
                        <label for="guardian_mobile">Guardian Mobile Number <span class="required">*</span></label>
                        <input type="tel" name="guardian_mobile" id="guardian_mobile" placeholder="10-digit mobile number" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" required>
                    </div>
                    <div class="form-group">
                        <label for="emergency_contact">Emergency Contact Number <span class="required">*</span></label>
                        <input type="tel" name="emergency_contact" id="emergency_contact" placeholder="10-digit emergency number" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" required>
                    </div>
                </div>
            </section>

            <section class="form-section">
                <h2 class="section-title"><span>03</span> Academic Information</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="qualification">Previous Qualification <span class="required">*</span></label>
                        <select name="qualification" id="qualification" required>
                            <option value="">Select Qualification</option>
                            <option value="SSLC">SSLC</option>
                            <option value="PUC / 12th">PUC / 12th</option>
                            <option value="Diploma">Diploma</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="course">Course <span class="required">*</span></label>
                        <select name="course" id="course" required>
                            <option value="">Select Course</option>
                            <option value="Computer Science and Engineering">Computer Science and Engineering</option>
                            <option value="Artificial Intelligence and Machine Learning">Artificial Intelligence and Machine Learning</option>
                            <option value="Electronics and Communication Engineering">Electronics and Communication Engineering</option>
                            <option value="Information Science and Engineering">Information Science and Engineering</option>
                            <option value="Mechanical Engineering">Mechanical Engineering</option>
                            <option value="Civil Engineering">Civil Engineering</option>
                            <option value="Electrical and Electronics Engineering">Electrical and Electronics Engineering</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="semester">Semester <span class="required">*</span></label>
                        <select name="semester" id="semester" required>
                            <option value="">Select Semester</option>
                            <option value="1st Semester">1st Semester</option>
                            <option value="2nd Semester">2nd Semester</option>
                            <option value="3rd Semester">3rd Semester</option>
                            <option value="4th Semester">4th Semester</option>
                            <option value="5th Semester">5th Semester</option>
                            <option value="6th Semester">6th Semester</option>
                            <option value="7th Semester">7th Semester</option>
                            <option value="8th Semester">8th Semester</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="admission_year">Admission Year <span class="required">*</span></label>
                        <select name="admission_year" id="admission_year" required>
                            <option value="">Select Year</option>
                            <option value="2024">2024</option>
                            <option value="2025">2025</option>
                            <option value="2026">2026</option>
                            <option value="2027">2027</option>
                            <option value="2028">2028</option>
                        </select>
                    </div>
                    <div class="form-group full-width">
                        <label for="hobbies">Hobbies and Interests</label>
                        <textarea name="hobbies" id="hobbies" placeholder="Tell us about your hobbies and interests" rows="3" maxlength="500"></textarea>
                    </div>
                </div>
            </section>

            <div class="declaration">
                <label>
                    <input type="checkbox" name="declaration" value="accepted" required>
                    <span>
                        <?php if (app_is_demo()): ?>
                            This demo does not collect application information. Do not enter real personal information.
                        <?php else: ?>
                            I confirm that the information above is accurate and consent to its use for admission processing under the <a href="privacy.php">privacy notice</a>. Applications and photos are available only to authorized admissions staff and are deleted after 180 days.
                        <?php endif; ?>
                    </span>
                </label>
            </div>

            <div class="button-group">
                <button type="submit" class="submit-btn">Submit Application <span aria-hidden="true">→</span></button>
                <button type="reset" class="reset-btn">Reset Form</button>
            </div>
            <p class="bottom-note">Student Admission Portal · Please review your details before submitting.</p>
            </fieldset>
        </form>
    </section>
</main>
</body>
</html>
