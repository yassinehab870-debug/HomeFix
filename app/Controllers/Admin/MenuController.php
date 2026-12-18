<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AuthService;
use App\Services\MenuManagerService;

/** FR-4.6 Menu Manager: CRUD on the self-referencing menu_items table. */
final class MenuController extends AdminController
{
    public function __construct(View $view, Session $session, AuthService $auth, private MenuManagerService $menus)
    {
        parent::__construct($view, $session, $auth);
    }

    public function index(): Response
    {
        return $this->render('admin/menu', ['title' => 'Menu Manager — HomeFix Admin'] + $this->menus->overview());
    }

    public function store(Request $request): Response
    {
        $item = $this->menus->create($this->admin(), $request->post());

        return $this->redirect('/admin/menu', sprintf('Menu item "%s" added.', $item->label()));
    }

    public function update(Request $request): Response
    {
        $item = $this->menus->update($this->admin(), $request->intParam('id'), $request->post());

        return $this->redirect('/admin/menu', sprintf('Menu item "%s" saved.', $item->label()));
    }

    public function toggle(Request $request): Response
    {
        $item = $this->menus->toggle($this->admin(), $request->intParam('id'));

        return $this->redirect('/admin/menu', sprintf('"%s" is now %s.', $item->label(), $item->isEnabled() ? 'shown' : 'hidden, with its sub-items'));
    }

    public function move(Request $request): Response
    {
        $moved = $this->menus->move($this->admin(), $request->intParam('id'), $request->string('direction'));

        return $this->redirect('/admin/menu', $moved ? 'Menu order updated.' : null, $moved ? null : 'That item is already at the edge of its group.');
    }

    public function destroy(Request $request): Response
    {
        $item = $this->menus->delete($this->admin(), $request->intParam('id'));

        return $this->redirect('/admin/menu', sprintf('Menu item "%s" deleted.', $item->label()));
    }
}
