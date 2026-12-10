<?php
namespace App\Http\Controllers;

use App\Repositories\CarRepository;

// Helpers for the staff screens (back office): who is logged in, their cars, and one car for the edit form
class BackofficeController extends Controller {
    const STAFF_PERMISSIONS = ['manage_cars', 'manage_all_cars', 'manage_additions', 'manage_users'];

    // GET /api/v1/backoffice/me, the logged-in staff member and what they may do
    public function me(){
        $user = $this->requireUser();
        $permissions = array_values(array_filter(self::STAFF_PERMISSIONS, fn($permission) => $this->can($user, $permission)));
        if (!$permissions) {
            $this->fail('forbidden', 'A staff account is required.', 403);
        }
        $this->respond(['data' => $user + ['permissions' => $permissions]]);
    }

    // GET /api/v1/backoffice/cars, a salesman's own cars, or every car for admins
    public function inventory(){
        $user = $this->requirePermission('manage_cars');
        $query = (new CarRepository())->query();
        if (!$this->can($user, 'manage_all_cars')) {
            $query->where('salesman_id', $user['id']);
        }
        $this->respond(['data' => $query->orderByDesc('id')->get()->toArray()]);
    }

    // GET /api/v1/backoffice/cars/{id}, the raw car for the edit form
    public function edit($id){
        $car = $this->ownedCar($id);
        $carRepository = new CarRepository();
        $this->respond(['data' => $car + [
            'equipment' => $carRepository->equipment($id),
            'addition_ids' => array_column($carRepository->additions($id), 'id'),
        ]]);
    }
}
