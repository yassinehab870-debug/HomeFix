<?php /** @var App\Models\TechnicianProfile|null $profile */ ?>
<?php if ($profile !== null && !$profile->isVerified()): ?>
    <div class="alert alert-warning" style="margin-bottom: 24px; padding: 16px 20px; border-left: 4px solid var(--accent); background: #FFFBEB; border: 1px solid #FDE68A; border-radius: 10px; display: flex; align-items: flex-start; gap: 14px;">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#D97706" stroke-width="2" style="flex-shrink:0; margin-top:2px;" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
        <div>
            <strong style="color: #92400E; font-size: 15px; display:block; margin-bottom: 4px;">Account Pending Administrator Verification</strong>
            <p style="color: #B45309; font-size: 13px; line-height: 1.5; margin:0;">
                Welcome to HomeFix! Your profile credentials and specialty are currently under administrative review. You can browse open requests in <strong><?= e($profile->categoryName() ?? 'your specialty') ?></strong>, but submitting price offers is locked until an administrator approves your account.
            </p>
        </div>
    </div>
<?php endif; ?>
