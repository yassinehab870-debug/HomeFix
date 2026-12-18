<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * One administrator action (FR-4.7): who did what to which record, and why.
 * Rows are only ever inserted, never changed, so the log is a reliable history.
 */
final class AuditLog extends Model
{
    public const TECHNICIAN_VERIFY = 'technician.verify';
    public const TECHNICIAN_REVOKE = 'technician.revoke';
    public const USER_SUSPEND = 'user.suspend';
    public const USER_REACTIVATE = 'user.reactivate';
    public const REQUEST_CANCEL = 'request.cancel';
    public const REVIEW_HIDE = 'review.hide';
    public const REVIEW_RESTORE = 'review.restore';
    public const CATEGORY_CREATE = 'category.create';
    public const CATEGORY_UPDATE = 'category.update';
    public const CATEGORY_ENABLE = 'category.enable';
    public const CATEGORY_DISABLE = 'category.disable';
    public const CATEGORY_DELETE = 'category.delete';
    public const MENU_CREATE = 'menu.create';
    public const MENU_UPDATE = 'menu.update';
    public const MENU_ENABLE = 'menu.enable';
    public const MENU_DISABLE = 'menu.disable';
    public const MENU_MOVE = 'menu.move';
    public const MENU_DELETE = 'menu.delete';
    public const ADMIN_CREATE = 'admin.create';

    /** Display label for every action, in the order the filter lists them. */
    public const ACTIONS = [
        self::TECHNICIAN_VERIFY => 'Technician verified',
        self::TECHNICIAN_REVOKE => 'Verification revoked',
        self::USER_SUSPEND      => 'Account suspended',
        self::USER_REACTIVATE   => 'Account reactivated',
        self::REQUEST_CANCEL    => 'Request cancelled',
        self::REVIEW_HIDE       => 'Review hidden',
        self::REVIEW_RESTORE    => 'Review restored',
        self::CATEGORY_CREATE   => 'Category created',
        self::CATEGORY_UPDATE   => 'Category edited',
        self::CATEGORY_ENABLE   => 'Category enabled',
        self::CATEGORY_DISABLE  => 'Category disabled',
        self::CATEGORY_DELETE   => 'Category deleted',
        self::MENU_CREATE       => 'Menu item created',
        self::MENU_UPDATE       => 'Menu item edited',
        self::MENU_ENABLE       => 'Menu item enabled',
        self::MENU_DISABLE      => 'Menu item disabled',
        self::MENU_MOVE         => 'Menu item reordered',
        self::MENU_DELETE       => 'Menu item deleted',
        self::ADMIN_CREATE      => 'Administrator created',
    ];

    public const TARGET_USER = 'user';
    public const TARGET_REQUEST = 'service_request';
    public const TARGET_REVIEW = 'review';
    public const TARGET_CATEGORY = 'category';
    public const TARGET_MENU = 'menu_item';

    private const TARGET_LABELS = [
        self::TARGET_USER     => 'User',
        self::TARGET_REQUEST  => 'Request',
        self::TARGET_REVIEW   => 'Review',
        self::TARGET_CATEGORY => 'Category',
        self::TARGET_MENU     => 'Menu item',
    ];

    public function __construct(
        private ?int $id,
        private ?int $adminId,
        private string $action,
        private string $targetType,
        private ?int $targetId = null,
        private ?string $reason = null,
        private ?string $createdAt = null,
        private ?string $adminName = null,
        private ?string $targetName = null
    ) {
    }

    public static function fromRow(array $row): static
    {
        return new static(
            self::intOrNull($row, 'id'),
            self::intOrNull($row, 'admin_id'),
            (string) $row['action'],
            (string) $row['target_type'],
            self::intOrNull($row, 'target_id'),
            self::stringOrNull($row, 'reason'),
            self::stringOrNull($row, 'created_at'),
            self::stringOrNull($row, 'admin_name'),
            self::stringOrNull($row, 'target_name')
        );
    }

    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'admin_id'    => $this->adminId,
            'action'      => $this->action,
            'target_type' => $this->targetType,
            'target_id'   => $this->targetId,
            'reason'      => $this->reason,
            'created_at'  => $this->createdAt,
        ];
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function adminId(): ?int
    {
        return $this->adminId;
    }

    public function action(): string
    {
        return $this->action;
    }

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }

    /** Colour family of the action for its badge: positive, negative or neutral. */
    public function tone(): string
    {
        return match (true) {
            in_array($this->action, [self::TECHNICIAN_VERIFY, self::USER_REACTIVATE, self::REVIEW_RESTORE, self::CATEGORY_ENABLE, self::MENU_ENABLE, self::CATEGORY_CREATE, self::MENU_CREATE, self::ADMIN_CREATE], true) => 'positive',
            in_array($this->action, [self::TECHNICIAN_REVOKE, self::USER_SUSPEND, self::REQUEST_CANCEL, self::REVIEW_HIDE, self::CATEGORY_DISABLE, self::CATEGORY_DELETE, self::MENU_DISABLE, self::MENU_DELETE], true) => 'negative',
            default => 'neutral',
        };
    }

    public function targetType(): string
    {
        return $this->targetType;
    }

    public function targetId(): ?int
    {
        return $this->targetId;
    }

    /** e.g. "Request #18 · Broken AC" (the name is gone if the record was deleted). */
    public function targetLabel(): string
    {
        $label = (self::TARGET_LABELS[$this->targetType] ?? ucfirst($this->targetType))
            . ($this->targetId !== null ? ' #' . $this->targetId : '');
        return $this->targetName !== null && $this->targetName !== '' ? $label . ' · ' . $this->targetName : $label;
    }

    public function reason(): ?string
    {
        return $this->reason;
    }

    public function createdAt(): ?string
    {
        return $this->createdAt;
    }

    public function adminName(): string
    {
        return $this->adminName ?? 'Deleted administrator';
    }
}
