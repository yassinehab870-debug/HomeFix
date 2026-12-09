<?php
session_start();
include("../config/database.php");
include("../config/security.php");

// Protect this page - only logged-in technicians can access
if (!isset($_SESSION["technician_id"])) {
    header("Location: login.php");
    exit();
}

$technician_id = (int)$_SESSION["technician_id"];

// Fetch technician profile details (keep DB read for logged-in user info)
$tech_stmt = $conn->prepare("SELECT id, full_name, email, phone, specialty, service_area, experience_years, bio, is_verified, rating_avg, status FROM technicians WHERE id = ?");
$tech_stmt->bind_param('i', $technician_id);
$tech_stmt->execute();
$tech = $tech_stmt->get_result()->fetch_assoc();
$tech_stmt->close();

if (!$tech) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Check suspension
if ($tech['status'] === 'suspended') {
    session_destroy();
    header("Location: login.php?error=" . urlencode("Your account has been suspended. Please contact administrator support."));
    exit();
}

$technician_name = $tech['full_name'];
$tech_specialty = $tech['specialty'];
$is_verified = (int)$tech['is_verified'];
$rating_avg = (float)$tech['rating_avg'];

// Handle POST actions
if ($_SERVER["REQUEST_METHOD"] == "POST" && csrf_verify()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'logout') {
        session_destroy();
        header("Location: login.php");
        exit();
    }
}

// --- Mock Data for Phase 1 Prototype ---
$available_requests = [
    ['id' => 1, 'category' => $tech_specialty, 'title' => 'Leaking kitchen sink pipe under cabinet', 'description' => 'Water is dripping from the pipe under my kitchen sink. The leak started yesterday and is getting worse. Need someone to fix it urgently.', 'district' => 'Nasr City, Cairo', 'urgency' => 'Today', 'preferred_time' => 'Morning', 'budget_egp' => 500, 'created_at' => date('Y-m-d H:i:s', strtotime('-2 days')), 'offers_count' => 2],
    ['id' => 6, 'category' => $tech_specialty, 'title' => 'Bathroom faucet replacement needed', 'description' => 'The hot water faucet in the main bathroom is completely seized and needs replacement. Standard single-handle type.', 'district' => 'Heliopolis, Cairo', 'urgency' => 'Within 3 days', 'preferred_time' => 'Afternoon 2-5pm', 'budget_egp' => 350, 'created_at' => date('Y-m-d H:i:s', strtotime('-1 day')), 'offers_count' => 0],
    ['id' => 9, 'category' => $tech_specialty, 'title' => 'Water heater not producing hot water', 'description' => 'Electric water heater turns on but water stays lukewarm at best. Unit is about 3 years old. May need element replacement.', 'district' => 'Zamalek, Cairo', 'urgency' => 'Flexible', 'preferred_time' => 'Any time', 'budget_egp' => 600, 'created_at' => date('Y-m-d H:i:s', strtotime('-3 hours')), 'offers_count' => 1],
];

$active_jobs = [
    ['id' => 3, 'category' => $tech_specialty, 'title' => 'Clogged drain in guest bathroom', 'description' => 'The drain in our guest bathroom is completely clogged. Water backs up when using the shower. Tried chemical drain cleaner without success.',
     'status' => 'accepted', 'urgency' => 'Today', 'district' => 'Maadi, Cairo',
     'customer_name' => 'Sara Ahmed', 'customer_phone' => '01098765432', 'customer_address' => '15 Road 9, Maadi',
     'location_details' => 'Building 15, Floor 3, Apt 301', 'final_price' => 300, 'includes_materials' => 1],
    ['id' => 7, 'category' => $tech_specialty, 'title' => 'Kitchen sink drain slow', 'description' => 'Kitchen sink is draining very slowly. Suspect grease buildup in the pipes. Need professional snaking and cleaning.',
     'status' => 'in_progress', 'urgency' => 'Flexible', 'district' => 'Dokki, Cairo',
     'customer_name' => 'Mohamed Khalil', 'customer_phone' => '01234567890', 'customer_address' => '8 Tahrir St, Dokki',
     'location_details' => 'Villa entrance, ground floor kitchen', 'final_price' => 250, 'includes_materials' => 0],
];

