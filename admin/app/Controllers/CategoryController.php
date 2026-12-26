<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Media;

/**
 * Category management: the categories the website Gallery is grouped by.
 * Separate from Media (the photos themselves); a category is a folder in
 * <site root>/uploads/.
 */
class CategoryController extends Controller
{
    public function index(): void
    {
        $this->requireAuth();

        $this->view('categories/index', [
            'title'  => 'Categories',
            'active' => 'categories',
            'csrf'   => $this->csrfToken(),
            'cats'   => Media::categories(),
            'counts' => (new Media())->counts(),
        ]);
    }

    public function add(): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        try {
            (new Media())->addCategory($this->input('name'));
            $this->flash('success', 'Category added.');
        } catch (\RuntimeException $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/categories');
    }

    public function rename(): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        try {
            (new Media())->renameCategory($this->input('category'), $this->input('name'));
            $this->flash('success', 'Category renamed.');
        } catch (\RuntimeException $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/categories');
    }

    public function delete(): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        try {
            (new Media())->deleteCategory($this->input('category'));
            $this->flash('success', 'Category removed.');
        } catch (\RuntimeException $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/categories');
    }
}
