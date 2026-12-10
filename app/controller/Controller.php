<?php
// Parent of every controller. Everything here is shared: the answer format of the API documentation,
// the login by token, permission checks, and a car in the format the documentation describes.
class Controller{
    protected $base;    // this backend's address, for links to itself
    protected $website; // the frontend's live site, for car pages and photos

    public function __construct(){
        $config = parse_ini_file(__DIR__ . '/../config/config.ini', true)['api'];
        $this->base = rtrim(getenv('API_BASE_URL') ?: $config['base_url'], '/');
        $this->website = rtrim(getenv('WEBSITE_URL') ?: $config['website_url'], '/');
    }

    // sent with every answer; Access-Control-* (CORS) lets the frontend's website call the API from the browser
    public static function headers(){
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Accept, Authorization');
        header('Access-Control-Expose-Headers: Location');
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
    }

    // GET /api/v1/index.json
    public function info(){
        $this->respond([
            'name' => 'Riva Motors API',
            'version' => '1.0.0',
            'documentation' => $this->website . '/api-docs/',
            'openapi' => $this->website . '/api/openapi.yaml',
            'endpoints' => ['GET /api/v1/cars.json', 'GET /api/v1/cars/{slug}.json',
                            'GET /api/v1/cars/{slug}/additions.json', 'GET /api/v1/cars/{slug}/finance.json',
                            'GET /api/v1/additions.json', 'GET /api/v1/filters.json', 'POST /api/v1/sales',
                            'POST /api/v1/register', 'POST /api/v1/login', 'POST /api/v1/logout'],
        ]);
    }

    // every error looks like {"error": {"code": "car_not_found", "message": "…", "details": {…}}}
    public function fail($code, $message, $status, $details = []){
        $error = ['code' => $code, 'message' => $message];
        if ($details) {
            $error['details'] = $details;
        }
        $this->respond(['error' => $error], $status);
    }

    // a 422 about one field: invalid('mileage', 'Use a number 0 or higher.')
    protected function invalid($field, $message){
        $this->fail('validation_failed', $message, 422, [$field => [$message]]);
    }

    protected function respond($body, $status = 200){
        http_response_code($status);
        echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        exit;
    }

    // the request body as an object, the API takes JSON
    protected function body(){
        $data = json_decode(file_get_contents('php://input'));
        if (!is_object($data)) {
            $this->fail('validation_failed', 'Send a JSON object.', 422);
        }
        return $data;
    }

    // stops with 422 when one of $fields is missing or empty in the (array) body
    protected function requireFields($data, $fields){
        foreach ($fields as $field) {
            if (!isset($data[$field]) || !is_scalar($data[$field]) || (is_string($data[$field]) && trim($data[$field]) === '')) {
                $this->invalid($field, "Field '$field' is required.");
            }
        }
    }

    // the logged-in user, from the "Authorization: Bearer <token>" header
    protected function requireUser(){
        // MAMP's FastCGI only passes the header through .htaccess, as REDIRECT_HTTP_AUTHORIZATION
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? array_change_key_case(getallheaders())['authorization'] ?? '';
        $user = false;
        if (preg_match('/^Bearer ([a-f0-9]{64})$/D', $header, $match)) {
            $user = (new UserModel())->findByToken($match[1]);
        }
        if (!$user) {
            $this->fail('unauthenticated', 'Log in or register first.', 401);
        }
        return $user;
    }

    // the logged-in user, if their role has $permission (RolePermissions table)
    protected function requirePermission($permission){
        $user = $this->requireUser();
        if (!$this->can($user, $permission)) {
            $this->fail('forbidden', 'You are not allowed to do this.', 403);
        }
        return $user;
    }

    protected function can($user, $permission){
        return (new UserModel())->hasPermission($user['role'], $permission);
    }

