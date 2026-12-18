<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AuthService;
use App\Services\CategoryService;

/** FR-4.4 categories CRUD. */
final class CategoryController extends AdminController
{
    public function __construct(View $view, Session $session, AuthService $auth, private CategoryService $categories)
    {
        parent::__construct($view, $session, $auth);
    }

    public function index(): Response
    {
        return $this->render('admin/categories', [
            'title'      => 'Service Categories — HomeFix Admin',
            'categories' => $this->categories->all(),
        ]);
    }

    public function store(Request $request): Response
    {
        $category = $this->categories->create($this->admin(), $request->post());

        return $this->redirect('/admin/categories', sprintf('Category "%s" added. Customers can choose it right away.', $category->name()));
    }

    public function update(Request $request): Response
    {
        $category = $this->categories->update($this->admin(), $request->intParam('id'), $request->post());

        return $this->redirect('/admin/categories', sprintf('Category "%s" saved.', $category->name()));
    }

    public function toggle(Request $request): Response
    {
        $category = $this->categories->toggle($this->admin(), $request->intParam('id'));

        return $this->redirect('/admin/categories', $category->isActive()
            ? sprintf('"%s" is enabled again.', $category->name())
            : sprintf('"%s" is disabled. It no longer appears in new request forms or signups.', $category->name()));
    }

    public function destroy(Request $request): Response
    {
        $category = $this->categories->delete($this->admin(), $request->intParam('id'));

        return $this->redirect('/admin/categories', sprintf('Category "%s" deleted.', $category->name()));
    }
}
