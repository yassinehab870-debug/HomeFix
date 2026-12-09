<?php
session_start();
include("../config/database.php");
include("../config/security.php");

// Protect this page - only logged-in admins can access
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

$admin_id = (int)$_SESSION["admin_id"];
$admin_name = $_SESSION["admin_name"] ?? "Administrator";

$error = "";
$success = "";

// Handle POST actions with CSRF protection (Phase 1 Prototype Simulation)
if ($_SERVER["REQUEST_METHOD"] == "POST" && csrf_verify()) {
    $action = $_POST['action'] ?? '';

    // ===== Logout (Functional Backend) =====
    if ($action === 'logout') {
        session_destroy();
        header("Location: login.php");
        exit();
    }

    // ===== Phase 1 Prototype Simulations for Dashboard Actions =====
    if ($action === 'verify_technician') {
        $tech_id = intval($_POST['tech_id'] ?? 0);
        $new_val = intval($_POST['is_verified'] ?? 0);
        if ($new_val === 1) {
            $success = "Technician #{$tech_id} verified successfully! (Phase 1 Simulated Action)";
        } else {
            $success = "Technician #{$tech_id} verification revoked. (Phase 1 Simulated Action)";
        }
    }

    if ($action === 'toggle_user_status') {
        $user_type = htmlspecialchars($_POST['user_type'] ?? 'user');
        $user_id = intval($_POST['user_id'] ?? 0);
        $new_status = ($_POST['new_status'] === 'suspended') ? 'suspended' : 'active';
        $success = ucfirst($user_type) . " #{$user_id} status updated to " . ucfirst($new_status) . ". (Phase 1 Simulated Action)";
    }

    if ($action === 'add_category') {
        $cat_name = trim($_POST['cat_name'] ?? '');
        if (empty($cat_name) || strlen($cat_name) > 100) {
            $error = "Category name is required (max 100 characters).";
        } else {
            $success = "Service category '" . htmlspecialchars($cat_name) . "' created successfully! (Phase 1 Simulated Action)";
        }
    }

    if ($action === 'rename_category') {
        $cat_id = intval($_POST['cat_id'] ?? 0);
        $new_name = trim($_POST['new_name'] ?? '');
        if (empty($new_name) || strlen($new_name) > 100) {
            $error = "Category name cannot be empty (max 100 characters).";
        } else {
            $success = "Category #{$cat_id} renamed to '" . htmlspecialchars($new_name) . "'. (Phase 1 Simulated Action)";
        }
    }

    if ($action === 'toggle_category') {
        $cat_id = intval($_POST['cat_id'] ?? 0);
        $new_active = intval($_POST['is_active'] ?? 0);
        $status_label = $new_active ? "enabled" : "disabled";
        $success = "Category #{$cat_id} has been {$status_label}. (Phase 1 Simulated Action)";
    }

    if ($action === 'cancel_request') {
        $req_id = intval($_POST['request_id'] ?? 0);
        $reason = trim($_POST['cancel_reason'] ?? 'Cancelled by Administrator for policy violation.');
        $success = "Service Request #{$req_id} cancelled and logged: " . htmlspecialchars($reason) . " (Phase 1 Simulated Action)";
    }

    if ($action === 'toggle_review_hidden') {
        $rev_id = intval($_POST['review_id'] ?? 0);
        $new_hidden = intval($_POST['is_hidden'] ?? 0);
        $action_label = $new_hidden ? "hidden from public view" : "restored to visible";
        $success = "Review #{$rev_id} has been {$action_label}. (Phase 1 Simulated Action)";
    }
}

// ===== Phase 1 Prototype Mock Data =====

// Platform Statistics
$total_customers = 14;
$active_customers = 13;

$total_technicians = 8;
$verified_technicians = 6;
$pending_technicians = 2;

$total_admins = 2;

$total_requests = 19;
$total_pending = 4;
$total_accepted = 3;
$total_completed = 10;
$total_cancelled = 2;

// Categories with technician supply breakdown
$all_categories = [
    ['id' => 1, 'name' => 'Plumbing', 'is_active' => 1, 'tech_count' => 4, 'verified_count' => 3],
    ['id' => 2, 'name' => 'Electrical', 'is_active' => 1, 'tech_count' => 3, 'verified_count' => 3],
    ['id' => 3, 'name' => 'HVAC & AC Repair', 'is_active' => 1, 'tech_count' => 3, 'verified_count' => 2],
    ['id' => 4, 'name' => 'Carpentry & Furniture', 'is_active' => 1, 'tech_count' => 2, 'verified_count' => 1],
    ['id' => 5, 'name' => 'Painting & Finishing', 'is_active' => 1, 'tech_count' => 2, 'verified_count' => 1],
    ['id' => 6, 'name' => 'Appliance Repair', 'is_active' => 1, 'tech_count' => 1, 'verified_count' => 0],
    ['id' => 7, 'name' => 'Locksmith & Security', 'is_active' => 1, 'tech_count' => 1, 'verified_count' => 1],
];

