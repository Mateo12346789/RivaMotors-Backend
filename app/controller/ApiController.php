<?php

class ApiController extends Controller
{
    const SORTS = ['newest', 'price_asc', 'price_desc', 'mileage_asc', 'year_desc'];
    const FUELS = ['petrol', 'diesel', 'hybrid', 'electric'];
    const BODIES = ['suv', 'estate', 'hatchback', 'saloon'];

    private $base;
    private $website;

    public function __construct(){
        $config = parse_ini_file(__DIR__ . '/../config/config.ini', true)['api'];
        $this->base = rtrim(getenv('API_BASE_URL') ?: $config['base_url'], '/');
        $this->website = rtrim(getenv('WEBSITE_URL') ?: $config['website_url'], '/');
    }

    public function dispatch($path){
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Accept');
        header('Access-Control-Expose-Headers: Location');
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');

        $routes = [
            '/api/v1/index.json' => ['GET', 'info'],
            '/api/v1/cars.json' => ['GET', 'cars'],
            '/api/v1/additions.json' => ['GET', 'additions'],
            '/api/v1/filters.json' => ['GET', 'filters'],
            '/api/v1/sales' => ['POST', 'sale'],
        ];
        $slug = null;
        if (preg_match('#^/api/v1/cars/([a-z0-9-]+)(?:/(additions|finance))?\.json$#D', $path, $match)) {
            $slug = $match[1];
            $route = ['GET', isset($match[2]) && $match[2] !== '' ? $match[2] : 'car'];
        } else {
            $route = $routes[$path] ?? null;
        }
        if (!$route) {
            $this->fail('not_found', 'API endpoint not found.', 404);
        }
        header('Allow: ' . $route[0] . ', OPTIONS');
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(204);
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== $route[0]) {
            $this->fail('method_not_allowed', 'Use ' . $route[0] . ' for this endpoint.', 405);
        }
        $this->{$route[1]}($slug);
    }

    public function fail($code, $message, $status, $details = []){
        $error = ['code' => $code, 'message' => $message];
        if ($details) {
            $error['details'] = $details;
        }
        $this->respond(['error' => $error], $status);
    }

    private function respond($body, $status = 200){
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        exit;
    }

    private function info(){
        $this->respond([
            'name' => 'Riva Motors API', 'version' => '1.0.0',
            'documentation' => $this->website . '/api-docs/', 'openapi' => $this->website . '/api/openapi.yaml',
            'endpoints' => ['GET /api/v1/cars.json', 'GET /api/v1/cars/{slug}.json',
                            'GET /api/v1/cars/{slug}/additions.json', 'GET /api/v1/cars/{slug}/finance.json',
                            'GET /api/v1/additions.json', 'GET /api/v1/filters.json', 'POST /api/v1/sales'],
        ]);
    }

    private function cars(){
        $rules = [
            'brand' => null, 'body' => self::BODIES, 'fuel' => self::FUELS,
            'gearbox' => ['automatic', 'manual'], 'condition' => ['new', 'used'],
            'status' => ['for_sale', 'available', 'reserved', 'sold', 'all'], 'sort' => self::SORTS,
        ];
        $query = $this->query($rules, ['min_price' => 0, 'max_price' => 0, 'max_mileage' => 0, 'year_from' => 1990]);
        $sort = $query['sort'] ?? 'newest';
        $status = $query['status'] ?? 'for_sale';
        unset($query['sort'], $query['status']);
        $cars = (new CarModel())->publicStock($query, $sort, $status);
        $this->respond(['data' => array_map([$this, 'summary'], $cars),
                        'meta' => ['total' => count($cars), 'sort' => $sort, 'filters' => (object) $query, 'status' => $status]]);
    }

    private function query($enums, $integers){
        $values = [];
        $errors = [];
        foreach (array_merge(array_keys($enums), array_keys($integers)) as $key) {
            if (!array_key_exists($key, $_GET)) {
                continue;
            }
            $value = $_GET[$key];
            if (!is_string($value) || trim($value) === '') {
                $errors[$key] = ['Use a nonempty value.'];
            } elseif (isset($integers[$key])) {
                $integer = filter_var($value, FILTER_VALIDATE_INT);
                if ($integer === false || $integer < $integers[$key]) {
                    $errors[$key] = ['Use an integer of at least ' . $integers[$key] . '.'];
                } else {
                    $values[$key] = $integer;
                }
            } else {
                $items = $key === 'fuel' ? explode(',', $value) : [$value];
                if ($enums[$key] !== null && array_diff($items, $enums[$key])) {
                    $errors[$key] = ['Use ' . implode(', ', $enums[$key]) . '.'];
                } else {
                    $values[$key] = $value;
                }
            }
        }
        if ($errors) {
            $this->fail('invalid_query', 'Some query parameters are not valid.', 422, $errors);
        }
        return $values;
    }

    private function findCar($slug){
        $car = (new CarModel())->findBySlug($slug);
        if (!$car) {
            $this->fail('car_not_found', 'No car with the slug "' . $slug . '".', 404);
        }
        return $car;
    }

    private function car($slug){
        $car = $this->findCar($slug);
        $images = (new CarModel())->images($car['id']);
        $car['primary_image'] = $images[0]['image_url'] ?? null;
        $data = $this->summary($car);
        $data['images']['gallery'] = array_map(function ($image) { return $this->imageUrl($image['image_url']); }, $images);
        foreach (['vin', 'engine', 'drivetrain', 'consumption', 'description'] as $field) {
            if ($car[$field] !== null) {
                $data[$field] = $car[$field];
            }
        }
        $data['number_of_gears'] = (int) $car['number_of_gears'];
        $data['previous_owners'] = (int) $car['previous_owners'];
        $data['equipment'] = json_decode($car['equipment'] ?? '[]', true) ?? [];
        $data['salesperson'] = $this->salesperson($car);
        $data['additions'] = $this->carAdditions($car);
        $data['finance_example'] = $this->quote($data['price']['amount']);
        $this->respond(['data' => $data]);
    }

    private function summary($car){
        $price = (int) round($car['price']);
        $images = ['cutout' => $car['cutout_url'] ? $this->imageUrl($car['cutout_url']) : null];
        if (!empty($car['primary_image'])) {
            $images['main'] = $this->imageUrl($car['primary_image']);
        }
        return [
            'id' => (int) $car['id'], 'slug' => $car['slug'], 'brand' => $car['brand'], 'model' => $car['model'],
            'variant' => $car['variant'] ?? '', 'title' => $car['production_year'] . ' ' . $car['brand'] . ' ' . $car['model'],
            'production_year' => (int) $car['production_year'], 'condition' => $car['is_used'] ? 'used' : 'new',
            'mileage_km' => (int) $car['mileage'], 'engine_type' => $car['engine_type'], 'transmission' => $car['transmission'],
            'horsepower' => (int) $car['horsepower'], 'car_category' => $car['car_category'] === 'sedan' ? 'saloon' : $car['car_category'],
            'colour' => $car['colour'] ?? '', 'price' => $this->price($price), 'monthly_from' => $this->quote($price)['monthly_payment'],
            'status' => $car['status'], 'listed_at' => (new DateTimeImmutable($car['created_at'], new DateTimeZone('UTC')))->format(DATE_ATOM),
            'images' => $images, 'links' => ['self' => $this->base . '/api/v1/cars/' . $car['slug'] . '.json',
                                          'web' => $this->website . '/cars/' . $car['slug']],
        ];
    }

    private function price($amount){
        return ['amount' => (int) round($amount), 'currency' => 'EUR', 'vat_included' => true, 'vat_rate' => 25];
    }

    private function imageUrl($path){
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        return (strpos(ltrim($path, '/'), 'public/') === 0 ? $this->base : $this->website) . '/' . ltrim($path, '/');
    }

    private function salesperson($car){
        $user = $car['salesman_id'] ? (new UserModel())->find($car['salesman_id']) : false;
        return $user ? ['id' => (int) $user['id'], 'name' => $user['first_name'] . ' ' . $user['last_name']] : null;
    }

    private function addition($addition){
        return ['id' => (int) $addition['id'], 'name' => $addition['name'], 'description' => $addition['description'] ?? '',
                'price' => $this->price($addition['price'])];
    }

    private function carAdditions($car){
        return array_map([$this, 'addition'], (new CarModel())->additions($car['id']));
    }

    private function additions($slug){
        $car = $slug !== null ? $this->findCar($slug) : null;
        $data = $car ? $this->carAdditions($car) : array_map([$this, 'addition'], (new AdditionModel())->all(true));
        $meta = ['total' => count($data)];
        if ($car) {
            $meta['car'] = $slug;
        }
        $this->respond(['data' => $data, 'meta' => $meta]);
    }

    private function finance($slug){
        $car = $this->findCar($slug);
        $query = $this->query(['months' => ['24', '36', '48', '60', '72']], ['deposit_percent' => 0]);
        if (($query['deposit_percent'] ?? 20) > 50) {
            $this->fail('invalid_query', 'Some query parameters are not valid.', 422, ['deposit_percent' => ['Use an integer from 0 to 50.']]);
        }
        $this->respond(['data' => $this->quote((int) round($car['price']), $query['deposit_percent'] ?? 20, (int) ($query['months'] ?? 60))]);
    }

    private function quote($price, $percent = 20, $months = 60){
        $deposit = (int) round($price * $percent / 100);
        $loan = $price - $deposit;
        $rate = 0.069 / 12;
        $monthly = (int) round($loan * $rate / (1 - pow(1 + $rate, -$months)));
        $total = $deposit + $monthly * $months;
        return ['car_price' => $price, 'currency' => 'EUR', 'apr_percent' => 6.9, 'deposit_percent' => $percent,
                'deposit' => $deposit, 'loan_amount' => $loan, 'months' => $months, 'monthly_payment' => $monthly,
                'total_payable' => $total, 'total_interest' => $total - $price, 'representative_example' => true];
    }

    private function filters(){
        $cars = (new CarModel())->publicStock([], 'newest', 'for_sale');
        $data = [];
        foreach (['makes' => 'brand', 'body' => 'car_category', 'fuel' => 'engine_type', 'gearbox' => 'transmission', 'condition' => 'is_used'] as $key => $field) {
            $counts = [];
            foreach ($cars as $car) {
                $value = $key === 'condition' ? ($car[$field] ? 'used' : 'new') : $car[$field];
                if ($key === 'body' && $value === 'sedan') {
                    $value = 'saloon';
                }
                $counts[$value] = ($counts[$value] ?? 0) + 1;
            }
            ksort($counts);
            $data[$key] = [];
            foreach ($counts as $value => $count) {
                $label = $key === 'makes' ? $value : ($value === 'suv' ? 'SUV' : ucfirst($value));
                $data[$key][] = ['value' => $value, 'label' => $label, 'count' => $count];
            }
        }
        $prices = array_map(function ($car) { return (int) round($car['price']); }, $cars);
        $years = array_map('intval', array_column($cars, 'production_year'));
        $data['price'] = ['min' => $prices ? min($prices) : null, 'max' => $prices ? max($prices) : null, 'currency' => 'EUR'];
        $data['production_year'] = ['min' => $years ? min($years) : null, 'max' => $years ? max($years) : null];
        $data['sort'] = self::SORTS;
        $this->respond(['data' => $data, 'meta' => ['cars_for_sale' => count($cars)]]);
    }

    private function sale(){
        // Validate the entire request before looking up stock, as required by the public contract.
        $data = json_decode(file_get_contents('php://input'));
        if (!is_object($data)) {
            $this->fail('validation_failed', 'Send a JSON object.', 422);
        }
        $errors = [];
        if (!isset($data->car) || !is_string($data->car) || !preg_match('/^[a-z0-9-]+$/D', $data->car) || strlen($data->car) > 180) {
            $errors['car'] = ['Use the car slug.'];
        }
        $buyer = isset($data->buyer) && is_object($data->buyer) ? (array) $data->buyer : [];
        foreach (['first_name' => 60, 'last_name' => 60, 'email' => 150, 'phone' => 30] as $field => $max) {
            if (!isset($buyer[$field]) || !is_string($buyer[$field]) || trim($buyer[$field]) === '' || mb_strlen($buyer[$field]) > $max) {
                $errors['buyer.' . $field] = ['Use a nonempty string, up to ' . $max . ' characters.'];
            } else {
                $buyer[$field] = trim($buyer[$field]);
            }
        }
        if (isset($buyer['email']) && is_string($buyer['email']) && !filter_var($buyer['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['buyer.email'] = ['Use a valid email address.'];
        }
        if (isset($buyer['phone']) && is_string($buyer['phone']) && mb_strlen($buyer['phone']) < 8) {
            $errors['buyer.phone'] = ['Use 8 to 30 characters.'];
        }
        $ids = property_exists($data, 'additions') ? $data->additions : [];
        if (!is_array($ids)) {
            $errors['additions'] = ['Use an array of integer IDs.'];
        } else {
            foreach ($ids as $id) {
                if (!is_int($id) || $id < 1) {
                    $errors['additions'] = ['Use an array of positive integer IDs.'];
                }
            }
        }
        $payment = isset($data->payment) && is_object($data->payment) ? (array) $data->payment : [];
        $number = isset($payment['card_number']) && is_string($payment['card_number']) ? str_replace(' ', '', $payment['card_number']) : '';
        $sum = 0;
        if (preg_match('/^[0-9]{16}$/D', $number)) {
            for ($i = 0; $i < 16; $i++) {
                $digit = (int) $number[$i] * ($i % 2 === 0 ? 2 : 1);
                $sum += $digit > 9 ? $digit - 9 : $digit;
            }
        }
        if (!preg_match('/^[0-9]{16}$/D', $number) || $sum === 0 || $sum % 10 !== 0) {
            $errors['payment.card_number'] = ['Use a valid 16-digit test card number.'];
        }
        $month = $payment['exp_month'] ?? null;
        $year = $payment['exp_year'] ?? null;
        if (!is_int($month) || $month < 1 || $month > 12) {
            $errors['payment.exp_month'] = ['Use a month from 1 to 12.'];
        }
        if (!is_int($year) || $year < 1000 || $year > 9999 || $year < (int) gmdate('Y') ||
            ($year === (int) gmdate('Y') && is_int($month) && $month < (int) gmdate('n'))) {
            $errors['payment.exp_year'] = ['The card has expired or its year is invalid.'];
        }
        if (!isset($payment['cvc']) || !is_string($payment['cvc']) || !preg_match('/^[0-9]{3,4}$/D', $payment['cvc'])) {
            $errors['payment.cvc'] = ['Use a 3 or 4 digit CVC.'];
        }
        if ($errors) {
            $this->fail('validation_failed', 'Some fields are missing or not valid.', 422, $errors);
        }
        $car = $this->findCar($data->car);
        if ($car['status'] !== 'available') {
            $this->fail('car_unavailable', 'This car is already reserved or sold.', 409);
        }
        $offered = array_column($this->carAdditions($car), null, 'id');
        $ids = array_values(array_unique($ids));
        $invalid = array_values(array_diff($ids, array_keys($offered)));
        if ($invalid) {
            $this->fail('addition_not_offered', 'Some extras are not offered for this car.', 422,
                        ['additions' => $invalid, 'offered' => array_keys($offered)]);
        }
        if ($number === '4000000000000002') {
            $this->fail('payment_declined', 'The card was declined and nothing was charged.', 402);
        }
        $additions = [];
        foreach ($ids as $id) {
            $additions[] = ['addition_id' => $id, 'name' => $offered[$id]['name'], 'price_at_purchase' => $offered[$id]['price']['amount']];
        }
        $base = (int) round($car['price']);
        $total = $base + array_sum(array_column($additions, 'price_at_purchase'));
        $id = 'RM-' . gmdate('Y') . '-' . strtoupper(bin2hex(random_bytes(5)));
        header('Location: ' . $this->base . '/api/v1/sales/' . $id);
        $this->respond(['data' => [
            'id' => $id, 'status' => 'requested', 'payment_status' => 'paid', 'payment_reference' => 'pi_' . bin2hex(random_bytes(10)),
            'requested_at' => gmdate(DATE_ATOM), 'car' => $this->summary($car),
            'buyer' => array_intersect_key($buyer, array_flip(['first_name', 'last_name', 'email', 'phone'])),
            'salesperson' => $this->salesperson($car), 'base_car_price' => $base, 'additions' => $additions,
            'total_price' => $total, 'vat_included' => round($total * 25 / 125, 2), 'currency' => 'EUR',
            'card' => ['brand' => $number[0] === '4' ? 'visa' : ($number[0] === '5' || $number[0] === '2' ? 'mastercard' : 'unknown'),
                       'last4' => substr($number, -4)], 'stored' => false,
        ]], 201);
    }
}
