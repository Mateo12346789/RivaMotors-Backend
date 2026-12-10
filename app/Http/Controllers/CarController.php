<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Repositories\CarRepository;

// Cars. Anyone can look at them (the endpoints from the API documentation),
// salesmen add and change their own cars, admins every car.
class CarController extends Controller{
    const SORTS = ['newest', 'price_asc', 'price_desc', 'mileage_asc', 'year_desc'];

    // GET /api/v1/cars.json?fuel=hybrid,electric&max_price=30000&sort=price_asc
    public function index(){
        $filters = $this->query([
            'brand' => null, // null: any text
            'body' => CarRepository::BODIES,
            'fuel' => CarRepository::FUELS,
            'gearbox' => CarRepository::GEARBOXES,
            'condition' => ['new', 'used'],
            'status' => ['for_sale', 'available', 'reserved', 'sold', 'all'],
            'sort' => self::SORTS,
            'min_price' => 0, // a number: a whole number of at least this
            'max_price' => 0,
            'max_mileage' => 0,
            'year_from' => 1990,
        ]);
        $sort = $filters['sort'] ?? 'newest';
        $status = $filters['status'] ?? 'for_sale';
        unset($filters['sort'], $filters['status']);

        $cars = (new CarRepository())->publicStock($filters, $sort, $status);
        $this->respond([
            'data' => array_map([$this, 'summary'], $cars),
            'meta' => ['total' => count($cars), 'sort' => $sort, 'filters' => (object) $filters, 'status' => $status],
        ]);
    }

    // GET /api/v1/cars/{slug}.json
    public function show($slug){
        $this->detail($this->findCar($slug));
    }

    // GET /api/v1/cars/{slug}/additions.json, the extras this car can get
    public function additions($slug){
        $car = $this->findCar($slug);
        $data = $this->offeredAdditions($car['id']);
        $this->respond(['data' => $data, 'meta' => ['total' => count($data), 'car' => $slug]]);
    }

    // GET /api/v1/cars/{slug}/finance.json?deposit_percent=30&months=36
    public function finance($slug){
        $car = $this->findCar($slug);
        $query = $this->query(['months' => ['24', '36', '48', '60', '72'], 'deposit_percent' => 0]);
        $percent = $query['deposit_percent'] ?? 20;
        if ($percent > 50) {
            $this->fail('invalid_query', 'Some query parameters are not valid.', 422, ['deposit_percent' => ['Use an integer from 0 to 50.']]);
        }
        $this->respond(['data' => $this->quote((int) round($car['price']), $percent, (int) ($query['months'] ?? 60))]);
    }

    // GET /api/v1/filters.json, the values a search form can offer and how many cars for sale have each
    public function filters(){
        $carRepository = new CarRepository();
        $stats = $carRepository->forSaleStats();
        $this->respond([
            'data' => [
                'makes' => $this->options($carRepository->countForSale('brand')),
                'body' => $this->options($carRepository->countForSale('car_category'), CarRepository::BODIES),
                'fuel' => $this->options($carRepository->countForSale('engine_type'), CarRepository::FUELS),
                'gearbox' => $this->options($carRepository->countForSale('transmission')),
                'condition' => $this->options($carRepository->countForSale('condition'), ['used', 'new']),
                'price' => ['min' => $this->number($stats['min_price']), 'max' => $this->number($stats['max_price']), 'currency' => 'EUR'],
                'production_year' => ['min' => $this->number($stats['min_year']), 'max' => $this->number($stats['max_year'])],
                'sort' => self::SORTS,
            ],
            'meta' => ['cars_for_sale' => (int) $stats['cars']],
        ]);
    }

    // POST /api/v1/cars, the logged-in salesman becomes the car's salesman;
    // an admin can give the car to a member of the sales team with "salesman_id"
    public function create(){
        $user = $this->requirePermission('manage_cars');
        $salesmanId = $user['id'];
        $chosen = $this->body()->salesman_id ?? null;
        if ($chosen !== null && $chosen !== '' && $this->can($user, 'manage_all_cars')) {
            $person = User::with('role')->find(filter_var($chosen, FILTER_VALIDATE_INT) ?: 0);
            if (!$person || !$this->can(['role' => $person->role->name], 'manage_cars')) {
                $this->invalid('salesman_id', 'Choose a member of the sales team.');
            }
            $salesmanId = $person->id;
        }
        $carRepository = new CarRepository();
        $id = $carRepository->create($this->carInput(), $salesmanId);
        $this->detail($carRepository->find($id), 201);
    }