$history_jobs = [
    ['id' => 5, 'title' => 'Fix broken pipe joint in ceiling', 'category' => $tech_specialty, 'customer_name' => 'Nadia ElSayed', 'customer_phone' => '01112233445', 'customer_address' => 'Heliopolis', 'district' => 'Heliopolis, Cairo', 'final_price' => 450, 'completed_at' => date('Y-m-d', strtotime('-5 days')), 'updated_at' => date('Y-m-d', strtotime('-5 days')), 'rating' => 5, 'review_comment' => 'Excellent work! Fixed the pipe quickly and cleaned up after. Highly recommended.', 'is_hidden' => 0],
    ['id' => 2, 'title' => 'Toilet flush mechanism repair', 'category' => $tech_specialty, 'customer_name' => 'Hassan Ibrahim', 'customer_phone' => '01099887766', 'customer_address' => 'Zamalek', 'district' => 'Zamalek, Cairo', 'final_price' => 200, 'completed_at' => date('Y-m-d', strtotime('-12 days')), 'updated_at' => date('Y-m-d', strtotime('-12 days')), 'rating' => 4, 'review_comment' => 'Good service, arrived on time. Price was fair.', 'is_hidden' => 0],
];

$completed_count = count($history_jobs);
$active_offers_count = 1;
$notif_count = 1;

$other_requests = [
    ['id' => 10, 'category' => 'Electrical', 'title' => 'Install new ceiling fan in bedroom', 'district' => 'Nasr City, Cairo', 'urgency' => 'Flexible', 'budget_egp' => 400, 'created_at' => date('Y-m-d H:i:s', strtotime('-1 day'))],
    ['id' => 11, 'category' => 'Painting', 'title' => 'Repaint exterior gate and fence', 'district' => 'Maadi, Cairo', 'urgency' => 'Within 3 days', 'budget_egp' => 1200, 'created_at' => date('Y-m-d H:i:s', strtotime('-6 hours'))],
    ['id' => 12, 'category' => 'HVAC', 'title' => 'AC compressor making loud noise', 'district' => 'Heliopolis, Cairo', 'urgency' => 'Today', 'budget_egp' => 700, 'created_at' => date('Y-m-d H:i:s', strtotime('-2 hours'))],
];

