<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\AuditLog;
use App\Services\AuditService;
use App\Services\AuthService;

/** FR-4.7 read-only audit log viewer. */
final class AuditLogController extends AdminController
{
    public function __construct(View $view, Session $session, AuthService $auth, private AuditService $audit)
    {
        parent::__construct($view, $session, $auth);
    }

    public function index(Request $request): Response
    {
        $action = (string) $request->query('action', '');
        $action = isset(AuditLog::ACTIONS[$action]) ? $action : '';

        return $this->render('admin/audit-log', [
            'title'   => 'Audit Log — HomeFix Admin',
            'entries' => $this->audit->latest($action === '' ? null : $action),
            'action'  => $action,
            'limit'   => AuditService::PAGE_SIZE,
        ]);
    }
}