    // POST /api/v1/cars/{id}/update, fields you don't send keep their value
    public function update($id){
        $car = $this->ownedCar($id);
        $carRepository = new CarRepository();
        $carRepository->update($car['id'], $this->carInput($car));
        $this->detail($carRepository->find($car['id']));
    }

    // POST /api/v1/cars/{id}/delete, fails with 409 when the car has sales
    public function delete($id){
        $car = $this->ownedCar($id);
        $carRepository = new CarRepository();
        $images = $carRepository->images($car['id']);
        $carRepository->delete($car['id']);
        foreach ($images as $image) {
            $this->deleteUpload($image['image_url']);
        }
        $this->respond(['data' => ['message' => 'Car deleted.']]);
    }

    // POST /api/v1/cars/{id}/additions {"addition_ids": [1, 2]}, replaces the extras the car offers
    public function setAdditions($id){
        $car = $this->ownedCar($id);
        $ids = $this->body()->addition_ids ?? [];
        if (!is_array($ids)) {
            $this->invalid('addition_ids', 'Use an array of addition IDs.');
        }
        // every id must be an extra that exists, or the car would silently lose its extras
        validator(['addition_ids'=>$ids], ['addition_ids'=>'array','addition_ids.*'=>'integer|min:1|distinct|exists:Additions,id'])->validate();
        (new CarRepository())->setAdditions($car['id'], $ids);
        $this->respond(['data' => $this->offeredAdditions($car['id'])]);
    }

    // everything about one car, as in GET /api/v1/cars/{slug}.json
    private function detail($car, $status = 200){
        $carRepository = new CarRepository();
        $data = $this->summary($car);
        $data['images']['gallery'] = [];
        foreach ($carRepository->images($car['id']) as $image) {
            $data['images']['gallery'][] = $this->imageUrl($image['image_url']);
        }
        foreach (['vin', 'engine', 'drivetrain', 'consumption', 'description'] as $field) {
            if ($car[$field] !== null) { // empty fields are left out
                $data[$field] = $car[$field];
            }
        }
        $data['number_of_gears'] = (int) $car['number_of_gears'];
        $data['previous_owners'] = (int) $car['previous_owners'];
        $data['equipment'] = $carRepository->equipment($car['id']);
        $data['salesperson'] = $this->salesperson($car);
        $data['additions'] = $this->offeredAdditions($car['id']);
        $data['finance_example'] = $this->quote($data['price']['amount']);
        $this->respond(['data' => $data], $status);
    }

    private function offeredAdditions($carId){
        return array_map([$this, 'addition'], (new CarRepository())->additions($carId));
    }

