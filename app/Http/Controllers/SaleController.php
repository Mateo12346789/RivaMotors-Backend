<?php
namespace App\Http\Controllers;

use App\Repositories\{CarRepository, SaleRepository, UserRepository};
use stdClass;

// Sales. Anyone can buy without an account (checkout, from the API documentation); the buyer's details
// are saved with the sale. Staff look at sales and complete or cancel them; older sales linked to an account stay visible to that buyer.
class SaleController extends Controller{
    const DECLINED_CARD = '4000000000000002'; // test card that is always declined

    // POST /api/v1/sales {"car": "volkswagen-golf-2022", "buyer": {…}, "additions": [1, 5], "payment": {…}}
    // the checks run in the order of the API documentation
    public function create(){
        // 1. the whole body
        $data = $this->body();
        $errors = $this->bodyErrors($data);
        if ($errors) {
            $this->fail('validation_failed', 'Some fields are missing or not valid.', 422, $errors);
        }

        // 2. the car exists and is available, 3. every extra is offered for it
        $car = $this->findCar($data->car);
        if ($car['status'] !== 'available') {
            $this->fail('car_unavailable', $car['status'] === 'sold' ? 'This car has already been sold.' : 'This car is already reserved by another customer.', 409);
        }
        $offered = array_column((new CarRepository())->additions($car['id']), null, 'id');
        $ids = array_values(array_unique($data->additions ?? []));
        $notOffered = array_values(array_diff($ids, array_keys($offered)));
        if ($notOffered) {
            $this->fail('addition_not_offered', 'Some extras are not offered for this car.', 422,
                        ['additions' => $notOffered, 'offered' => array_keys($offered)]);
        }

        // 4. the simulated payment
        $card = str_replace(' ', '', $data->payment->card_number);
        if ($card === self::DECLINED_CARD) {
            $this->fail('payment_declined', 'The card was declined and nothing was charged.', 402);
        }

        // 5. save the sale; false when another buyer reserved the car a moment ago
        $additions = array_map(function ($id) use ($offered) { return $offered[$id]; }, $ids);
        $saleRepository = new SaleRepository();
        // a customer who is logged in gets the sale on their account, so it is in their sales.json
        $account = request()->user('sanctum');
        $buyerId = $account && $this->can((new UserRepository())->publicUser($account), 'buy_cars') ? $account->id : null;
        $saleId = $saleRepository->create($car, (array) $data->buyer, $additions, 'pi_' . bin2hex(random_bytes(10)), $buyerId);
        if (!$saleId) {
            $this->fail('car_unavailable', 'This car is already reserved by another customer.', 409);
        }
        $sale = $this->format($saleRepository->find($saleId));
        $sale['card'] = ['brand' => match ($card[0]) { '4' => 'visa', '2', '5' => 'mastercard', default => 'unknown' }, 'last4' => substr($card, -4)];
        $this->responseHeaders['Location'] = $this->base . '/api/v1/sales/' . $sale['id'] . '.json';
        $this->respond(['data' => $sale], 201);
    }

    // GET /api/v1/sales.json: admins see every sale, salesmen the sales of their cars, buyers their purchases
    public function index(){
        $user = $this->requireUser();
        $saleRepository = new SaleRepository();
        if ($this->can($user, 'manage_all_cars')) {
            $sales = $saleRepository->all();
        } elseif ($this->can($user, 'manage_cars')) {
            $sales = $saleRepository->all('salesman_id', $user['id']);
        } elseif ($this->can($user, 'buy_cars')) {
            $sales = $saleRepository->all('buyer_id', $user['id']);
        } else {
            $this->fail('forbidden', 'You are not allowed to do this.', 403);
        }
        $this->respond(['data' => array_map([$this, 'format'], $sales), 'meta' => ['total' => count($sales)]]);
    }

    // GET /api/v1/sales/{order}.json, like /api/v1/sales/RM-2026-00014.json
    public function show($order){
        $this->respond(['data' => $this->format($this->allowedSale($order))]);
    }

    // POST /api/v1/sales/{order}/complete, the buyer picked up the car: it is sold
    public function complete($order){
        $this->requirePermission('manage_cars');
        $sale = $this->allowedSale($order);
        if ($sale['status'] !== 'requested') {
            $this->fail('conflict', 'Only requested sales can be completed.', 409);
        }
        $saleRepository = new SaleRepository();
        $saleRepository->complete($sale);
        $this->respond(['data' => $this->format($saleRepository->find($sale['id']))]);
    }

    // POST /api/v1/sales/{order}/cancel, the car becomes available again
    public function cancel($order){
        $sale = $this->allowedSale($order);
        if ($sale['status'] !== 'requested') {
            $this->fail('conflict', 'Only requested sales can be cancelled.', 409);
        }
        $saleRepository = new SaleRepository();
        $saleRepository->cancel($sale);
        $this->respond(['data' => $this->format($saleRepository->find($sale['id']))]);
    }

