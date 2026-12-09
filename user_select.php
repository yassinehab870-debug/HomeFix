<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HomeFix — Select User Type</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23123B65'><path d='M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z'/></svg>">
</head>
<body>

    <div class="auth-page-wrapper">
        <div class="auth-card auth-card-wide">
            <a href="index.php" class="logo" style="margin-bottom: 12px;">
                <span class="logo-badge-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 3L2 12h3v8h6v-6h2v6h6v-8h3L12 3z"/>
                    </svg>
                </span>
                Home<span>Fix</span>
            </a>
            
            <div class="auth-header" style="margin-bottom: 20px;">
                <h1 class="auth-title">Welcome to HomeFix</h1>
                <p class="auth-subtitle">Please select your account type to continue</p>
            </div>
s
            <div class="role-options-grid">
                <!-- Customer Card -->
                <a href="customer/login.php" class="role-select-card">
                    <div class="role-select-icon">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                    </div>
                    <div class="role-select-title">Customer</div>
                    <div class="role-select-desc">Request home repairs, track service status, and connect with certified technicians.</div>
                    <span class="btn btn-primary btn-sm" style="margin-top: 16px; width: 100%;">Sign In as Customer</span>
                </a>

                <!-- Technician Card -->
                <a href="technician/login.php" class="role-select-card">
                    <div class="role-select-icon" style="background: var(--accent-soft); color: var(--accent-hover);">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                        </svg>
                    </div>
                    <div class="role-select-title">Technician</div>
                    <div class="role-select-desc">Browse repair requests in your specialty, accept jobs, and grow your service business.</div>
                    <span class="btn btn-secondary btn-sm" style="margin-top: 16px; width: 100%; background: var(--primary);">Sign In as Technician</span>
                </a>
            </div>

            <div style="padding-top: 16px; border-top: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; font-size: 13px;">
                <a href="index.php" class="back-link" style="margin-top: 0;">&larr; Back to Landing Page</a>
                <a href="admin/login.php" style="color: var(--text-secondary); font-weight: 600;">Admin Login &rarr;</a>
            </div>
        </div>
    </div>

</body>
</html>
