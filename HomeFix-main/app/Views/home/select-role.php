        <div class="auth-card auth-card-wide">
            <?= $this->partial('partials/logo', ['style' => 'margin-bottom: 12px;']) ?>

            <div class="auth-header" style="margin-bottom: 20px;">
                <h1 class="auth-title">Welcome to HomeFix</h1>
                <p class="auth-subtitle">Please select your account type to continue</p>
            </div>

            <div class="role-options-grid">
                <!-- Customer Card -->
                <a href="<?= e(url('/customer/login')) ?>" class="role-select-card">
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
                <a href="<?= e(url('/technician/login')) ?>" class="role-select-card">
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
                <a href="<?= e(url('/')) ?>" class="back-link" style="margin-top: 0;">&larr; Back to Landing Page</a>
                <a href="<?= e(url('/admin/login')) ?>" style="color: var(--text-secondary); font-weight: 600;">Admin Login &rarr;</a>
            </div>
        </div>