    // checks ?name=value against $rules and returns the values; any problem → 422 listing every problem
    private function query($rules){
        $values = [];
        $errors = [];
        foreach ($rules as $name => $rule) {
            if (!request()->query->has($name)) {
                continue;
            }
            $value = request()->query($name);
            if ($name === 'year_from' && is_scalar($value) && is_numeric($value) && $value > 2100) {
                $errors[$name] = ['Use a year from 1990 to 2100.'];
                continue;
            }
            $items = $name === 'fuel' && is_string($value) ? explode(',', $value) : [$value]; // only fuel may have several
            if (!is_string($value) || trim($value) === '') {
                $errors[$name] = ['Use a nonempty value.'];
            } elseif (is_int($rule) && filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $rule]]) === false) {
                $errors[$name] = ['Use an integer of at least ' . $rule . '.'];
            } elseif (is_array($rule) && array_diff($items, $rule)) {
                $errors[$name] = ['Use ' . implode(', ', $rule) . '.'];
            } else {
                $values[$name] = is_int($rule) ? (int) $value : $value;
            }
        }
        if ($errors) {
            $this->fail('invalid_query', 'Some query parameters are not valid.', 422, $errors);
        }
        return $values;
    }

    // ['diesel' => 4, 'petrol' => 4] → [{"value": "diesel", "label": "Diesel", "count": 4}, …]
    // in the order of $order, or A to Z like the live site (Škoda comes after Volkswagen there)
    private function options($counts, $order = null){
        if (!$order) {
            ksort($counts);
            $order = array_keys($counts);
        }
        $options = [];
        foreach ($order as $value) {
            if (isset($counts[$value])) {
                $options[] = ['value' => $value, 'label' => $value === 'suv' ? 'SUV' : ucfirst($value), 'count' => (int) $counts[$value]];
            }
        }
        return $options;
    }

    // whole euros or years, or null when there are no cars for sale
    private function number($value){
        return $value === null ? null : (int) round($value);
    }

    // checks the request body and returns exactly the fields CarRepository needs; $existing = the car before an update
    private function carInput($existing = []){
        $data = (array) $this->body() + $existing;
        $this->requireFields($data, ['brand', 'model', 'production_year', 'mileage', 'transmission', 'is_used',
                                     'car_category', 'engine_type', 'price', 'description']);

        foreach (['production_year', 'mileage', 'horsepower', 'number_of_gears', 'previous_owners'] as $field) {
            if (isset($data[$field]) && filter_var($data[$field], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) === false) {
                $this->invalid($field, "Field '$field' must be a whole number 0 or higher.");
            }
        }
        if (!is_numeric($data['price']) || $data['price'] < 0) {
            $this->invalid('price', "Field 'price' must be a number 0 or higher.");
        }
        foreach (['transmission' => CarRepository::GEARBOXES, 'engine_type' => CarRepository::FUELS, 'car_category' => CarRepository::BODIES] as $field => $allowed) {
            if (!in_array($data[$field], $allowed, true)) { // only the values the API documentation knows
                $this->invalid($field, "Field '$field' must be one of: " . implode(', ', $allowed) . '.');
            }
        }
        foreach (['brand' => 50, 'model' => 50, 'description' => 65535, 'variant' => 100, 'colour' => 100,
                  'engine' => 100, 'drivetrain' => 100, 'consumption' => 100, 'cutout_url' => 500] as $field => $max) {
            if (isset($data[$field]) && (!is_string($data[$field]) || mb_strlen($data[$field]) > $max)) {
                $this->invalid($field, "Field '$field' must be text of at most $max characters.");
            }
        }
        if (!empty($data['vin']) && (!is_string($data['vin']) || strlen($data['vin']) !== 17)) {
            $this->invalid('vin', 'The VIN must be exactly 17 characters.');
        }
        if (!empty($data['cutout_url'])) {
            $url = preg_match('#^https?://#i', $data['cutout_url']) && filter_var($data['cutout_url'], FILTER_VALIDATE_URL);
            $path = preg_match('#^(?:public/uploads|images)/[a-zA-Z0-9._/-]+$#D', $data['cutout_url']) && strpos($data['cutout_url'], '..') === false;
            if (!$url && !$path) {
                $this->invalid('cutout_url', 'Use a web address, or a path in images/ or public/uploads/.');
            }
        }
        $isUsed = filter_var($data['is_used'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($isUsed === null) {
            $this->invalid('is_used', "Field 'is_used' must be true or false.");
        }
        if (isset($data['equipment']) && (!is_array($data['equipment']) || array_filter($data['equipment'], function ($item) {
                return !is_string($item) || trim($item) === '' || mb_strlen($item) > 100; }))) {
            $this->invalid('equipment', 'Equipment must be a list of texts of at most 100 characters.');
        }

        $car = [];
        foreach (CarRepository::FIELDS as $field) {
            $car[$field] = ($data[$field] ?? '') === '' ? null : $data[$field];
        }
        $car['is_used'] = $isUsed ? 1 : 0;
        if (isset($data['equipment'])) {
            $car['equipment'] = $data['equipment'];
        }
        return $car;
    }
}