// Technicians list for moderation
$all_technicians = [
    [
        'id' => 1,
        'full_name' => 'Ahmed Hassan',
        'email' => 'ahmed.hassan@example.com',
        'phone' => '01012345678',
        'specialty' => 'Plumbing',
        'service_area' => 'Nasr City, New Cairo',
        'experience_years' => 8,
        'bio' => 'Master plumber specializing in residential leak repairs, bathroom fixtures, and pipe diagnostics.',
        'rating_avg' => 4.9,
        'completed_jobs' => 24,
        'offers_made' => 31,
        'is_verified' => 1,
        'status' => 'active'
    ],
    [
        'id' => 2,
        'full_name' => 'Mahmoud ElSayed',
        'email' => 'mahmoud.elsayed@example.com',
        'phone' => '01098765432',
        'specialty' => 'Electrical',
        'service_area' => 'Heliopolis, Cairo',
        'experience_years' => 6,
        'bio' => 'Certified electrician for indoor wiring, circuit breakers, lighting installation, and electrical safety.',
        'rating_avg' => 4.8,
        'completed_jobs' => 19,
        'offers_made' => 25,
        'is_verified' => 1,
        'status' => 'active'
    ],
    [
        'id' => 3,
        'full_name' => 'Tarek Mansour',
        'email' => 'tarek.mansour@example.com',
        'phone' => '01123456789',
        'specialty' => 'HVAC & AC Repair',
        'service_area' => 'Zamalek, Downtown, Dokki',
        'experience_years' => 5,
        'bio' => 'HVAC specialist experienced with split AC installation, freon recharges, and annual deep cleaning.',
        'rating_avg' => 4.7,
        'completed_jobs' => 15,
        'offers_made' => 18,
        'is_verified' => 1,
        'status' => 'active'
    ],
    [
        'id' => 4,
        'full_name' => 'Hossam Ibrahim',
        'email' => 'hossam.ibrahim@example.com',
        'phone' => '01234567890',
        'specialty' => 'Carpentry & Furniture',
        'service_area' => 'New Cairo, Tagamoa',
        'experience_years' => 10,
        'bio' => 'Skilled carpenter for doors, locks, cabinet adjustments, and custom wooden fixtures.',
        'rating_avg' => 4.9,
        'completed_jobs' => 28,
        'offers_made' => 34,
        'is_verified' => 1,
        'status' => 'active'
    ],
    [
        'id' => 5,
        'full_name' => 'Karim Adel',
        'email' => 'karim.adel@example.com',
        'phone' => '01512345678',
        'specialty' => 'Appliance Repair',
        'service_area' => 'Maadi, Cairo',
        'experience_years' => 3,
        'bio' => 'Washing machine, refrigerator, and oven inspection and genuine parts replacement.',
        'rating_avg' => 4.5,
        'completed_jobs' => 8,
        'offers_made' => 12,
        'is_verified' => 0,
        'status' => 'active'
    ],
    [
        'id' => 6,
        'full_name' => 'Sameh Fouad',
        'email' => 'sameh.fouad@example.com',
        'phone' => '01055566778',
        'specialty' => 'Painting & Finishing',
        'service_area' => 'Dokki, Mohandessin',
        'experience_years' => 7,
        'bio' => 'Interior and exterior wall painting, waterproofing treatments, and texture finishing.',
        'rating_avg' => 4.6,
        'completed_jobs' => 12,
        'offers_made' => 15,
        'is_verified' => 0,
        'status' => 'suspended'
    ]
];

// Customers list for moderation
$all_customers = [
    [
        'id' => 1,
        'full_name' => 'Sara Ahmed',
        'email' => 'sara.ahmed@example.com',
        'phone' => '01098765432',
        'address' => '15 Road 9, Maadi, Cairo',
        'request_count' => 4,
        'status' => 'active'
    ],
    [
        'id' => 2,
        'full_name' => 'Omar Youssef',
        'email' => 'omar.youssef@example.com',
        'phone' => '01112223344',
        'address' => '22 Abbas El Akkad St, Nasr City',
        'request_count' => 3,
        'status' => 'active'
    ],
    [
        'id' => 3,
        'full_name' => 'Mona Khalil',
        'email' => 'mona.khalil@example.com',
        'phone' => '01233445566',
        'address' => '8 Gezira St, Zamalek',
        'request_count' => 5,
        'status' => 'active'
    ],
    [
        'id' => 4,
        'full_name' => 'Khaled Nabil',
        'email' => 'khaled.nabil@example.com',
        'phone' => '01044556677',
        'address' => '45 El Thawra St, Heliopolis',
        'request_count' => 2,
        'status' => 'active'
    ],
    [
        'id' => 5,
        'full_name' => 'Yasser Mostafa',
        'email' => 'yasser.mostafa@example.com',
        'phone' => '01556677889',
        'address' => '10 El Tahrir St, Dokki',
        'request_count' => 1,
        'status' => 'suspended'
    ]
];

