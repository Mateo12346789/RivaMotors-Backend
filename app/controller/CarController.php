<?php
class CarController extends Controller{
    // GET index.php?route=cars&brand=BMW&max_price=30000 (filters in CarModel::FILTERS)
    public function index(){
        $this->requirePermission('view_cars');
        $filters = $_GET + ['status' => 'available']; // customers only see cars for sale, unless ?status= is given
        $this->json((new CarModel())->all($filters));
    }

    // GET index.php?route=car&id=5
    public function show(){
        $this->requirePermission('view_cars');
        $carModel = new CarModel();
        $car = $carModel->find($this->id());
        if (!$car) {
            $this->error('Car not found', 404);
        }
        $car['images'] = $carModel->images($car['id']);
        $car['additions'] = $carModel->additions($car['id']);
        $this->json($car);
    }

    // POST index.php?route=car/create
    public function create(){
        $this->requirePermission('manage_cars');
        $carModel = new CarModel();
        $id = $carModel->create($this->carInput(), $_SESSION['user_id']);
        $this->json($carModel->find($id), 201);
    }

    // POST index.php?route=car/update&id=5
    public function update(){
        $this->requirePermission('manage_cars');
        $car = $this->ownedCar($this->id());
        $carModel = new CarModel();
        $carModel->update($car['id'], $this->carInput($car));
        $this->json($carModel->find($car['id']));
    }

    // POST index.php?route=car/delete&id=5
    public function delete(){
        $this->requirePermission('manage_cars');
        $car = $this->ownedCar($this->id());
        $carModel = new CarModel();
        $images = $carModel->images($car['id']);
        $carModel->delete($car['id']); // fails with 409 if the car has sales
        foreach ($images as $image) {
            @unlink($image['image_url']);
        }
        $this->json(['message' => 'Car deleted']);
    }

    // POST index.php?route=car/image/upload&id=5 as form-data: image=<file>, is_primary=1 (optional)
    public function uploadImage(){
        $this->requirePermission('manage_cars');
        $car = $this->ownedCar($this->id());

        $file = $_FILES['image'] ?? null;
        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            $this->error("Field 'image' must be an uploaded file", 422);
        }
        if ($file['size'] > 5 * 1024 * 1024) {
            $this->error('Image must be smaller than 5 MB', 422);
        }
        // check the real file content, not the name the user sent
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $type = mime_content_type($file['tmp_name']);
        if (!isset($extensions[$type])) {
            $this->error('Image must be a jpg, png or webp', 422);
        }

        $path = 'public/uploads/' . bin2hex(random_bytes(8)) . '.' . $extensions[$type];
        if (!move_uploaded_file($file['tmp_name'], $path)) {
            $this->error('Could not save the image', 500);
        }

        $carModel = new CarModel();
        // the first image of a car is always primary
        $isPrimary = filter_var($_POST['is_primary'] ?? false, FILTER_VALIDATE_BOOLEAN) || !$carModel->images($car['id']);
        $carModel->addImage($car['id'], $path, $isPrimary);
        $this->json($carModel->images($car['id']), 201);
    }

    // POST index.php?route=car/image/delete&id=12 (id of the image)
    public function deleteImage(){
        $this->requirePermission('manage_cars');
        $carModel = new CarModel();
        $image = $carModel->findImage($this->id());
        if (!$image) {
            $this->error('Image not found', 404);
        }
        $this->ownedCar($image['car_id']);
        $carModel->deleteImage($image['id']);
        @unlink($image['image_url']);
        $this->json(['message' => 'Image deleted']);
    }

    // POST index.php?route=car/additions&id=5 with {"addition_ids": [1, 2]}, replaces the car's additions
    public function setAdditions(){
        $this->requirePermission('manage_cars');
        $car = $this->ownedCar($this->id());
        $ids = (array) ($this->input()['addition_ids'] ?? []);
        $carModel = new CarModel();
        $carModel->setAdditions($car['id'], $ids);
        $this->json($carModel->additions($car['id']));
    }

    // salesmen can only change their own cars, admins can change all cars
    private function ownedCar($id){
        $car = (new CarModel())->find($id);
        if (!$car) {
            $this->error('Car not found', 404);
        }
        if ($car['salesman_id'] != $_SESSION['user_id'] && !$this->can('manage_all_cars')) {
            $this->error('This is not your car', 403);
        }
        return $car;
    }

    // checks the request body and returns exactly the fields CarModel needs
    private function carInput($existing = []){
        $data = $this->input();
        $this->requireFields($data, ['brand', 'model', 'production_year', 'mileage', 'transmission', 'is_used',
                                     'car_category', 'engine_type', 'price', 'description']);

        foreach (['production_year', 'mileage', 'horsepower', 'number_of_gears', 'previous_owners', 'price'] as $field) {
            if (isset($data[$field]) && $data[$field] !== '' && (!is_numeric($data[$field]) || !is_finite((float) $data[$field]) || $data[$field] < 0)) {
                $this->error("Field '$field' must be a number 0 or higher", 422);
            }
        }
        if (!empty($data['vin']) && (!is_string($data['vin']) || strlen($data['vin']) !== 17)) {
            $this->error('VIN must be exactly 17 characters', 422);
        }
        foreach (['brand' => 50, 'model' => 50, 'transmission' => 30, 'car_category' => 50, 'engine_type' => 50, 'description' => 65535] as $field => $max) {
            if (!is_string($data[$field]) || mb_strlen($data[$field]) > $max) {
                $this->error("Field '$field' must be text of at most $max characters", 422);
            }
        }
        foreach (['production_year', 'mileage', 'horsepower', 'number_of_gears', 'previous_owners'] as $field) {
            if (isset($data[$field]) && $data[$field] !== '' && filter_var($data[$field], FILTER_VALIDATE_INT) === false) {
                $this->error("Field '$field' must be an integer", 422);
            }
        }
        $isUsed = filter_var($data['is_used'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($isUsed === null) {
            $this->error("Field 'is_used' must be a boolean", 422);
        }
        foreach (['variant', 'colour', 'engine', 'drivetrain', 'consumption', 'cutout_url'] as $field) {
            if (isset($data[$field]) && (!is_string($data[$field]) || mb_strlen($data[$field]) > ($field === 'cutout_url' ? 500 : 100))) {
                $this->error("Field '$field' is too long or is not text", 422);
            }
        }
        if (!empty($data['cutout_url'])) {
            $url = filter_var($data['cutout_url'], FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $data['cutout_url']);
            $path = preg_match('#^(?:public/uploads|images)/[a-zA-Z0-9._/-]+$#D', $data['cutout_url']) && strpos($data['cutout_url'], '..') === false;
            if (!$url && !$path) {
                $this->error('Cutout must be an HTTP image URL or a path in images/ or public/uploads/', 422);
            }
        }
        if (array_key_exists('equipment', $data)) {
            if (!is_array($data['equipment']) || array_values($data['equipment']) !== $data['equipment']) {
                $this->error('Equipment must be an array of strings', 422);
            }
            foreach ($data['equipment'] as $item) {
                if (!is_string($item)) {
                    $this->error('Equipment must be an array of strings', 422);
                }
            }
            $data['equipment'] = json_encode($data['equipment'], JSON_UNESCAPED_UNICODE);
        }

        $car = [];
        foreach (CarModel::FIELDS as $field) {
            $value = array_key_exists($field, $data) ? $data[$field] : ($existing[$field] ?? null);
            $car[$field] = $value === '' ? null : $value;
        }
        $car['is_used'] = $isUsed ? 1 : 0;
        return $car;
    }
}
