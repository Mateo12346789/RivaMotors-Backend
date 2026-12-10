<?php
namespace App\Http\Controllers;

use App\Repositories\AdditionRepository;

// Extras that can be bought with a car. Anyone sees the active ones, admins manage them (manage_additions).
class AdditionController extends Controller{
    // GET /api/v1/additions.json, every extra that is for sale
    public function index(){
        $data = array_map([$this, 'addition'], (new AdditionRepository())->all(true));
        $this->respond(['data' => $data, 'meta' => ['total' => count($data)]]);
    }

    // GET /api/v1/additions/all.json, also the extras that are switched off
    public function all(){
        $this->requirePermission('manage_additions');
        $data = array_map([$this, 'format'], (new AdditionRepository())->all(false));
        $this->respond(['data' => $data, 'meta' => ['total' => count($data)]]);
    }

    // POST /api/v1/additions {"name", "description", "price", "is_active"}
    public function create(){
        $this->requirePermission('manage_additions');
        $additionRepository = new AdditionRepository();
        $id = $additionRepository->create($this->additionInput());
        $this->respond(['data' => $this->format($additionRepository->find($id))], 201);
    }

    // POST /api/v1/additions/{id}/update, send "is_active": false to hide an extra
    // (there is no delete: old sales point to their extras)
    public function update($id){
        $this->requirePermission('manage_additions');
        $additionRepository = new AdditionRepository();
        if (!$additionRepository->find($id)) {
            $this->fail('not_found', 'Addition not found.', 404);
        }
        $additionRepository->update($id, $this->additionInput());
        $this->respond(['data' => $this->format($additionRepository->find($id))]);
    }

    private function format($addition){
        return $this->addition($addition) + ['is_active' => (bool) $addition['is_active']];
    }

    private function additionInput(){
        $data = (array) $this->body();
        $this->requireFields($data, ['name', 'price']);
        if (!is_string($data['name']) || mb_strlen($data['name']) > 100) {
            $this->invalid('name', "Field 'name' must be text of at most 100 characters.");
        }
        if (isset($data['description']) && !is_string($data['description'])) {
            $this->invalid('description', "Field 'description' must be text.");
        }
        if (!is_numeric($data['price']) || $data['price'] < 0) {
            $this->invalid('price', "Field 'price' must be a number 0 or higher.");
        }
        return [
            'name' => $data['name'],
            'description' => ($data['description'] ?? '') === '' ? null : $data['description'],
            'price' => $data['price'],
            'is_active' => filter_var($data['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
        ];
    }
}