// Recent Service Requests
$recent_requests = [
    [
        'id' => 1,
        'customer_name' => 'Sara Ahmed',
        'customer_phone' => '01098765432',
        'title' => 'Leaking kitchen sink pipe under cabinet',
        'description' => 'Water is dripping from the pipe under my kitchen sink. The leak started yesterday and is getting worse. Need someone to fix it urgently.',
        'district' => 'Nasr City, Cairo',
        'urgency' => 'Today',
        'final_price' => null,
        'category' => 'Plumbing',
        'status' => 'pending',
        'technician_name' => null,
        'offers_count' => 3,
        'cancel_reason' => null,
        'created_at' => date('Y-m-d H:i:s', strtotime('-2 days'))
    ],
    [
        'id' => 2,
        'customer_name' => 'Omar Youssef',
        'customer_phone' => '01112223344',
        'title' => 'AC unit not cooling properly',
        'description' => 'The main AC unit in the living room is running but barely producing cold air. May need refrigerant recharge or filter clean.',
        'district' => 'Zamalek, Cairo',
        'urgency' => 'Within 3 days',
        'final_price' => null,
        'category' => 'HVAC & AC Repair',
        'status' => 'pending',
        'technician_name' => null,
        'offers_count' => 1,
        'cancel_reason' => null,
        'created_at' => date('Y-m-d H:i:s', strtotime('-1 day'))
    ],
    [
        'id' => 3,
        'customer_name' => 'Mona Khalil',
        'customer_phone' => '01233445566',
        'title' => 'Electrical outlet sparking in bedroom',
        'description' => 'One of the wall outlets in my bedroom sparks when I plug in devices. Need immediate inspection.',
        'district' => 'Heliopolis, Cairo',
        'urgency' => 'Emergency',
        'final_price' => 350,
        'category' => 'Electrical',
        'status' => 'accepted',
        'technician_name' => 'Mahmoud ElSayed',
        'offers_count' => 2,
        'cancel_reason' => null,
        'created_at' => date('Y-m-d H:i:s', strtotime('-3 days'))
    ],
    [
        'id' => 4,
        'customer_name' => 'Khaled Nabil',
        'customer_phone' => '01044556677',
        'title' => 'Repaint living room walls',
        'description' => 'Need to repaint living room walls. The current paint is peeling in several areas.',
        'district' => 'Dokki, Giza',
        'urgency' => 'Flexible',
        'final_price' => 1800,
        'category' => 'Painting & Finishing',
        'status' => 'in_progress',
        'technician_name' => 'Sameh Fouad',
        'offers_count' => 4,
        'cancel_reason' => null,
        'created_at' => date('Y-m-d H:i:s', strtotime('-4 days'))
    ],
    [
        'id' => 5,
        'customer_name' => 'Sara Ahmed',
        'customer_phone' => '01098765432',
        'title' => 'Fix jammed front door lock',
        'description' => 'Front apartment door lock cylinder is stuck and hard to turn.',
        'district' => 'Maadi, Cairo',
        'urgency' => 'Today',
        'final_price' => 250,
        'category' => 'Carpentry & Furniture',
        'status' => 'completed',
        'technician_name' => 'Hossam Ibrahim',
        'offers_count' => 2,
        'cancel_reason' => null,
        'created_at' => date('Y-m-d H:i:s', strtotime('-5 days'))
    ],
    [
        'id' => 6,
        'customer_name' => 'Yasser Mostafa',
        'customer_phone' => '01556677889',
        'title' => 'Spam test submission violation',
        'description' => 'Non-service related test text posted repeatedly violating marketplace community standards.',
        'district' => 'Dokki, Giza',
        'urgency' => 'Flexible',
        'final_price' => null,
        'category' => 'Plumbing',
        'status' => 'cancelled',
        'technician_name' => null,
        'offers_count' => 0,
        'cancel_reason' => 'Violation of platform posting terms.',
        'created_at' => date('Y-m-d H:i:s', strtotime('-6 days'))
    ]
];

