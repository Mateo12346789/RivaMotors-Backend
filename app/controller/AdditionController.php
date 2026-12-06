<?php
class AdditionController extends Controller{
    // GET index.php?route=additions, admins also see inactive additions
    public function index(){
        $this->requirePermission('view_cars');
        $this->json((new AdditionModel())->all(!$this->can('manage_additions')));
    }

    // POST index.php?route=addition/create
    public function create(){
        $this->requirePermission('manage_additions');
        $additionModel = new AdditionModel();
        $id = $additionModel->create($this->additionInput());
        $this->json($additionModel->find($id), 201);
    }

    // POST index.php?route=addition/update&id=3, send is_active=false to hide an addition
    public function update(){
        $this->requirePermission('manage_additions');
        $additionModel = new AdditionModel();
        if (!$additionModel->find($this->id())) {
            $this->error('Addition not found', 404);
        }
        $additionModel->update($this->id(), $this->additionInput());
        $this->json($additionModel->find($this->id()));
    }

    private function additionInput(){
        $data = $this->input();
        $this->requireFields($data, ['name', 'price']);
        if (!is_numeric($data['price']) || $data['price'] < 0) {
            $this->error("Field 'price' must be a number 0 or higher", 422);
        }
        return [
            'name'        => $data['name'],
            'description' => ($data['description'] ?? '') === '' ? null : $data['description'],
            'price'       => $data['price'],
            'is_active'   => filter_var($data['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
        ];
    }
}
