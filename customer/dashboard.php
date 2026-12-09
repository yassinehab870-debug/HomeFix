<?php
session_start();
include("../config/database.php");
include("../config/security.php");

// Protect this page - only logged-in customers can access
if (!isset($_SESSION["customer_id"])) {
    header("Location: login.php");
    exit();
}

$customer_id = $_SESSION["customer_id"];
$customer_name = $_SESSION["customer_name"];

// Handle logout via POST
if ($_SERVER["REQUEST_METHOD"] == "POST" && csrf_verify()) {
    if (($_POST['action'] ?? '') === 'logout') {
        session_destroy();
        header("Location: login.php");
        exit();
    }
}

// Load active categories from DB (used for form dropdown)
$categories = [];
$cat_result = $conn->query("SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name ASC");
if ($cat_result) { while ($cat = $cat_result->fetch_assoc()) { $categories[] = $cat; } }

// --- Mock Data for Phase 1 Prototype ---
$stat_total = 5;
$stat_pending = 2;
$stat_accepted = 1;
$stat_in_progress = 1;
$stat_completed = 1;
$notif_count = 2;

$mock_requests = [
    [
        'id' => 1, 'title' => 'Leaking kitchen sink pipe under cabinet', 'description' => 'Water is dripping from the pipe under my kitchen sink. The leak started yesterday and is getting worse. Need someone to fix it urgently.',
        'category' => 'Plumbing', 'status' => 'pending', 'urgency' => 'Today', 'district' => 'Nasr City, Cairo',
        'budget_egp' => 500, 'final_price' => null, 'created_at' => date('Y-m-d', strtotime('-2 days')),
        'technician_name' => null, 'technician_phone' => null, 'technician_specialty' => null,
        'pending_offers_count' => 3, 'review_id' => null,
    ],
    [
        'id' => 2, 'title' => 'AC unit not cooling properly', 'description' => 'The main AC unit in the living room is running but barely producing any cold air. It was serviced 6 months ago. Might need a refrigerant recharge.',
        'category' => 'HVAC', 'status' => 'pending', 'urgency' => 'Within 3 days', 'district' => 'Zamalek, Cairo',
        'budget_egp' => 800, 'final_price' => null, 'created_at' => date('Y-m-d', strtotime('-1 day')),
        'technician_name' => null, 'technician_phone' => null, 'technician_specialty' => null,
        'pending_offers_count' => 1, 'review_id' => null,
    ],
    [
        'id' => 3, 'title' => 'Electrical outlet sparking in bedroom', 'description' => 'One of the wall outlets in my bedroom sparks when I plug in devices. This seems like a safety hazard and I need it inspected and fixed.',
        'category' => 'Electrical', 'status' => 'accepted', 'urgency' => 'Emergency', 'district' => 'Heliopolis, Cairo',
        'budget_egp' => 300, 'final_price' => 350, 'created_at' => date('Y-m-d', strtotime('-3 days')),
        'technician_name' => 'Mahmoud ElSayed', 'technician_phone' => '01098765432', 'technician_specialty' => 'Electrical',
        'pending_offers_count' => 0, 'review_id' => null,
    ],
    [
        'id' => 4, 'title' => 'Repaint living room walls', 'description' => 'Need to repaint the living room walls. The current paint is peeling off in several areas. Two walls approximately 4m x 3m each.',
        'category' => 'Painting', 'status' => 'in_progress', 'urgency' => 'Flexible', 'district' => 'Maadi, Cairo',
        'budget_egp' => 1500, 'final_price' => 1200, 'created_at' => date('Y-m-d', strtotime('-5 days')),
        'technician_name' => 'Ali Hassan', 'technician_phone' => '01234567890', 'technician_specialty' => 'Painting',
        'pending_offers_count' => 0, 'review_id' => null,
    ],
    [
        'id' => 5, 'title' => 'Fix broken kitchen cabinet door hinge', 'description' => 'The top hinge on my kitchen cabinet door snapped. The door is hanging loose. Need a carpenter to replace the hinge and realign the door.',
        'category' => 'Carpentry', 'status' => 'completed', 'urgency' => 'Flexible', 'district' => 'Dokki, Cairo',
        'budget_egp' => 200, 'final_price' => 250, 'created_at' => date('Y-m-d', strtotime('-10 days')),
        'technician_name' => 'Omar Farouk', 'technician_phone' => '01123456789', 'technician_specialty' => 'Carpentry',
        'pending_offers_count' => 0, 'review_id' => null,
    ],
];

