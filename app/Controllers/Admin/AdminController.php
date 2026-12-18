<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Core\View;
use App\Models\User;
use App\Services\AuthService;

/**
 * Base for the admin pages. Every admin route sits behind "auth" + "role:admin", so the
 * signed-in administrator is always available through admin().
 */
abstract class AdminController extends Controller
{
    public function __construct(View $view, Session $session, protected AuthService $auth)
    {
        parent::__construct($view, $session);
    }

    protected function admin(): User
    {
        return $this->auth->user() ?? throw new \LogicException('Admin page reached without a signed-in user.');
    }
}