$mock_notifications = [
    ['id' => 1, 'message' => 'New ' . $tech_specialty . ' request: "Leaking kitchen sink pipe under cabinet"', 'is_read' => 0, 'created_at' => date('Y-m-d H:i:s', strtotime('-2 hours'))],
    ['id' => 2, 'message' => 'Your offer was accepted! You have been assigned a new job.', 'is_read' => 1, 'created_at' => date('Y-m-d H:i:s', strtotime('-1 day'))],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Technician Dashboard — HomeFix</title>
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
            <span class="portal-badge technician">Technician Portal</span>
        </div>
        <div class="topbar-right">
            <!-- Notifications -->
            <div style="position:relative;" id="notifWrapper">
                <button type="button" onclick="toggleNotifications()" style="background:none;border:1px solid var(--border-color);border-radius:8px;padding:7px 10px;cursor:pointer;position:relative;display:flex;align-items:center;gap:4px;font-size:13px;color:var(--text-secondary);">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                    <?php if ($notif_count > 0): ?><span style="background:var(--danger);color:#fff;border-radius:50%;width:18px;height:18px;font-size:11px;display:flex;align-items:center;justify-content:center;font-weight:700;"><?php echo $notif_count; ?></span><?php endif; ?>
                </button>
                <div id="notifDropdown" style="display:none;position:absolute;right:0;top:42px;width:340px;max-height:400px;overflow-y:auto;background:var(--bg-surface);border:1px solid var(--border-color);border-radius:12px;box-shadow:var(--shadow-md);z-index:999;padding:8px 0;">
                    <div style="padding:10px 16px;font-weight:700;font-size:14px;border-bottom:1px solid var(--border-color);">Notifications</div>
                    <?php foreach ($mock_notifications as $n): ?>
                        <div style="padding:10px 16px;border-bottom:1px solid var(--border-color);font-size:13px;<?php echo $n['is_read'] ? '' : 'background:var(--accent-soft);'; ?>">
                            <div style="color:var(--text-primary);"><?php echo htmlspecialchars($n['message']); ?></div>
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:4px;">
                                <span style="font-size:11px;color:var(--text-muted);"><?php echo date('M d, g:ia', strtotime($n['created_at'])); ?></span>
                                <?php if (!$n['is_read']): ?>
                                    <button type="button" onclick="this.closest('div[style*=accent-soft]').style.background='';this.remove();" style="background:none;border:none;color:var(--secondary);font-size:11px;cursor:pointer;font-weight:600;">Mark read</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="topbar-user">
                <span class="user-avatar" style="background:var(--accent-soft);color:var(--accent-hover);"><?php echo strtoupper(substr($technician_name, 0, 1)); ?></span>
                <span>Welcome, <strong><?php echo htmlspecialchars($technician_name); ?></strong></span>
            </div>
            <form method="POST" style="margin:0;"><?php echo csrf_field(); ?><input type="hidden" name="action" value="logout"><button type="submit" class="btn-logout" title="Sign out of your account">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                Logout
            </button></form>
        </div>
    </header>

    <!-- Main Dashboard Container -->
    <main class="dashboard-content">

        <!-- Account Verification Warning Banner -->
        <?php if ($is_verified === 0): ?>
            <div class="alert alert-warning" style="margin-bottom: 24px; padding: 16px 20px; border-left: 4px solid var(--accent); background: #FFFBEB; border: 1px solid #FDE68A; border-radius: 10px; display: flex; align-items: flex-start; gap: 14px;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#D97706" stroke-width="2" style="flex-shrink:0; margin-top:2px;">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <div>
                    <strong style="color: #92400E; font-size: 15px; display:block; margin-bottom: 4px;">Account Pending Administrator Verification</strong>
                    <p style="color: #B45309; font-size: 13px; line-height: 1.5; margin:0;">
                        Welcome to HomeFix! Your profile credentials and specialty are currently under administrative review. You can browse open requests in <strong><?php echo htmlspecialchars($tech_specialty); ?></strong>, but submitting price offers is locked until an administrator approves your account.
                    </p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div class="welcome-banner-text">
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;flex-wrap:wrap;">
                    <h1 style="margin:0;">Technician Workspace — <?php echo htmlspecialchars($technician_name); ?></h1>
                    <?php if ($is_verified === 1): ?>
                        <span style="background:#D1FAE5;color:#065F46;font-size:12px;font-weight:700;padding:3px 10px;border-radius:12px;display:inline-flex;align-items:center;gap:4px;">
                            ✓ Verified Pro
                        </span>
                    <?php else: ?>
                        <span style="background:#FEF3C7;color:#92400E;font-size:12px;font-weight:700;padding:3px 10px;border-radius:12px;">
                            ⏳ Verification Pending
                        </span>
                    <?php endif; ?>
                </div>
                <p>
                    Specialty: <strong><?php echo htmlspecialchars($tech_specialty); ?></strong>
                    <?php if (!empty($tech['service_area'])): ?> · Service Area: <strong><?php echo htmlspecialchars($tech['service_area']); ?></strong><?php endif; ?>
                    <?php if (!empty($tech['experience_years'])): ?> · Experience: <strong><?php echo (int)$tech['experience_years']; ?> years</strong><?php endif; ?>
                    · Rating: <strong>⭐ <?php echo number_format($rating_avg, 1); ?> / 5.0</strong> (<?php echo $completed_count; ?> jobs)
                </p>
            </div>
            <div class="welcome-banner-action">
                <a href="#available-jobs" class="btn btn-accent" style="white-space:nowrap;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    Browse Open Requests
                </a>
            </div>
        </div>

        <!-- Key Metrics Grid -->
        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="stat-header">
                    <span class="stat-label">Open in <?php echo htmlspecialchars($tech_specialty); ?></span>
                    <div class="stat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg></div>
                </div>
                <div class="stat-number"><?php echo count($available_requests); ?></div>
                <span style="font-size: 12px; color: var(--text-secondary);">Awaiting technician offers</span>
            </div>

            <div class="stat-card orange">
                <div class="stat-header">
                    <span class="stat-label">My Active Offers</span>
                    <div class="stat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg></div>
                </div>
                <div class="stat-number"><?php echo $active_offers_count; ?></div>
                <span style="font-size: 12px; color: var(--text-secondary);">Pending customer decision</span>
            </div>

            <div class="stat-card navy">
                <div class="stat-header">
                    <span class="stat-label">My Assigned Jobs</span>
                    <div class="stat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg></div>
                </div>
                <div class="stat-number"><?php echo count($active_jobs); ?></div>
                <span style="font-size: 12px; color: var(--text-secondary);">In progress or scheduled</span>
            </div>

            <div class="stat-card green">
                <div class="stat-header">
                    <span class="stat-label">Completed Jobs</span>
                    <div class="stat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg></div>
                </div>
                <div class="stat-number"><?php echo $completed_count; ?></div>
                <span style="font-size: 12px; color: var(--text-secondary);">Avg Rating: ⭐ <?php echo number_format($rating_avg, 1); ?></span>
            </div>
        </div>

        <!-- Section 1: Active Assigned Jobs -->
        <section style="margin-bottom: 36px;">
            <div class="dashboard-section-header">
                <div>
                    <h2 class="section-title">
                        <span class="title-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg></span>
                        My Assigned Jobs (<?php echo count($active_jobs); ?>)
                    </h2>
                    <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">Jobs awarded to you. Contact the customer directly, start the job, and mark completed when done.</p>
                </div>
            </div>

            <?php foreach ($active_jobs as $job): ?>
                <div class="dashboard-form-card" style="margin-bottom: 20px; padding: 22px 26px; border-left: 4px solid <?php echo $job['status'] === 'in_progress' ? 'var(--secondary)' : 'var(--accent)'; ?>;">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px; margin-bottom:14px;">
                        <div>
                            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                <span class="td-id">#<?php echo $job['id']; ?></span>
                                <span class="badge badge-<?php echo status_badge_class($job['status']); ?>">
                                    <?php echo status_display_label($job['status']); ?>
                                </span>
                                <span class="td-category"><span style="width:8px;height:8px;border-radius:50%;background:var(--accent);"></span> <?php echo htmlspecialchars($job['category']); ?></span>
                                <?php if ($job['urgency'] === 'Emergency'): ?>
                                    <span style="color:var(--danger);font-size:12px;font-weight:700;">🚨 Emergency</span>
                                <?php endif; ?>
                            </div>
                            <h3 style="font-size: 17px; font-weight: 700; margin: 8px 0 4px 0; color: var(--text-primary);">
                                <?php echo htmlspecialchars($job['title']); ?>
                            </h3>
                            <p style="font-size: 13px; color: var(--text-secondary); margin: 0; max-width: 700px; line-height: 1.5;">
                                <?php echo nl2br(htmlspecialchars($job['description'])); ?>
                            </p>
                        </div>

                        <!-- Action Buttons -->
                        <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                            <?php if ($job['status'] === 'accepted'): ?>
                                <button type="button" onclick="simulateStartJob(<?php echo $job['id']; ?>)" class="btn btn-secondary" style="font-size: 13px; padding: 8px 18px; display:inline-flex; align-items:center; gap:6px;">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
                                    Start Job
                                </button>
                            <?php elseif ($job['status'] === 'in_progress'): ?>
                                <button type="button" onclick="simulateCompleteJob(<?php echo $job['id']; ?>, <?php echo $job['final_price']; ?>)" class="btn btn-accent" style="font-size: 13px; padding: 8px 18px; display:inline-flex; align-items:center; gap:6px; background:#10B981; border-color:#059669;">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                                    Mark Completed (Cash Collected)
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Customer Contact Card -->
                    <div style="background: var(--bg-surface-alt); border: 1px solid var(--border-color); border-radius: 10px; padding: 14px 18px; margin-top: 14px; display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; font-size: 13px;">
                        <div>
                            <span style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: var(--text-muted); display:block; margin-bottom: 2px;">Customer Name</span>
                            <strong style="color: var(--text-primary); font-size: 14px;"><?php echo htmlspecialchars($job['customer_name']); ?></strong>
                        </div>
                        <div>
                            <span style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: var(--text-muted); display:block; margin-bottom: 2px;">Phone Number</span>
                            <a href="tel:<?php echo htmlspecialchars($job['customer_phone']); ?>" style="color: var(--secondary); font-weight: 700; font-size: 14px; text-decoration:none;">
                                📞 <?php echo htmlspecialchars($job['customer_phone']); ?>
                            </a>
                        </div>
                        <div>
                            <span style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: var(--text-muted); display:block; margin-bottom: 2px;">Exact Address</span>
                            <span style="color: var(--text-primary);">
                                📍 <?php echo htmlspecialchars($job['location_details'] ?: $job['customer_address']); ?>
                                <?php if ($job['district']): ?> (<?php echo htmlspecialchars($job['district']); ?>)<?php endif; ?>
                            </span>
                        </div>
                        <div>
                            <span style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: var(--text-muted); display:block; margin-bottom: 2px;">Agreed Price & Payment</span>
                            <strong style="color: #059669; font-size: 14px;">
                                💵 <?php echo number_format($job['final_price']); ?> EGP (Cash)
                            </strong>
                            <?php if ($job['includes_materials']): ?>
                                <span style="font-size: 11px; color: var(--text-muted); display:block;">Includes materials</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>

        <!-- Section 2: Available Jobs in My Specialty -->
        <section id="available-jobs" style="margin-bottom: 36px;">
            <div class="dashboard-section-header">
                <div>
                    <h2 class="section-title">
                        <span class="title-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg></span>
                        Available Requests in <?php echo htmlspecialchars($tech_specialty); ?> (<?php echo count($available_requests); ?>)
                    </h2>
                    <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">
                        Open repair requests posted by customers in your specialty. Negotiate a price &amp; time, or accept their budget directly.
                    </p>
                </div>
            </div>

            <?php foreach ($available_requests as $req): ?>
                <div class="dashboard-form-card" style="margin-bottom: 20px; padding: 22px 26px;">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px; margin-bottom:12px;">
                        <div>
                            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                <span class="td-id">#<?php echo $req['id']; ?></span>
                                <span class="badge badge-pending">Open</span>
                                <span class="td-category"><span style="width:8px;height:8px;border-radius:50%;background:var(--secondary);"></span> <?php echo htmlspecialchars($req['category']); ?></span>
                                <?php if ($req['urgency'] === 'Emergency'): ?>
                                    <span style="color:var(--danger);font-size:12px;font-weight:700;">🚨 Emergency</span>
                                <?php elseif ($req['urgency'] === 'Today'): ?>
                                    <span style="color:var(--accent);font-size:12px;font-weight:700;">⚡ Today</span>
                                <?php endif; ?>
                            </div>
                            <h3 style="font-size: 17px; font-weight: 700; margin: 8px 0 4px 0; color: var(--text-primary);">
                                <?php echo htmlspecialchars($req['title']); ?>
                            </h3>
                            <p style="font-size: 13px; color: var(--text-secondary); margin: 0; max-width: 700px; line-height: 1.5;">
                                <?php echo nl2br(htmlspecialchars($req['description'])); ?>
                            </p>
                            <div style="font-size: 12px; color: var(--text-muted); margin-top: 8px; display:flex; gap:14px; flex-wrap:wrap;">
                                <span>📍 <strong><?php echo htmlspecialchars($req['district'] ?: 'General Area'); ?></strong></span>
                                <span>⏱ Preferred: <?php echo htmlspecialchars($req['preferred_time'] ?: 'Flexible'); ?></span>
                                <?php if ($req['budget_egp']): ?>
                                    <span>💰 Budget: <strong><?php echo number_format($req['budget_egp']); ?> EGP</strong></span>
                                <?php endif; ?>
                                <span>📋 <?php echo (int)$req['offers_count']; ?> offer(s) received</span>
                                <span>📅 <?php echo date("M d, Y", strtotime($req['created_at'])); ?></span>
                            </div>
                        </div>

                        <!-- Two-button action group -->
                        <div style="display:flex; gap:10px; flex-wrap:wrap;">
                            <button type="button"
                                id="btn-negotiate-<?php echo $req['id']; ?>"
                                class="btn btn-secondary btn-sm"
                                onclick="toggleNegotiatePanel(<?php echo $req['id']; ?>)"
                                <?php echo $is_verified !== 1 ? 'disabled title="Verification required"' : ''; ?>
                                style="display:inline-flex;align-items:center;gap:6px;">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                                Negotiate
                            </button>
                            <button type="button"
                                id="btn-accept-<?php echo $req['id']; ?>"
                                class="btn btn-sm"
                                onclick="toggleAcceptPanel(<?php echo $req['id']; ?>)"
                                <?php echo $is_verified !== 1 ? 'disabled title="Verification required"' : ''; ?>
                                style="display:inline-flex;align-items:center;gap:6px;background:#10B981;border:1px solid #059669;color:#fff;padding:8px 18px;border-radius:8px;font-weight:600;font-size:13px;cursor:pointer;">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                Accept Offer
                            </button>
                        </div>
                    </div>

                    <!-- Panel 1: Negotiate — price & time inputs -->
                    <div id="negotiate-panel-<?php echo $req['id']; ?>" style="display:none; margin-top: 16px; padding: 18px 20px; background: var(--bg-surface-alt); border: 1px solid var(--border-color); border-radius: 10px;">
                        <h4 style="font-size: 15px; font-weight: 700; margin: 0 0 4px 0; color: var(--text-primary);">💬 Negotiate on Request #<?php echo $req['id']; ?></h4>
                        <p style="font-size:13px;color:var(--text-secondary);margin:0 0 14px 0;">Propose your own price and time. The customer will review and can accept or counter-offer.</p>
                        <div class="form-grid-2">
                            <div class="form-group">
                                <label class="form-label">Your Proposed Price (EGP) <span class="required">*</span></label>
                                <input type="number" id="neg-price-<?php echo $req['id']; ?>" class="form-control" placeholder="e.g. 350" min="1" max="100000" step="1">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Your Proposed Time / Arrival <span class="required">*</span></label>
                                <input type="text" id="neg-eta-<?php echo $req['id']; ?>" class="form-control" placeholder="e.g. Tomorrow morning, ~2 hrs" maxlength="100">
                            </div>
                        </div>
                        <div class="form-group" style="margin-top: 8px;">
                            <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer;color:var(--text-primary);">
                                <input type="checkbox" id="neg-materials-<?php echo $req['id']; ?>">
                                Price includes spare parts &amp; materials
                            </label>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Message to Customer <small style="color:var(--text-muted);">(optional, max 300 chars)</small></label>
                            <textarea id="neg-note-<?php echo $req['id']; ?>" class="form-control" placeholder="Explain your pricing, approach, or warranty..." maxlength="300" style="min-height:70px;"></textarea>
                        </div>
                        <div style="display:flex; justify-content:flex-end; gap:10px; margin-top: 14px;">
                            <button type="button" class="btn btn-outline btn-sm" onclick="closeAllPanels(<?php echo $req['id']; ?>)">Cancel</button>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="simulateSendNegotiation(<?php echo $req['id']; ?>)" style="display:inline-flex;align-items:center;gap:6px;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                                Send Negotiation to Customer
                            </button>
                        </div>
                    </div>

                    <!-- Panel 2: Accept Offer — direct acceptance at budget -->
                    <div id="accept-panel-<?php echo $req['id']; ?>" style="display:none; margin-top: 16px; padding: 18px 20px; background: #f0fdf4; border: 1px solid #86efac; border-radius: 10px;">
                        <h4 style="font-size: 15px; font-weight: 700; margin: 0 0 4px 0; color: #065f46;">✅ Accept Offer — Request #<?php echo $req['id']; ?></h4>
                        <p style="font-size:13px;color:#047857;margin:0 0 14px 0;">
                            You are accepting this job at the customer's posted budget of
                            <strong><?php echo number_format($req['budget_egp']); ?> EGP</strong>.
                            Confirm your availability time below.
                        </p>
                        <div class="form-group">
                            <label class="form-label" style="color:#065f46;">Confirm Your Arrival / Start Time <span class="required">*</span></label>
                            <input type="text" id="accept-eta-<?php echo $req['id']; ?>" class="form-control" placeholder="e.g. Today at 4 PM, within 1 hour" maxlength="100">
                        </div>
                        <div class="form-group" style="margin-top: 8px;">
                            <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer;color:#065f46;">
                                <input type="checkbox" id="accept-materials-<?php echo $req['id']; ?>">
                                Price includes spare parts &amp; materials
                            </label>
                        </div>
                        <div style="display:flex; justify-content:flex-end; gap:10px; margin-top: 14px;">
                            <button type="button" class="btn btn-outline btn-sm" onclick="closeAllPanels(<?php echo $req['id']; ?>)">Cancel</button>
                            <button type="button" onclick="simulateAcceptOffer(<?php echo $req['id']; ?>, <?php echo (int)$req['budget_egp']; ?>)" style="background:#10B981;border:1px solid #059669;color:#fff;display:inline-flex;align-items:center;gap:6px;padding:8px 18px;border-radius:8px;font-weight:600;font-size:13px;cursor:pointer;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                Confirm Acceptance
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>

        <!-- Section 3: Completed Jobs History & Customer Reviews -->
        <section style="margin-bottom: 36px;">
            <div class="dashboard-section-header">
                <div>
                    <h2 class="section-title">
                        <span class="title-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg></span>
                        Completed Jobs & Customer Reviews (<?php echo $completed_count; ?>)
                    </h2>
                    <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">Past repairs successfully executed, final cash collected, and verified customer feedback.</p>
                </div>
            </div>

            <div class="dashboard-form-card" style="padding: 0; overflow-x: auto;">
                <table class="dashboard-table">
                    <thead>
                        <tr>
                            <th>#ID</th>
                            <th>Job Title</th>
                            <th>Customer</th>
                            <th>District</th>
                            <th>Final Price</th>
                            <th>Completed On</th>
                            <th>Rating & Review</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history_jobs as $hj): ?>
                            <tr>
                                <td class="td-id">#<?php echo $hj['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($hj['title']); ?></strong></td>
                                <td><?php echo htmlspecialchars($hj['customer_name']); ?></td>
                                <td><?php echo htmlspecialchars($hj['district'] ?: 'Cairo'); ?></td>
                                <td>
                                    <strong style="color:#059669;"><?php echo number_format($hj['final_price']); ?> EGP</strong>
                                    <small style="color:var(--text-muted);display:block;">Cash</small>
                                </td>
                                <td><?php echo date("M d, Y", strtotime($hj['completed_at'] ?: $hj['updated_at'])); ?></td>
                                <td>
                                    <?php if (!empty($hj['rating'])): ?>
                                        <div>
                                            <span style="color:#F59E0B;font-weight:700;">
                                                <?php echo str_repeat('★', (int)$hj['rating']) . str_repeat('☆', 5 - (int)$hj['rating']); ?>
                                                (<?php echo (int)$hj['rating']; ?>/5)
                                            </span>
                                            <?php if ($hj['review_comment']): ?>
                                                <div style="font-size:12px;color:var(--text-secondary);margin-top:2px;">
                                                    "<?php echo htmlspecialchars($hj['review_comment']); ?>"
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <span style="font-size:12px;color:var(--text-muted);">Awaiting customer review</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Section 4: Requests in Other Specialties (Read-Only) -->
        <section style="margin-bottom: 24px;">
            <div class="dashboard-section-header">
                <div>
                    <h2 class="section-title">
                        <span class="title-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h7"></path></svg></span>
                        Open Requests in Other Specialties
                    </h2>
                    <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">Requests outside your registered specialty (<?php echo htmlspecialchars($tech_specialty); ?>). Per platform rules, offers cannot be submitted outside your certified specialty.</p>
                </div>
            </div>

            <div class="dashboard-form-card" style="padding: 0; overflow-x: auto;">
                <table class="dashboard-table">
                    <thead>
                        <tr>
                            <th>#ID</th>
                            <th>Specialty</th>
                            <th>Problem Title</th>
                            <th>District</th>
                            <th>Urgency</th>
                            <th>Budget</th>
                            <th>Posted</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($other_requests as $or): ?>
                            <tr>
                                <td class="td-id">#<?php echo $or['id']; ?></td>
                                <td><span class="badge" style="background:var(--primary-soft);color:var(--primary);"><?php echo htmlspecialchars($or['category']); ?></span></td>
                                <td><?php echo htmlspecialchars($or['title']); ?></td>
                                <td><?php echo htmlspecialchars($or['district'] ?: 'Cairo'); ?></td>
                                <td><?php echo htmlspecialchars($or['urgency']); ?></td>
                                <td><?php echo $or['budget_egp'] ? number_format($or['budget_egp']) . ' EGP' : '—'; ?></td>
                                <td><?php echo date("M d", strtotime($or['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

    </main>

    <script>
        function toggleNotifications() {
            var dd = document.getElementById('notifDropdown');
            dd.style.display = (dd.style.display === 'none' || dd.style.display === '') ? 'block' : 'none';
        }
        /* ---- Panel toggle helpers ---- */
        function closeAllPanels(reqId) {
            var neg = document.getElementById('negotiate-panel-' + reqId);
            var acc = document.getElementById('accept-panel-' + reqId);
            if (neg) neg.style.display = 'none';
            if (acc) acc.style.display = 'none';
        }
        function toggleNegotiatePanel(reqId) {
            var neg = document.getElementById('negotiate-panel-' + reqId);
            var acc = document.getElementById('accept-panel-' + reqId);
            if (!neg) return;
            var isOpen = neg.style.display === 'block';
            // Close both first
            if (acc) acc.style.display = 'none';
            neg.style.display = isOpen ? 'none' : 'block';
            if (!isOpen) neg.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
        function toggleAcceptPanel(reqId) {
            var neg = document.getElementById('negotiate-panel-' + reqId);
            var acc = document.getElementById('accept-panel-' + reqId);
            if (!acc) return;
            var isOpen = acc.style.display === 'block';
            // Close both first
            if (neg) neg.style.display = 'none';
            acc.style.display = isOpen ? 'none' : 'block';
            if (!isOpen) acc.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        document.addEventListener('click', function(e) {
            var w = document.getElementById('notifWrapper');
            if (w && !w.contains(e.target)) {
                var dd = document.getElementById('notifDropdown');
                if (dd) dd.style.display = 'none';
            }
        });

        /* ---- Phase 1 Simulated Actions ---- */
        function simulateSendNegotiation(reqId) {
            var price = document.getElementById('neg-price-' + reqId).value;
            var eta   = document.getElementById('neg-eta-'   + reqId).value;
            if (!price || parseInt(price) <= 0) { alert('Please enter a valid proposed price.'); return; }
            if (!eta.trim()) { alert('Please enter your proposed time / arrival.'); return; }
            alert('✅ Negotiation sent!\n\nYour proposed price of ' + parseInt(price).toLocaleString() + ' EGP and time "' + eta + '" have been sent to the customer. They will accept or counter-offer. (Phase 1 Demo)');
            closeAllPanels(reqId);
        }
        function simulateAcceptOffer(reqId, budget) {
            var eta = document.getElementById('accept-eta-' + reqId).value;
            if (!eta.trim()) { alert('Please confirm your arrival / start time.'); return; }
            alert('🎉 Offer Accepted!\n\nYou have accepted Job #' + reqId + ' at ' + budget.toLocaleString() + ' EGP.\nArrival: ' + eta + '\n\nThe customer has been notified. (Phase 1 Demo)');
            closeAllPanels(reqId);
        }

        function simulateStartJob(jobId) {
            if (confirm('Start working on Job #' + jobId + '? (Phase 1 Demo)')) {
                alert('Job #' + jobId + ' marked as In Progress! The customer has been notified. (Phase 1 Demo)');
            }
        }

        function simulateCompleteJob(jobId, price) {
            if (confirm('Confirm completion of Job #' + jobId + '? Cash payment of ' + price.toLocaleString() + ' EGP recorded. (Phase 1 Demo)')) {
                alert('Job #' + jobId + ' marked as Completed! Customer prompted for review. (Phase 1 Demo)');
            }
        }
    </script>
</body>
</html>