    // the sale from the URL, if the logged-in user is its buyer, the car's salesman or an admin
    private function allowedSale($order){
        $user = $this->requireUser();
        $sale = (new SaleRepository())->find((int) substr($order, 8)); // RM-2026-00014 → 14
        if (!$sale || $this->orderNumber($sale) !== $order) {
            $this->fail('not_found', 'Sale not found.', 404);
        }
        $isBuyer = $sale['buyer_id'] == $user['id'];
        $isSalesman = $sale['salesman_id'] == $user['id'] && $this->can($user, 'manage_cars');
        if (!$isBuyer && !$isSalesman && !$this->can($user, 'manage_all_cars')) {
            $this->fail('forbidden', 'You are not allowed to do this.', 403);
        }
        return $sale;
    }

    // order numbers are the year and the sale's id: RM-2026-00014
    private function orderNumber($sale){
        return 'RM-' . substr($sale['requested_at'], 0, 4) . '-' . str_pad($sale['id'], 5, '0', STR_PAD_LEFT);
    }

    // a sale in the format of the API documentation
    private function format($sale){
        $additions = [];
        foreach ((new SaleRepository())->additions($sale['id']) as $addition) {
            $additions[] = [
                'addition_id' => (int) $addition['id'],
                'name' => $addition['name'],
                'price_at_purchase' => (int) round($addition['price_at_purchase']),
            ];
        }
        $total = (int) round($sale['total_price']);
        return [
            'id' => $this->orderNumber($sale),
            'status' => $sale['status'],
            'payment_status' => $sale['payment_status'],
            'payment_reference' => $sale['payment_reference'],
            'requested_at' => date(DATE_ATOM, strtotime($sale['requested_at'] . ' UTC')),
            'car' => $this->summary((new CarRepository())->find($sale['car_id'])),
            'buyer' => ['first_name' => $sale['buyer_first_name'], 'last_name' => $sale['buyer_last_name'],
                        'email' => $sale['buyer_email'], 'phone' => $sale['buyer_phone']],
            'salesperson' => $this->salesperson($sale),
            'base_car_price' => (int) round($sale['base_car_price']),
            'additions' => $additions,
            'total_price' => $total,
            'vat_included' => round($total * 25 / 125, 2), // the VAT part of a price with 25% VAT in it
            'currency' => 'EUR',
            'stored' => true,
        ];
    }

    // every problem in the body, like ['car' => ['Use the car slug.'], 'security code' => […]]
    private function bodyErrors($data){
        $errors = [];
        if (!isset($data->car) || !is_string($data->car) || !preg_match('/^[a-z0-9-]{1,180}$/D', $data->car)) {
            $errors['car'] = ['Use the car slug.'];
        }
        $ids = property_exists($data, 'additions') ? $data->additions : [];
        if (!is_array($ids) || array_filter($ids, function ($id) { return !is_int($id) || $id < 1; })) {
            $errors['additions'] = ['Use an array of positive integer IDs.'];
        }
        // the buyer; errors use plain field names ("first name"), as in the API documentation
        $buyer = is_object($data->buyer ?? null) ? $data->buyer : new stdClass();
        $limits = ['first_name' => ['first name', 60], 'last_name' => ['last name', 60], 'email' => ['email', 254], 'phone' => ['phone', 30]];
        foreach ($limits as $field => [$label, $max]) {
            $value = $buyer->$field ?? null;
            if (!is_string($value) || trim($value) === '' || mb_strlen($value) > $max) {
                $errors[$label] = ['Use nonempty text of at most ' . $max . ' characters.'];
            }
        }
        if (!isset($errors['email']) && !filter_var($buyer->email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = ['Use a valid email address.'];
        }
        if (!isset($errors['phone']) && mb_strlen($buyer->phone) < 8) {
            $errors['phone'] = ['Use 8 to 30 characters.'];
        }
        return $errors + $this->cardErrors($data->payment ?? null);
    }

    // problems with the test card
    private function cardErrors($payment){
        $payment = is_object($payment) ? $payment : new stdClass();
        $number = is_string($payment->card_number ?? null) ? str_replace(' ', '', $payment->card_number) : '';
        $month = $payment->exp_month ?? null;
        $year = $payment->exp_year ?? null;
        $errors = [];
        if (!$this->luhn($number)) {
            $errors['card number'] = ['Use a valid 16-digit test card number.'];
        }
        if (!is_int($month) || $month < 1 || $month > 12) {
            $errors['expiry month'] = ['Use a month from 1 to 12.'];
        }
        if (!is_int($year) || $year > 9999 || $year < date('Y') || ($year == date('Y') && is_int($month) && $month < date('n'))) {
            $errors['expiry year'] = ['The card has expired or its year is invalid.'];
        }
        if (!is_string($payment->cvc ?? null) || !preg_match('/^[0-9]{3,4}$/D', $payment->cvc)) {
            $errors['security code'] = ['Use a 3 or 4 digit CVC.'];
        }
        return $errors;
    }

    // the checksum real card numbers have: double every second digit from the left, the sum must end in 0
    private function luhn($number){
        if (!preg_match('/^[0-9]{16}$/D', $number)) {
            return false;
        }
        $sum = 0;
        for ($i = 0; $i < 16; $i++) {
            $digit = $number[$i] * ($i % 2 === 0 ? 2 : 1);
            $sum += $digit > 9 ? $digit - 9 : $digit;
        }
        return $sum > 0 && $sum % 10 === 0;
    }
}