$mock_offers = [
    ['id' => 1, 'tech_name' => 'Ahmed Mostafa', 'price_egp' => 400, 'rating_avg' => 4.8, 'is_verified' => 1, 'completed_jobs' => 23, 'eta_or_duration' => 'Today within 2 hours', 'includes_materials' => 1, 'note' => 'I can inspect and fix the leak. Replacement parts included if needed.'],
    ['id' => 2, 'tech_name' => 'Hassan Ibrahim', 'price_egp' => 350, 'rating_avg' => 4.5, 'is_verified' => 1, 'completed_jobs' => 15, 'eta_or_duration' => 'Tomorrow morning', 'includes_materials' => 0, 'note' => 'Labor only. Parts purchased separately based on assessment.'],
    ['id' => 3, 'tech_name' => 'Youssef Nabil', 'price_egp' => 450, 'rating_avg' => 4.9, 'is_verified' => 1, 'completed_jobs' => 41, 'eta_or_duration' => 'Within 3 hours', 'includes_materials' => 1, 'note' => 'Full service with warranty. All materials included.'],
];

$mock_notifications = [
    ['id' => 1, 'message' => 'Technician Ahmed Mostafa submitted an offer of 400 EGP on your request "Leaking kitchen sink pipe".', 'is_read' => 0, 'created_at' => date('Y-m-d H:i:s', strtotime('-1 hour'))],
    ['id' => 2, 'message' => 'Technician Ali Hassan has started work on your job "Repaint living room walls".', 'is_read' => 0, 'created_at' => date('Y-m-d H:i:s', strtotime('-3 hours'))],
    ['id' => 3, 'message' => 'Your repair job "Fix broken kitchen cabinet door hinge" has been marked completed by Omar Farouk.', 'is_read' => 1, 'created_at' => date('Y-m-d H:i:s', strtotime('-2 days'))],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard — HomeFix</title>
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
            <span class="portal-badge customer">Customer Portal</span>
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
                        <div style="padding:10px 16px;border-bottom:1px solid var(--border-color);font-size:13px;<?php echo $n['is_read'] ? '' : 'background:var(--primary-soft);'; ?>">
                            <div style="color:var(--text-primary);"><?php echo htmlspecialchars($n['message']); ?></div>
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:4px;">
                                <span style="font-size:11px;color:var(--text-muted);"><?php echo date('M d, g:ia', strtotime($n['created_at'])); ?></span>
                                <?php if (!$n['is_read']): ?>
                                    <button type="button" onclick="this.closest('div[style*=primary-soft]').style.background='';this.remove();" style="background:none;border:none;color:var(--secondary);font-size:11px;cursor:pointer;font-weight:600;">Mark read</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="topbar-user">
                <span class="user-avatar"><?php echo strtoupper(substr($customer_name, 0, 1)); ?></span>
                <span>Welcome, <strong><?php echo htmlspecialchars($customer_name); ?></strong></span>
            </div>
            <form method="POST" style="margin:0;"><?php echo csrf_field(); ?><input type="hidden" name="action" value="logout"><button type="submit" class="btn-logout" title="Sign out of your account">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                Logout
            </button></form>
        </div>
    </header>

    <!-- Main Dashboard Container -->
    <main class="dashboard-content">

        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div class="welcome-banner-text">
                <h1>Hello, <?php echo htmlspecialchars($customer_name); ?> 👋</h1>
                <p>Welcome to your home maintenance hub. Submit new repair requests, compare offers, track technician assignments, and monitor job progress in real time.</p>
            </div>
            <div class="welcome-banner-action">
                <a href="#submit-request-section" class="btn btn-accent" style="white-space:nowrap;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    New Service Request
                </a>
            </div>
        </div>

        <!-- Real-Time Request Statistics -->
        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="stat-header">
                    <span class="stat-label">Total Requests</span>
                    <div class="stat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg></div>
                </div>
                <div class="stat-number"><?php echo $stat_total; ?></div>
                <span style="font-size: 12px; color: var(--text-secondary);">Lifetime submissions</span>
            </div>
            <div class="stat-card orange">
                <div class="stat-header">
                    <span class="stat-label">Open Requests</span>
                    <div class="stat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg></div>
                </div>
                <div class="stat-number"><?php echo $stat_pending; ?></div>
                <span style="font-size: 12px; color: var(--text-secondary);">Awaiting offers</span>
            </div>
            <div class="stat-card navy">
                <div class="stat-header">
                    <span class="stat-label">Assigned / In Progress</span>
                    <div class="stat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg></div>
                </div>
                <div class="stat-number"><?php echo $stat_accepted + $stat_in_progress; ?></div>
                <span style="font-size: 12px; color: var(--text-secondary);">Jobs being worked on</span>
            </div>
            <div class="stat-card green">
                <div class="stat-header">
                    <span class="stat-label">Completed Jobs</span>
                    <div class="stat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg></div>
                </div>
                <div class="stat-number"><?php echo $stat_completed; ?></div>
                <span style="font-size: 12px; color: var(--text-secondary);">Repairs successfully resolved</span>
            </div>
        </div>

        <!-- Submit a Service Request Card -->
        <section id="submit-request-section" class="dashboard-form-card">
            <div class="dashboard-section-header">
                <div>
                    <h2 class="section-title">
                        <span class="title-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg></span>
                        Submit a New Service Request
                    </h2>
                    <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">Detail your home repair issue, select category, upload photos, and let technicians send you price offers.</p>
                </div>
            </div>

            <div id="submitFeedback" style="display:none;" class="alert alert-success" style="margin-bottom: 20px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                <span>Your service request has been submitted successfully! Certified technicians will review it shortly. <em>(Phase 1 Demo)</em></span>
            </div>

            <form onsubmit="return simulateSubmitRequest(event)">
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="title" class="form-label">Problem Title <span class="required">*</span> <small style="color:var(--text-muted);">(max 150 chars)</small></label>
                        <input type="text" id="title" name="title" class="form-control" placeholder="e.g. Leaking kitchen sink pipe under cabinet" required maxlength="150">
                    </div>

                    <div class="form-group">
                        <label for="category" class="form-label">Service Category <span class="required">*</span></label>
                        <select id="category" name="category" class="form-control" required onchange="syncCategoryPills(this.value)">
                            <option value="" disabled selected>Select a service category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat['name']); ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="category-quick-pills">
                            <span style="font-size:11px; font-weight:700; color:var(--text-muted); align-self:center;">Quick Select:</span>
                            <?php foreach ($categories as $cat): ?>
                                <button type="button" class="category-pill-btn" onclick="selectPill('<?php echo htmlspecialchars($cat['name']); ?>')"><?php echo htmlspecialchars($cat['name']); ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="description" class="form-label">Describe Your Problem in Detail <span class="required">*</span> <small style="color:var(--text-muted);">(min 20 chars)</small></label>
                    <textarea id="description" name="description" class="form-control" placeholder="Please describe the issue in detail — where is it located, how severe is it, and when did it start?..." required minlength="20"></textarea>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="district" class="form-label">Governorate / District</label>
                        <input type="text" id="district" name="district" class="form-control" placeholder="e.g. Nasr City, Cairo">
                    </div>
                    <div class="form-group">
                        <label for="location_details" class="form-label">Exact Address</label>
                        <input type="text" id="location_details" name="location_details" class="form-control" placeholder="Building, floor, apartment">
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="urgency" class="form-label">Urgency</label>
                        <select id="urgency" name="urgency" class="form-control">
                            <option value="Flexible" selected>Flexible</option>
                            <option value="Within 3 days">Within 3 days</option>
                            <option value="Today">Today</option>
                            <option value="Emergency">Emergency</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="preferred_time" class="form-label">Preferred Time</label>
                        <input type="text" id="preferred_time" name="preferred_time" class="form-control" placeholder="e.g. Morning, 10am-2pm">
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="budget_egp" class="form-label">Budget (EGP) <small style="color:var(--text-muted);">optional</small></label>
                        <input type="number" id="budget_egp" name="budget_egp" class="form-control" placeholder="e.g. 500" min="0" max="100000" step="1">
                    </div>
                    <div class="form-group">
                        <label for="photos" class="form-label">Photos <small style="color:var(--text-muted);">optional, up to 5 (JPG/PNG/WebP, max 5MB each)</small></label>
                        <input type="file" id="photos" name="photos[]" class="form-control" accept="image/jpeg,image/png,image/webp" multiple style="padding:8px;">
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; align-items: center; gap: 14px; margin-top: 24px;">
                    <button type="reset" class="btn btn-outline" onclick="resetPills()">Clear Form</button>
                    <button type="submit" class="btn-submit">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                        Submit Request Now
                    </button>
                </div>
            </form>
        </section>

        <!-- My Service Requests Section -->
        <section class="my-requests-section">
            <div class="dashboard-section-header">
                <div>
                    <h2 class="section-title">
                        <span class="title-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg></span>
                        My Service Requests
                    </h2>
                    <p style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">Track status, view offers, accept technicians, and leave reviews.</p>
                </div>
                <div class="table-filter-bar">
                    <input type="text" id="requestsFilterInput" class="filter-input" placeholder="Search my requests..." onkeyup="filterRequestsTable()">
                </div>
            </div>

            <?php foreach ($mock_requests as $row): ?>
                <div class="dashboard-form-card" style="margin-bottom: 20px; padding: 20px 24px;">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
                        <div>
                            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                <span class="td-id" style="font-size:13px;">#<?php echo $row["id"]; ?></span>
                                <span class="badge badge-<?php echo status_badge_class($row['status']); ?>"><?php echo status_display_label($row['status']); ?></span>
                                <span class="td-category"><span style="width:8px;height:8px;border-radius:50%;background:var(--secondary);"></span> <?php echo htmlspecialchars($row["category"]); ?></span>
                                <?php if ($row['urgency'] === 'Emergency'): ?><span style="color:var(--danger);font-size:12px;font-weight:700;">🚨 Emergency</span><?php endif; ?>
                            </div>
                            <h3 style="font-size:16px;font-weight:700;margin-top:6px;color:var(--text-primary);"><?php echo htmlspecialchars($row["title"]); ?></h3>
                            <p style="font-size:13px;color:var(--text-secondary);margin-top:4px;max-width:600px;"><?php echo nl2br(htmlspecialchars($row["description"])); ?></p>
                            <div style="font-size:12px;color:var(--text-muted);margin-top:6px;">
                                <?php if ($row['district']): ?>📍 <?php echo htmlspecialchars($row['district']); ?> · <?php endif; ?>
                                Submitted <?php echo date("M d, Y", strtotime($row["created_at"])); ?>
                                <?php if ($row['budget_egp']): ?> · Budget: <?php echo number_format($row['budget_egp']); ?> EGP<?php endif; ?>
                                <?php if ($row['final_price']): ?> · <strong>Final: <?php echo number_format($row['final_price']); ?> EGP</strong><?php endif; ?>
                            </div>
                        </div>

                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <?php if ($row['status'] === 'pending'): ?>
                                <button type="button" onclick="simulateCancel(<?php echo $row['id']; ?>)" class="btn btn-outline" style="font-size:12px;padding:6px 14px;color:var(--danger);border-color:var(--danger-border);">Cancel</button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php // Assigned technician info
                    if ($row['technician_name'] && in_array($row['status'], ['accepted', 'in_progress', 'completed'])): ?>
                        <div style="background:var(--bg-surface-alt);border:1px solid var(--border-color);border-radius:10px;padding:12px 16px;margin-top:10px;display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                            <div class="user-avatar" style="width:36px;height:36px;font-size:14px;background:var(--secondary-soft);color:var(--secondary);"><?php echo strtoupper(substr($row["technician_name"], 0, 1)); ?></div>
                            <div>
                                <div style="font-weight:700;font-size:14px;color:var(--text-primary);"><?php echo htmlspecialchars($row["technician_name"]); ?></div>
                                <div style="font-size:12px;color:var(--text-secondary);">📞 <?php echo htmlspecialchars($row["technician_phone"]); ?> · <?php echo htmlspecialchars($row["technician_specialty"]); ?></div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php // Show mock offers for pending requests
                    if ($row['status'] === 'pending' && $row['pending_offers_count'] > 0 && $row['id'] === 1): ?>
                        <div style="margin-top:14px;">
                            <div style="font-weight:700;font-size:14px;color:var(--text-primary);margin-bottom:8px;">📋 <?php echo $row['pending_offers_count']; ?> Offer(s) Received</div>
                            <div class="offers-list">
                                <?php foreach ($mock_offers as $offer): ?>
                                    <div class="dashboard-form-card" style="padding:14px 18px;margin-bottom:10px;border-left:3px solid var(--secondary);">
                                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                                            <div>
                                                <div style="display:flex;align-items:center;gap:6px;">
                                                    <strong style="font-size:14px;"><?php echo htmlspecialchars($offer['tech_name']); ?></strong>
                                                    <?php if ($offer['is_verified']): ?><span style="background:var(--success-bg);color:var(--success);font-size:10px;padding:2px 6px;border-radius:4px;font-weight:700;">✓ Verified</span><?php endif; ?>
                                                    <span style="font-size:12px;color:var(--text-muted);">⭐ <?php echo number_format($offer['rating_avg'], 1); ?> · <?php echo $offer['completed_jobs']; ?> jobs</span>
                                                </div>
                                                <div style="font-size:13px;color:var(--text-secondary);margin-top:4px;">
                                                    💰 <strong style="color:var(--primary);"><?php echo number_format($offer['price_egp']); ?> EGP</strong>
                                                    <?php if ($offer['eta_or_duration']): ?> · ⏱ <?php echo htmlspecialchars($offer['eta_or_duration']); ?><?php endif; ?>
                                                    <?php if ($offer['includes_materials']): ?> · 🧰 Materials included<?php endif; ?>
                                                </div>
                                                <?php if ($offer['note']): ?><div style="font-size:12px;color:var(--text-muted);margin-top:2px;">💬 <?php echo htmlspecialchars($offer['note']); ?></div><?php endif; ?>
                                            </div>
                                            <button type="button" onclick="simulateAcceptOffer('<?php echo addslashes($offer['tech_name']); ?>', <?php echo $offer['price_egp']; ?>)" class="btn-accept" style="font-size:12px;padding:6px 14px;">Accept Offer</button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php // Review form for completed jobs
                    if ($row['status'] === 'completed' && empty($row['review_id'])): ?>
                        <div style="margin-top:14px;background:var(--bg-surface-alt);border:1px solid var(--border-color);border-radius:10px;padding:14px 18px;">
                            <div style="font-weight:700;font-size:14px;margin-bottom:8px;">⭐ Rate This Service</div>
                            <div style="display:flex;gap:4px;margin-bottom:8px;" id="stars-<?php echo $row['id']; ?>">
                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                    <button type="button" onclick="setRating(<?php echo $row['id']; ?>, <?php echo $s; ?>)" style="background:none;border:none;font-size:24px;cursor:pointer;color:var(--border-color);" data-star="<?php echo $s; ?>">★</button>
                                <?php endfor; ?>
                            </div>
                            <input type="hidden" id="rating-<?php echo $row['id']; ?>" value="0">
                            <textarea class="form-control" placeholder="Optional: Tell us about your experience..." rows="2" style="margin-bottom:8px;" id="review-comment-<?php echo $row['id']; ?>"></textarea>
                            <button type="button" class="btn btn-primary btn-sm" onclick="simulateReview(<?php echo $row['id']; ?>)">Submit Review</button>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </section>

    </main>

    <!-- Client-side helper scripts -->
    <script>
        function selectPill(category) {
            document.getElementById('category').value = category;
            syncCategoryPills(category);
        }

        function syncCategoryPills(selectedVal) {
            document.querySelectorAll('.category-quick-pills .category-pill-btn').forEach(btn => {
                btn.classList.toggle('active', btn.textContent.trim() === selectedVal);
            });
        }

        function resetPills() {
            document.querySelectorAll('.category-pill-btn').forEach(btn => btn.classList.remove('active'));
        }

        function filterRequestsTable() {
            const query = document.getElementById('requestsFilterInput').value.toLowerCase();
            document.querySelectorAll('.my-requests-section > .dashboard-form-card').forEach(card => {
                card.style.display = card.textContent.toLowerCase().includes(query) ? '' : 'none';
            });
        }

        function setRating(requestId, stars) {
            document.getElementById('rating-' + requestId).value = stars;
            document.querySelectorAll('#stars-' + requestId + ' button').forEach(btn => {
                btn.style.color = parseInt(btn.dataset.star) <= stars ? '#f59e0b' : 'var(--border-color)';
            });
        }

        function toggleNotifications() {
            const dd = document.getElementById('notifDropdown');
            dd.style.display = dd.style.display === 'none' ? 'block' : 'none';
        }
        document.addEventListener('click', function(e) {
            if (!document.getElementById('notifWrapper').contains(e.target)) {
                document.getElementById('notifDropdown').style.display = 'none';
            }
        });

        // --- Phase 1 Simulated Actions ---
        function simulateSubmitRequest(e) {
            e.preventDefault();
            document.getElementById('submitFeedback').style.display = 'flex';
            e.target.reset();
            resetPills();
            window.scrollTo({ top: document.getElementById('submit-request-section').offsetTop - 80, behavior: 'smooth' });
            return false;
        }

        function simulateCancel(id) {
            if (confirm('Cancel this request? (Phase 1 Demo)')) {
                alert('Request #' + id + ' has been cancelled successfully. (Phase 1 Demo)');
            }
        }

        function simulateAcceptOffer(techName, price) {
            if (confirm('Accept offer from ' + techName + ' for ' + price.toLocaleString() + ' EGP? (Phase 1 Demo)')) {
                alert('Offer accepted! ' + techName + ' has been assigned to your job. (Phase 1 Demo)');
            }
        }

        function simulateReview(requestId) {
            const rating = document.getElementById('rating-' + requestId).value;
            if (rating < 1) { alert('Please select a rating.'); return; }
            alert('Thank you for your ' + rating + '-star review! (Phase 1 Demo)');
        }
    </script>
</body>
</html>
