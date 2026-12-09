<?php
session_start();
include("../config/database.php");
include("../config/security.php");

// FR-1.12: Only already-logged-in admins can create new admin accounts
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!csrf_verify()) {
        $error = "Invalid form submission. Please try again.";
    } else {
        $full_name        = trim($_POST["full_name"] ?? '');
        $email            = strtolower(trim($_POST["email"] ?? ''));
        $password         = $_POST["password"] ?? '';
        $confirm_password = $_POST["confirm_password"] ?? '';

        // 1. Required fields
        if (empty($full_name) || empty($email) || empty($password) || empty($confirm_password)) {
            $error = "All fields are required.";

        // 2. Full name format & length
        } elseif (($name_err = validate_full_name($full_name)) !== '') {
            $error = $name_err;

        // 3. Email format
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";

        // 4. Email max length (DB column is 100)
        } elseif (strlen($email) > 100) {
            $error = "Email address is too long (max 100 characters).";

        // 5. Password strength
        } elseif (($pwd_err = validate_password_strength($password)) !== '') {
            $error = $pwd_err;

        // 6. Password confirmation match
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match.";

        } else {
            // 7. Cross-role email uniqueness: check admins table
            $stmt = $conn->prepare("SELECT id FROM admins WHERE email = ?");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();
            $in_admins = ($stmt->num_rows > 0);
            $stmt->close();

            // 8. Cross-role email uniqueness: check customers table
            $stmt = $conn->prepare("SELECT id FROM customers WHERE email = ?");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();
            $in_customers = ($stmt->num_rows > 0);
            $stmt->close();

            // 9. Cross-role email uniqueness: check technicians table
            $stmt = $conn->prepare("SELECT id FROM technicians WHERE email = ?");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();
            $in_technicians = ($stmt->num_rows > 0);
            $stmt->close();

            if ($in_admins || $in_customers || $in_technicians) {
                $error = "This email is already registered on the platform.";
            } else {
                // All validations passed — hash and insert
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt2 = $conn->prepare("INSERT INTO admins (full_name, email, password) VALUES (?, ?, ?)");
                $stmt2->bind_param('sss', $full_name, $email, $hashed_password);

                if ($stmt2->execute()) {
                    $success = "Admin account created successfully!";
                } else {
                    $error = "Something went wrong. Please try again.";
                }
                $stmt2->close();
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
    <title>Create Admin — HomeFix</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23123B65'><path d='M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z'/></svg>">
</head>
<body>

    <div class="auth-page-wrapper">
        <div class="auth-card">
            <a href="../index.php" class="logo" style="margin-bottom: 16px;">
                <span class="logo-badge-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 3L2 12h3v8h6v-6h2v6h6v-8h3L12 3z"/>
                    </svg>
                </span>
                Home<span>Fix</span>
            </a>

            <div class="auth-badge-role admin">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="3"></circle>
                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                </svg>
                Admin Registration
            </div>

            <div class="auth-header">
                <h1 class="auth-title">Create Admin Account</h1>
                <p class="auth-subtitle">Logged in as <strong><?php echo htmlspecialchars($_SESSION["admin_name"]); ?></strong> — add a trusted administrator</p>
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
                    <span><?php echo htmlspecialchars($success); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <?php echo csrf_field(); ?>
                <div class="form-group">
                    <label for="full_name" class="form-label">Full Name <span class="required">*</span></label>
                    <input type="text" id="full_name" name="full_name" class="form-control" placeholder="Administrator Name" required value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Admin Email <span class="required">*</span></label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="admin@homefix.com" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password <span class="required">*</span> <small style="color:var(--text-muted);">(min. 8 chars, A-Z, a-z, 0-9, special)</small></label>
                    <div class="input-wrapper">
                        <input type="password" id="password" name="password" class="form-control" placeholder="Create password" required minlength="8">
                        <button type="button" class="input-toggle-btn" onclick="togglePasswordVisibility('password', this)" title="Show/Hide" aria-label="Toggle password visibility">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password" class="form-label">Confirm Password <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Repeat password" required>
                        <button type="button" class="input-toggle-btn" onclick="togglePasswordVisibility('confirm_password', this)" title="Show/Hide" aria-label="Toggle password visibility">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block" style="margin-top: 10px;">Create Admin Account</button>
            </form>

            <p class="form-footer-link"><a href="dashboard.php">&larr; Back to Dashboard</a></p>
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
