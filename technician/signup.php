<?php
session_start();
include("../config/database.php");
include("../config/security.php");

$error = "";
$success = "";

// Load active categories from DB
$categories = [];
$cat_result = $conn->query("SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name ASC");
if ($cat_result) {
    while ($cat = $cat_result->fetch_assoc()) {
        $categories[] = $cat;
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!csrf_verify()) {
        $error = "Invalid form submission. Please try again.";
    } else {
        $full_name        = trim($_POST["full_name"] ?? '');
        $email            = strtolower(trim($_POST["email"] ?? ''));
        $phone            = trim($_POST["phone"] ?? '');
        $specialty        = trim($_POST["specialty"] ?? '');
        $service_area     = trim($_POST["service_area"] ?? '');
        $experience_years = isset($_POST["experience_years"]) && $_POST["experience_years"] !== '' ? intval($_POST["experience_years"]) : -1;
        $bio              = trim($_POST["bio"] ?? '');
        $password         = $_POST["password"] ?? '';
        $confirm_password = $_POST["confirm_password"] ?? '';

        // Build a whitelist of valid category names from DB
        $valid_specialties = array_column($categories, 'name');

        // 1. Required fields
        if (empty($full_name) || empty($email) || empty($phone) || empty($specialty) || empty($password) || empty($confirm_password)) {
            $error = "Please fill in all required fields.";

        // 2. Full name format & length
        } elseif (($name_err = validate_full_name($full_name)) !== '') {
            $error = $name_err;

        // 3. Email format
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";

        // 4. Email max length (DB column is 100)
        } elseif (strlen($email) > 100) {
            $error = "Email address is too long (max 100 characters).";

        // 5. Egyptian phone format
        } elseif (!validate_egypt_phone($phone)) {
            $error = "Phone must be 11 digits starting with 01 (e.g. 01012345678).";

        // 6. Specialty must be one of the active DB categories
        } elseif (!in_array($specialty, $valid_specialties, true)) {
            $error = "Please select a valid specialty from the list.";

        // 7. Experience years: must be between 0 and 60
        } elseif ($experience_years !== -1 && ($experience_years < 0 || $experience_years > 60)) {
            $error = "Years of experience must be between 0 and 60.";

        // 8. Bio max length (reasonable cap)
        } elseif (mb_strlen($bio) > 1000) {
            $error = "Bio must not exceed 1000 characters.";

        // 9. Password strength
        } elseif (($pwd_err = validate_password_strength($password)) !== '') {
            $error = $pwd_err;

        // 10. Password confirmation match
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match.";

        } else {
            // 11. Cross-role email uniqueness: check technicians table
            $stmt = $conn->prepare("SELECT id FROM technicians WHERE email = ?");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();
            $in_technicians = ($stmt->num_rows > 0);
            $stmt->close();

            // 12. Cross-role email uniqueness: check customers table
            $stmt = $conn->prepare("SELECT id FROM customers WHERE email = ?");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();
            $in_customers = ($stmt->num_rows > 0);
            $stmt->close();

            // 13. Cross-role email uniqueness: check admins table
            $stmt = $conn->prepare("SELECT id FROM admins WHERE email = ?");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();
            $in_admins = ($stmt->num_rows > 0);
            $stmt->close();

            if ($in_technicians || $in_customers || $in_admins) {
                $error = "This email is already registered on the platform.";

            } else {
                // 14. Phone uniqueness within technicians
                $stmt = $conn->prepare("SELECT id FROM technicians WHERE phone = ?");
                $stmt->bind_param('s', $phone);
                $stmt->execute();
                $stmt->store_result();
                $phone_exists = ($stmt->num_rows > 0);
                $stmt->close();

                if ($phone_exists) {
                    $error = "This phone number is already registered.";
                } else {
                    // All validations passed — normalise experience, hash and insert
                    $exp = ($experience_years === -1) ? 0 : $experience_years;
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt2 = $conn->prepare("INSERT INTO technicians (full_name, email, phone, specialty, service_area, experience_years, bio, password) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt2->bind_param('sssssiss', $full_name, $email, $phone, $specialty, $service_area, $exp, $bio, $hashed_password);

                    if ($stmt2->execute()) {
                        $success = "Technician account created! Your account will be reviewed by an admin before you can submit offers.";
                    } else {
                        $error = "Something went wrong. Please try again.";
                    }
                    $stmt2->close();
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Technician Sign Up — HomeFix</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="icon"
        href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23123B65'><path d='M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z'/></svg>">
</head>

<body>

    <div class="auth-page-wrapper">
        <div class="auth-card auth-card-wide">
            <a href="../index.php" class="logo" style="margin-bottom: 16px;">
                <span class="logo-badge-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 3L2 12h3v8h6v-6h2v6h6v-8h3L12 3z" />
                    </svg>
                </span>
                Home<span>Fix</span>
            </a>

            <div class="auth-badge-role technician">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path
                        d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z">
                    </path>
                </svg>
                Technician Registration
            </div>

            <div class="auth-header">
                <h1 class="auth-title">Join as a Service Partner</h1>
                <p class="auth-subtitle">Expand your business by connecting with homeowners needing your trade. Your
                    account will be verified by an admin.</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                    <span><?php echo htmlspecialchars($success); ?> <a href="login.php"
                            style="font-weight:700; text-decoration:underline;">Click here to Login</a></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <?php echo csrf_field(); ?>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <div class="form-group">
                        <label for="full_name" class="form-label">Full Name / Business Name <span
                                class="required">*</span></label>
                        <input type="text" id="full_name" name="full_name" class="form-control"
                            placeholder="e.g. Ahmed ElSayed" required
                            value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="email" class="form-label">Email Address <span class="required">*</span></label>
                        <input type="email" id="email" name="email" class="form-control" placeholder="ahmed@service.com"
                            required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <div class="form-group">
                        <label for="phone" class="form-label">Phone Number <span class="required">*</span> <small
                                style="color:var(--text-muted);">01XXXXXXXXX</small></label>
                        <input type="tel" id="phone" name="phone" class="form-control" placeholder="e.g. 01012345678"
                            required pattern="01[0-9]{9}" maxlength="11"
                            value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="specialty" class="form-label">Primary Specialty <span
                                class="required">*</span></label>
                        <select id="specialty" name="specialty" class="form-control" required>
                            <option value="" disabled <?php echo !isset($_POST['specialty']) ? 'selected' : ''; ?>>
                                Select your primary trade</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat['name']); ?>" <?php echo (isset($_POST['specialty']) && $_POST['specialty'] == $cat['name']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <div class="form-group">
                        <label for="service_area" class="form-label">Service Area / District</label>
                        <input type="text" id="service_area" name="service_area" class="form-control"
                            placeholder="e.g. Nasr City, Cairo"
                            value="<?php echo htmlspecialchars($_POST['service_area'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="experience_years" class="form-label">Years of Experience</label>
                        <input type="number" id="experience_years" name="experience_years" class="form-control"
                            placeholder="e.g. 5" min="0" max="50"
                            value="<?php echo htmlspecialchars($_POST['experience_years'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="bio" class="form-label">Short Bio / About Your Services</label>
                    <textarea id="bio" name="bio" class="form-control"
                        placeholder="Briefly describe your experience, certifications, and the services you offer..."
                        rows="3"><?php echo htmlspecialchars($_POST['bio'] ?? ''); ?></textarea>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <div class="form-group">
                        <label for="password" class="form-label">Password <span class="required">*</span> <small
                                style="color:var(--text-muted);">(min. 8 chars, A-Z, a-z, 0-9, special)</small></label>
                        <div class="input-wrapper">
                            <input type="password" id="password" name="password" class="form-control"
                                placeholder="Min. 8 characters" required minlength="8">
                            <button type="button" class="input-toggle-btn"
                                onclick="togglePasswordVisibility('password', this)" title="Show/Hide"
                                aria-label="Toggle password visibility">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password" class="form-label">Confirm Password <span
                                class="required">*</span></label>
                        <div class="input-wrapper">
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                                placeholder="Repeat password" required>
                            <button type="button" class="input-toggle-btn"
                                onclick="togglePasswordVisibility('confirm_password', this)" title="Show/Hide"
                                aria-label="Toggle password visibility">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block" style="margin-top: 10px;">Register as
                    Technician</button>
            </form>

            <p class="form-footer-link">Already registered? <a href="login.php">Technician Login</a></p>
            <a href="../user_select.php" class="back-link">&larr; Switch User Type</a>
        </div>
    </div>

    <script>
        function togglePasswordVisibility(inputId, btn) {
            const input = document.getElementById(inputId);
            if (input.type === 'password') {
                input.type = 'text';
                btn.innerHTML = `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>`;
            } else {
                input.type = 'password';
                btn.innerHTML = `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>`;
            }
        }
    </script>
</body>

</html>