    protected function findCar($slug){
        $car = (new CarModel())->findBySlug($slug);
        if (!$car) {
            $this->fail('car_not_found', 'No car with the slug "' . $slug . '".', 404);
        }
        return $car;
    }

    // salesmen may only change their own cars, admins every car (manage_all_cars)
    protected function ownedCar($id){
        $user = $this->requirePermission('manage_cars');
        $car = (new CarModel())->find($id);
        if (!$car) {
            $this->fail('not_found', 'Car not found.', 404);
        }
        if ($car['salesman_id'] != $user['id'] && !$this->can($user, 'manage_all_cars')) {
            $this->fail('forbidden', 'This is not your car.', 403);
        }
        return $car;
    }

    // a car in the format of the API documentation, used for car lists, one car, favorites and sales
    protected function summary($car){
        $price = (int) round($car['price']);
        $images = ['cutout' => $car['cutout_url'] ? $this->imageUrl($car['cutout_url']) : null];
        if ($car['primary_image']) {
            $images['main'] = $this->imageUrl($car['primary_image']);
        }
        return [
            'id' => (int) $car['id'],
            'slug' => $car['slug'],
            'brand' => $car['brand'],
            'model' => $car['model'],
            'variant' => $car['variant'] ?? '',
            'title' => $car['production_year'] . ' ' . $car['brand'] . ' ' . $car['model'],
            'production_year' => (int) $car['production_year'],
            'condition' => $car['is_used'] ? 'used' : 'new',
            'mileage_km' => (int) $car['mileage'],
            'engine_type' => $car['engine_type'],
            'transmission' => $car['transmission'],
            'horsepower' => (int) $car['horsepower'],
            'car_category' => $car['car_category'],
            'colour' => $car['colour'] ?? '',
            'price' => $this->price($price),
            'monthly_from' => $this->quote($price)['monthly_payment'],
            'status' => $car['status'],
            'listed_at' => date(DATE_ATOM, strtotime($car['created_at'] . ' UTC')),
            'images' => $images,
            'links' => [
                'self' => $this->base . '/api/v1/cars/' . $car['slug'] . '.json',
                'web' => $this->website . '/cars/' . $car['slug'],
            ],
        ];
    }

    // prices are whole euros with 25% VAT included
    protected function price($amount){
        return ['amount' => (int) round($amount), 'currency' => 'EUR', 'vat_included' => true, 'vat_rate' => 25];
    }

    // full address of a photo: our uploads are on this backend, the sample photos on the frontend's live site
    protected function imageUrl($path){
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        $path = ltrim($path, '/');
        return (strpos($path, 'public/') === 0 ? $this->base : $this->website) . '/' . $path;
    }

    protected function salesperson($car){
        $user = $car['salesman_id'] ? (new UserModel())->find($car['salesman_id']) : false;
        if (!$user) {
            return null;
        }
        return ['id' => (int) $user['id'], 'name' => $user['first_name'] . ' ' . $user['last_name']];
    }

    protected function addition($addition){
        return [
            'id' => (int) $addition['id'],
            'name' => $addition['name'],
            'description' => $addition['description'] ?? '',
            'price' => $this->price($addition['price']),
        ];
    }

    // monthly payment for a loan at 6.9% a year, the formula from the API documentation
    protected function quote($price, $percent = 20, $months = 60){
        $deposit = (int) round($price * $percent / 100);
        $loan = $price - $deposit;
        $rate = 0.069 / 12;
        $monthly = (int) round($loan * $rate / (1 - pow(1 + $rate, -$months)));
        $total = $deposit + $monthly * $months;
        return [
            'car_price' => $price,
            'currency' => 'EUR',
            'apr_percent' => 6.9,
            'deposit_percent' => $percent,
            'deposit' => $deposit,
            'loan_amount' => $loan,
            'months' => $months,
            'monthly_payment' => $monthly,
            'total_payable' => $total,
            'total_interest' => $total - $price,
            'representative_example' => true,
        ];
    }
}
