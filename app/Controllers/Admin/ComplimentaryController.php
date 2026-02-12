<?php

class ComplimentaryController extends BaseController
{
    protected MasterRepository $repo;

    public function __construct(MasterRepository $repo)
    {
        $this->repo = $repo;
    }

    public function index()
    {
        AuthMiddleware::check();
        $this->render('complimentaries.index', [
            'complimentaries' => $this->repo->getComplimentaries()
        ]);
    }

    public function edit()
    {
        AuthMiddleware::check();
        $id = $this->query('id');
        if (!$id) {
            $this->redirect('complimentaries');
        }

        $complimentary = $this->repo->getComplimentaryById($id);
        if (!$complimentary) {
            $this->redirect('complimentaries');
        }

        $this->render('complimentaries.form', ['complimentary' => $complimentary]);
    }

    public function update()
    {
        AuthMiddleware::check();
        $id = $this->request('id');
        if ($id) {
            $this->repo->updateComplimentary($id, $this->request());
        }
        $this->redirect('/complimentaries');
    }

    public function toggleStatus()
    {
        AuthMiddleware::check();
        $id = $this->request('id');
        if ($id) {
            $this->repo->toggleComplimentaryStatus($id);
            $this->jsonResponse(['success' => true]);
        } else {
            $this->jsonResponse(['success' => false]);
        }
    }
}
