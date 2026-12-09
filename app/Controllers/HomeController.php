<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;

/**
 * Public pages: landing page and portal (role) selection.
 */
final class HomeController extends Controller
{
    /** GET / */
    public function index(Request $request): Response
    {
        return $this->render('home/index', [
            'title' => 'HomeFix — Find Trusted Professionals for Every Home Repair',
        ], 'public');
    }

    /** GET /select-role */
    public function selectRole(Request $request): Response
    {
        return $this->render('home/select-role', [
            'title' => 'HomeFix — Select User Type',
        ], 'auth');
    }
}