// Customer Reviews for moderation
$all_reviews = [
    [
        'id' => 1,
        'request_title' => 'Fix jammed front door lock',
        'customer_name' => 'Sara Ahmed',
        'technician_name' => 'Hossam Ibrahim',
        'rating' => 5,
        'comment' => 'Hossam arrived right on time, had all necessary tools, and fixed the lock in less than 30 minutes. Highly recommended!',
        'is_hidden' => 0
    ],
    [
        'id' => 2,
        'request_title' => 'Electrical outlet sparking in bedroom',
        'customer_name' => 'Mona Khalil',
        'technician_name' => 'Mahmoud ElSayed',
        'rating' => 5,
        'comment' => 'Very professional electrician. Explained the issue clearly and fixed the wiring safely. Great job!',
        'is_hidden' => 0
    ],
    [
        'id' => 3,
        'request_title' => 'Water heater maintenance',
        'customer_name' => 'Omar Youssef',
        'technician_name' => 'Ahmed Hassan',
        'rating' => 4,
        'comment' => 'Good service and fixed the heating element quickly. Slightly late arriving due to traffic, but communicated in advance.',
        'is_hidden' => 0
    ],
    [
        'id' => 4,
        'request_title' => 'Suspected fake spam review',
        'customer_name' => 'Khaled Nabil',
        'technician_name' => 'Sameh Fouad',
        'rating' => 1,
        'comment' => 'Inappropriate offensive text flagged by automated language filter.',
        'is_hidden' => 1
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — HomeFix Control Center</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23123B65'><path d='M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z'/></svg>">
</head>
<body class="dashboard-body">

    <!-- Top Navigation Bar -->
    <header class="topbar">
        <div class="topbar-left">
            <a href="../index.php" class="logo">
                <span class="logo-badge-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 3L2 12h3v8h6v-6h2v6h6v-8h3L12 3z"/>
                    </svg>
                </span>
                Home<span>Fix</span>
            </a>
            <span class="portal-badge admin">Super Administration</span>
        </div>
        <div class="topbar-right">
            <a href="signup.php" class="btn btn-outline btn-sm" style="display:inline-flex;align-items:center;gap:6px;" title="Create another administrator account">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                + Register New Admin
            </a>
            <div class="topbar-user">
                <span class="user-avatar" style="background: var(--primary-soft); color: var(--primary);">
                    <?php echo strtoupper(substr($admin_name, 0, 1)); ?>
                </span>
                <div>
                    <div><strong><?php echo htmlspecialchars($admin_name); ?></strong></div>
                    <div style="font-size: 11px; color: var(--text-secondary);">Super Administrator</div>
                </div>
            </div>
            <form method="POST" style="margin:0;">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="logout">
                <button type="submit" class="btn-logout" title="Sign out of admin session">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                    Logout
                </button>
            </form>
        </div>
    </header>

    <!-- Main Dashboard Container -->
    <main class="dashboard-content">

        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div class="welcome-banner-text">
                <h1>Platform Control Center 📊</h1>
                <p>Welcome, <strong><?php echo htmlspecialchars($admin_name); ?></strong>. Verify incoming technicians, manage categories, moderate service requests and reviews, and suspend or reactivate accounts in real time.</p>
            </div>
            <div class="welcome-banner-action" style="display:flex;gap:10px;flex-wrap:wrap;">
                <a href="#technicians-section" class="btn btn-accent" style="white-space:nowrap;">
                    <?php if ($pending_technicians > 0): ?>
                        <span style="background:#DC2626;color:#fff;border-radius:50%;width:18px;height:18px;display:inline-flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;margin-right:4px;"><?php echo $pending_technicians; ?></span>
                    <?php endif; ?>
                    Review Technicians
                </a>
                <a href="../index.php" class="btn btn-outline" style="border-color: rgba(255,255,255,0.4); color: #fff; white-space:nowrap;">
                    Visit Marketplace &rarr;
                </a>
            </div>
        </div>

        <!-- Global Action Alerts -->
        <?php if ($error): ?>
            <div class="alert alert-danger" style="margin-bottom: 20px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success" style="margin-bottom: 20px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                <span><?php echo htmlspecialchars($success); ?></span>
            </div>
        <?php endif; ?>

        <!-- Database Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card purple">
                <div class="stat-header">
                    <span class="stat-label">Registered Customers</span>
                    <div class="stat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg></div>
                </div>
                <div class="stat-number"><?php echo $total_customers; ?></div>
                <span style="font-size: 12px; color: var(--text-secondary);"><?php echo $active_customers; ?> active accounts</span>
            </div>

            <div class="stat-card blue">
                <div class="stat-header">
                    <span class="stat-label">Technicians</span>
                    <div class="stat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg></div>
                </div>
                <div class="stat-number"><?php echo $total_technicians; ?></div>
                <span style="font-size: 12px; color: var(--text-secondary);"><?php echo $verified_technicians; ?> verified · <strong><?php echo $pending_technicians; ?> pending</strong></span>
            </div>

            <div class="stat-card orange">
                <div class="stat-header">
                    <span class="stat-label">Total Requests</span>
                    <div class="stat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg></div>
                </div>
                <div class="stat-number"><?php echo $total_requests; ?></div>
                <span style="font-size: 12px; color: var(--text-secondary);"><?php echo $total_completed; ?> completed · <?php echo $total_cancelled; ?> cancelled</span>
            </div>

            <div class="stat-card red">
                <div class="stat-header">
                    <span class="stat-label">Open / In Progress</span>
                    <div class="stat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg></div>
                </div>
                <div class="stat-number"><?php echo $total_pending; ?> open</div>
                <span style="font-size: 12px; color: var(--text-secondary);"><?php echo $total_accepted; ?> assigned / in progress</span>
            </div>

            <div class="stat-card green">
                <div class="stat-header">
                    <span class="stat-label">Platform Admins</span>
                    <div class="stat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg></div>
                </div>
                <div class="stat-number"><?php echo $total_admins; ?></div>
                <span style="font-size: 12px; color: var(--text-secondary);">Authorized personnel</span>
            </div>
        </div>

        <!-- Section 1: Technician Verification & Management -->
        <section id="technicians-section" style="margin-bottom: 40px;">
            <div class="dashboard-section-header">
                <div>
                    <h2 class="section-title">
                        <span class="title-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg></span>
                        Technician Verification & Account Moderation (<?php echo count($all_technicians); ?>)
                    </h2>
                    <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">Verify credentials to allow offer submissions, view ratings, and suspend or reactivate technician profiles.</p>
                </div>
                <div class="table-filter-bar">
                    <input type="text" id="techFilterInput" class="filter-input" placeholder="Search technicians (name, specialty, phone)..." onkeyup="filterTable('tech-table', this.value)">
                </div>
            </div>

            <div class="data-table-wrapper">
                <table class="data-table" id="tech-table">
                    <thead>
                        <tr>
                            <th style="width:60px;">#ID</th>
                            <th>Technician</th>
                            <th>Specialty & Area</th>
                            <th>Experience & Bio</th>
                            <th>Performance</th>
                            <th>Verification</th>
                            <th>Account Status</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($all_technicians)): ?>
                            <?php foreach ($all_technicians as $t): ?>
                                <tr>
                                    <td class="td-id">#<?php echo $t['id']; ?></td>
                                    <td>
                                        <div style="font-weight:700;color:var(--text-primary);"><?php echo htmlspecialchars($t['full_name']); ?></div>
                                        <div style="font-size:12px;color:var(--text-secondary);"><?php echo htmlspecialchars($t['email']); ?></div>
                                        <div style="font-size:12px;color:var(--secondary);font-weight:600;">📞 <?php echo htmlspecialchars($t['phone']); ?></div>
                                    </td>
                                    <td>
                                        <span class="td-category"><span style="width:8px;height:8px;border-radius:50%;background:var(--accent);"></span> <?php echo htmlspecialchars($t['specialty']); ?></span>
                                        <div style="font-size:12px;color:var(--text-muted);margin-top:4px;">📍 <?php echo htmlspecialchars($t['service_area'] ?: 'All districts'); ?></div>
                                    </td>
                                    <td>
                                        <div style="font-size:13px;font-weight:600;"><?php echo (int)$t['experience_years']; ?> year(s) exp</div>
                                        <?php if ($t['bio']): ?>
                                            <div style="font-size:12px;color:var(--text-secondary);max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?php echo htmlspecialchars($t['bio']); ?>">
                                                "<?php echo htmlspecialchars($t['bio']); ?>"
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="font-weight:700;color:#D97706;">⭐ <?php echo number_format($t['rating_avg'], 1); ?></div>
                                        <div style="font-size:11px;color:var(--text-muted);"><?php echo (int)$t['completed_jobs']; ?> completed · <?php echo (int)$t['offers_made']; ?> offers</div>
                                    </td>
                                    <td>
                                        <?php if ($t['is_verified']): ?>
                                            <span class="badge" style="background:#D1FAE5;color:#065F46;border:1px solid #A7F3D0;">✓ Verified</span>
                                        <?php else: ?>
                                            <span class="badge" style="background:#FEF3C7;color:#92400E;border:1px solid #FDE68A;">⏳ Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($t['status'] === 'active'): ?>
                                            <span class="badge badge-accepted">Active</span>
                                        <?php else: ?>
                                            <span class="badge badge-cancelled" style="background:#FEE2E2;color:#991B1B;">Suspended</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align:right;">
                                        <div style="display:inline-flex;gap:6px;flex-wrap:wrap;justify-content:flex-end;">
                                            <!-- Verify / Revoke -->
                                            <form method="POST" style="margin:0;">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="action" value="verify_technician">
                                                <input type="hidden" name="tech_id" value="<?php echo $t['id']; ?>">
                                                <input type="hidden" name="is_verified" value="<?php echo $t['is_verified'] ? 0 : 1; ?>">
                                                <?php if ($t['is_verified']): ?>
                                                    <button type="submit" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;color:#92400E;border-color:#FDE68A;" title="Revoke verification">Revoke</button>
                                                <?php else: ?>
                                                    <button type="submit" class="btn btn-secondary btn-sm" style="font-size:11px;padding:4px 10px;background:#10B981;border-color:#059669;" title="Approve and verify technician">Verify</button>
                                                <?php endif; ?>
                                            </form>

                                            <!-- Suspend / Reactivate -->
                                            <form method="POST" style="margin:0;" onsubmit="return confirm('Change status for technician #<?php echo $t['id']; ?>?');">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="action" value="toggle_user_status">
                                                <input type="hidden" name="user_type" value="technician">
                                                <input type="hidden" name="user_id" value="<?php echo $t['id']; ?>">
                                                <input type="hidden" name="new_status" value="<?php echo $t['status'] === 'active' ? 'suspended' : 'active'; ?>">
                                                <?php if ($t['status'] === 'active'): ?>
                                                    <button type="submit" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;color:var(--danger);border-color:var(--danger-border);">Suspend</button>
                                                <?php else: ?>
                                                    <button type="submit" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;color:#059669;border-color:#A7F3D0;">Reactivate</button>
                                                <?php endif; ?>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="8" style="text-align:center;padding:24px;color:var(--text-muted);">No technicians registered.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Section 2: Customer Moderation -->
        <section style="margin-bottom: 40px;">
            <div class="dashboard-section-header">
                <div>
                    <h2 class="section-title">
                        <span class="title-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg></span>
                        Customer Account Moderation (<?php echo count($all_customers); ?>)
                    </h2>
                    <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">Search customers, review submission volumes, and suspend or restore accounts.</p>
                </div>
                <div class="table-filter-bar">
                    <input type="text" class="filter-input" placeholder="Search customers..." onkeyup="filterTable('cust-table', this.value)">
                </div>
            </div>

            <div class="data-table-wrapper">
                <table class="data-table" id="cust-table">
                    <thead>
                        <tr>
                            <th style="width:60px;">#ID</th>
                            <th>Customer Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Registered Address</th>
                            <th>Total Requests</th>
                            <th>Account Status</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($all_customers)): ?>
                            <?php foreach ($all_customers as $c): ?>
                                <tr>
                                    <td class="td-id">#<?php echo $c['id']; ?></td>
                                    <td style="font-weight:700;color:var(--text-primary);"><?php echo htmlspecialchars($c['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($c['email']); ?></td>
                                    <td>📞 <?php echo htmlspecialchars($c['phone']); ?></td>
                                    <td>📍 <?php echo htmlspecialchars($c['address']); ?></td>
                                    <td><strong><?php echo (int)$c['request_count']; ?></strong> submissions</td>
                                    <td>
                                        <?php if ($c['status'] === 'active'): ?>
                                            <span class="badge badge-accepted">Active</span>
                                        <?php else: ?>
                                            <span class="badge badge-cancelled" style="background:#FEE2E2;color:#991B1B;">Suspended</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align:right;">
                                        <form method="POST" style="margin:0;" onsubmit="return confirm('Change status for customer #<?php echo $c['id']; ?>?');">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="toggle_user_status">
                                            <input type="hidden" name="user_type" value="customer">
                                            <input type="hidden" name="user_id" value="<?php echo $c['id']; ?>">
                                            <input type="hidden" name="new_status" value="<?php echo $c['status'] === 'active' ? 'suspended' : 'active'; ?>">
                                            <?php if ($c['status'] === 'active'): ?>
                                                <button type="submit" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;color:var(--danger);border-color:var(--danger-border);">Suspend</button>
                                            <?php else: ?>
                                                <button type="submit" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;color:#059669;border-color:#A7F3D0;">Reactivate</button>
                                            <?php endif; ?>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="8" style="text-align:center;padding:24px;color:var(--text-muted);">No customers registered.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Section 3: Categories & Trade Coverage -->
        <section style="margin-bottom: 40px;">
            <div class="dashboard-section-header">
                <div>
                    <h2 class="section-title">
                        <span class="title-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg></span>
                        Service Categories & Technician Supply (<?php echo count($all_categories); ?>)
                    </h2>
                    <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">Add new categories, rename existing services, and toggle category visibility across the platform.</p>
                </div>
            </div>

            <!-- Add Category Inline Form -->
            <div class="dashboard-form-card" style="margin-bottom: 18px; padding: 18px 22px;">
                <form method="POST" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;margin:0;">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="add_category">
                    <div style="flex:1;min-width:240px;">
                        <label class="form-label" style="font-size:13px;">Add New Category</label>
                        <input type="text" name="cat_name" class="form-control" placeholder="e.g. Appliance Repair, Locksmith..." required maxlength="100">
                    </div>
                    <button type="submit" class="btn btn-secondary" style="font-size:13px;padding:9px 18px;">+ Add Category</button>
                </form>
            </div>

            <div class="data-table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width:60px;">#ID</th>
                            <th>Category Name</th>
                            <th>Supply / Coverage</th>
                            <th>Verified Pros</th>
                            <th>Status</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_categories as $cat): ?>
                            <tr>
                                <td class="td-id">#<?php echo $cat['id']; ?></td>
                                <td>
                                    <strong style="font-size:15px;color:var(--text-primary);"><?php echo htmlspecialchars($cat['name']); ?></strong>
                                </td>
                                <td>
                                    <span style="font-size:15px;font-weight:700;color:var(--primary);"><?php echo (int)$cat['tech_count']; ?></span>
                                    <span style="font-size:12px;color:var(--text-secondary);">registered</span>
                                    <?php if ($cat['tech_count'] >= 3): ?>
                                        <span class="badge badge-completed" style="margin-left:8px;">High Supply</span>
                                    <?php elseif ($cat['tech_count'] >= 1): ?>
                                        <span class="badge badge-accepted" style="margin-left:8px;">Active</span>
                                    <?php else: ?>
                                        <span class="badge badge-pending" style="margin-left:8px;">Needs Recruiting</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong style="color:#059669;"><?php echo (int)$cat['verified_count']; ?></strong> verified
                                </td>
                                <td>
                                    <?php if ($cat['is_active']): ?>
                                        <span class="badge" style="background:#D1FAE5;color:#065F46;">Active</span>
                                    <?php else: ?>
                                        <span class="badge" style="background:#F3F4F6;color:#6B7280;">Disabled</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align:right;">
                                    <div style="display:inline-flex;gap:8px;align-items:center;">
                                        <!-- Inline Rename button triggering prompt -->
                                        <button type="button" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;" onclick="renameCategory(<?php echo $cat['id']; ?>, '<?php echo addslashes($cat['name']); ?>')">Rename</button>

                                        <!-- Toggle Active / Disabled -->
                                        <form method="POST" style="margin:0;">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="toggle_category">
                                            <input type="hidden" name="cat_id" value="<?php echo $cat['id']; ?>">
                                            <input type="hidden" name="is_active" value="<?php echo $cat['is_active'] ? 0 : 1; ?>">
                                            <button type="submit" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;<?php echo $cat['is_active'] ? 'color:var(--danger);border-color:var(--danger-border);' : 'color:#059669;border-color:#A7F3D0;'; ?>">
                                                <?php echo $cat['is_active'] ? 'Disable' : 'Enable'; ?>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Section 4: Service Requests Moderation & Search -->
        <section style="margin-bottom: 40px;">
            <div class="dashboard-section-header">
                <div>
                    <h2 class="section-title">
                        <span class="title-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg></span>
                        Service Requests Monitoring & Cancellation (Latest 30)
                    </h2>
                    <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">Monitor open and active jobs. Cancel fraudulent or policy-violating requests with an audited cancellation reason.</p>
                </div>
                <div class="table-filter-bar">
                    <input type="text" class="filter-input" placeholder="Search requests..." onkeyup="filterTable('admin-requests-table', this.value)">
                </div>
            </div>

            <div class="data-table-wrapper">
                <table class="data-table" id="admin-requests-table">
                    <thead>
                        <tr>
                            <th style="width: 60px;">#ID</th>
                            <th>Customer</th>
                            <th>Problem & District</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Assigned Tech</th>
                            <th>Date</th>
                            <th style="text-align:right;">Admin Control</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recent_requests)): ?>
                            <?php foreach ($recent_requests as $row): ?>
                                <tr>
                                    <td class="td-id">#<?php echo $row["id"]; ?></td>
                                    <td>
                                        <div style="font-weight: 700; color: var(--text-primary);"><?php echo htmlspecialchars($row["customer_name"]); ?></div>
                                        <div style="font-size: 12px; color: var(--text-secondary);">📞 <?php echo htmlspecialchars($row["customer_phone"]); ?></div>
                                    </td>
                                    <td class="td-title">
                                        <div style="font-weight: 600; color: var(--text-primary);"><?php echo htmlspecialchars($row["title"]); ?></div>
                                        <div style="font-size: 12px; color: var(--text-secondary); max-width: 240px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                            <?php echo htmlspecialchars($row["description"]); ?>
                                        </div>
                                        <div style="font-size: 11px; color: var(--text-muted); margin-top: 2px;">
                                            📍 <?php echo htmlspecialchars($row['district'] ?: 'Cairo'); ?> · Urgency: <?php echo htmlspecialchars($row['urgency']); ?>
                                            <?php if ($row['final_price']): ?> · 💵 <?php echo number_format($row['final_price']); ?> EGP<?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="td-category"><span style="width: 8px; height: 8px; border-radius: 50%; background: var(--secondary);"></span> <?php echo htmlspecialchars($row["category"]); ?></span>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo status_badge_class($row["status"]); ?>">
                                            <?php echo status_display_label($row["status"]); ?>
                                        </span>
                                        <?php if ($row['status'] === 'cancelled' && $row['cancel_reason']): ?>
                                            <div style="font-size:11px;color:var(--danger);margin-top:2px;" title="<?php echo htmlspecialchars($row['cancel_reason']); ?>">
                                                Reason: <?php echo htmlspecialchars(substr($row['cancel_reason'], 0, 25)); ?>...
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($row["technician_name"]): ?>
                                            <div style="font-weight: 600; color: var(--text-primary); font-size: 13px;">
                                                🔧 <?php echo htmlspecialchars($row["technician_name"]); ?>
                                            </div>
                                        <?php else: ?>
                                            <span style="color: var(--text-muted); font-size: 12px;">— Unassigned (<?php echo (int)$row['offers_count']; ?> offers) —</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="color: var(--text-secondary); font-size: 12px;">
                                        <?php echo date("M d, Y", strtotime($row["created_at"])); ?>
                                    </td>
                                    <td style="text-align:right;">
                                        <?php if ($row['status'] !== 'cancelled' && $row['status'] !== 'completed'): ?>
                                            <button type="button" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;color:var(--danger);border-color:var(--danger-border);" onclick="cancelRequestAdmin(<?php echo $row['id']; ?>, '<?php echo addslashes($row['title']); ?>')">
                                                Cancel Job
                                            </button>
                                        <?php else: ?>
                                            <span style="font-size:12px;color:var(--text-muted);">Locked</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="8" style="text-align:center;padding:24px;color:var(--text-muted);">No service requests recorded.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Section 5: Review Moderation -->
        <section style="margin-bottom: 40px;">
            <div class="dashboard-section-header">
                <div>
                    <h2 class="section-title">
                        <span class="title-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path></svg></span>
                        Customer Reviews & Moderation (<?php echo count($all_reviews); ?>)
                    </h2>
                    <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">Monitor ratings submitted by customers. Hide abusive or spam comments without breaking rating aggregates.</p>
                </div>
            </div>

            <?php if (empty($all_reviews)): ?>
                <div class="dashboard-form-card" style="padding: 24px; text-align: center; color: var(--text-muted); font-size: 14px;">
                    No customer reviews submitted yet.
                </div>
            <?php else: ?>
                <div class="data-table-wrapper">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th style="width:60px;">#ID</th>
                                <th>Job Title</th>
                                <th>Customer</th>
                                <th>Technician</th>
                                <th>Rating</th>
                                <th>Comment</th>
                                <th>Visibility</th>
                                <th style="text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($all_reviews as $rev): ?>
                                <tr>
                                    <td class="td-id">#<?php echo $rev['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($rev['request_title']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($rev['customer_name']); ?></td>
                                    <td>🔧 <?php echo htmlspecialchars($rev['technician_name']); ?></td>
                                    <td>
                                        <span style="color:#D97706;font-weight:700;">
                                            <?php echo str_repeat('★', (int)$rev['rating']) . str_repeat('☆', 5 - (int)$rev['rating']); ?>
                                            (<?php echo (int)$rev['rating']; ?>)
                                        </span>
                                    </td>
                                    <td style="max-width:300px;font-size:13px;">
                                        "<?php echo htmlspecialchars($rev['comment'] ?: 'No comment written'); ?>"
                                    </td>
                                    <td>
                                        <?php if ($rev['is_hidden']): ?>
                                            <span class="badge" style="background:#FEE2E2;color:#991B1B;">Hidden</span>
                                        <?php else: ?>
                                            <span class="badge" style="background:#D1FAE5;color:#065F46;">Visible</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align:right;">
                                        <form method="POST" style="margin:0;">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="toggle_review_hidden">
                                            <input type="hidden" name="review_id" value="<?php echo $rev['id']; ?>">
                                            <input type="hidden" name="is_hidden" value="<?php echo $rev['is_hidden'] ? 0 : 1; ?>">
                                            <button type="submit" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;<?php echo $rev['is_hidden'] ? 'color:#059669;border-color:#A7F3D0;' : 'color:var(--danger);border-color:var(--danger-border);'; ?>">
                                                <?php echo $rev['is_hidden'] ? 'Unhide' : 'Hide Review'; ?>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

    </main>

    <!-- Hidden form for renaming category -->
    <form id="renameCatForm" method="POST" style="display:none;">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="rename_category">
        <input type="hidden" id="renameCatId" name="cat_id" value="">
        <input type="hidden" id="renameCatName" name="new_name" value="">
    </form>

    <!-- Hidden form for admin cancelling request -->
    <form id="cancelReqForm" method="POST" style="display:none;">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="cancel_request">
        <input type="hidden" id="cancelReqId" name="request_id" value="">
        <input type="hidden" id="cancelReqReason" name="cancel_reason" value="">
    </form>

    <script>
        function filterTable(tableId, query) {
            query = query.toLowerCase();
            const rows = document.querySelectorAll('#' + tableId + ' tbody tr');
            rows.forEach(row => {
                if (row.cells.length <= 1) return;
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(query) ? '' : 'none';
            });
        }

        function renameCategory(id, currentName) {
            const newName = prompt('Enter new name for category:', currentName);
            if (newName && newName.trim() !== '' && newName.trim() !== currentName) {
                document.getElementById('renameCatId').value = id;
                document.getElementById('renameCatName').value = newName.trim();
                document.getElementById('renameCatForm').submit();
            }
        }

        function cancelRequestAdmin(id, title) {
            const reason = prompt('Enter cancellation reason for request #' + id + ' ("' + title + '"):', 'Cancelled by administrator for platform policy compliance.');
            if (reason !== null && reason.trim() !== '') {
                document.getElementById('cancelReqId').value = id;
                document.getElementById('cancelReqReason').value = reason.trim();
                document.getElementById('cancelReqForm').submit();
            }
        }
    </script>
</body>
</html>
