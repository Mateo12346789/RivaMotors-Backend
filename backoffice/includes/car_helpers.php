<?php
// Car rules shared by cars.php and car-edit.php.
// The checks mirror CarController::carInput() so the backoffice and the JSON routes accept the same data.

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

const CAR_CATEGORIES = ['hatchback' => 'Hatchback', 'sedan' => 'Saloon / sedan', 'estate' => 'Estate', 'suv' => 'SUV'];
const ENGINE_TYPES = ['petrol' => 'Petrol', 'diesel' => 'Diesel', 'hybrid' => 'Hybrid', 'electric' => 'Electric'];
const TRANSMISSIONS = ['manual' => 'Manual', 'automatic' => 'Automatic'];

// the car, or a 404/403 page. Salesmen may only open their own cars.
function owned_car($id){
    $car = (new CarModel())->find((int) $id);
    if (!$car) {
        flash('error', 'That car does not exist (anymore).');
        redirect('cars.php');
    }
    if ($car['salesman_id'] != $_SESSION['user_id'] && !is_admin()) {
        log_event('warning', 'access.denied', 'Tried to open car #' . $car['id'] . ' of another salesman');
        flash('error', 'You can only manage your own cars.');
        redirect('cars.php');
    }
    return $car;
}

// returns [$car, $errors]. $car has exactly the keys in CarModel::FIELDS.
function validate_car($input){
    $errors = [];
    $text = function ($key) use ($input) { return isset($input[$key]) && is_scalar($input[$key]) ? trim((string) $input[$key]) : ''; };

    $required = ['brand' => 'Brand', 'model' => 'Model', 'production_year' => 'Year', 'mileage' => 'Mileage',
                 'price' => 'Price', 'description' => 'Description'];
    foreach ($required as $key => $label) {
        if ($text($key) === '') {
            $errors[$key] = $label . ' is required.';
        }
    }
    foreach (['brand' => 50, 'model' => 50, 'variant' => 100, 'colour' => 100, 'engine' => 100, 'drivetrain' => 100,
              'consumption' => 100, 'cutout_url' => 500] as $key => $max) {
        if (mb_strlen($text($key)) > $max) {
            $errors[$key] = 'At most ' . $max . ' characters.';
        }
    }

    $year = $text('production_year');
    if ($year !== '' && (filter_var($year, FILTER_VALIDATE_INT) === false || $year < 1950 || $year > (int) date('Y') + 1)) {
        $errors['production_year'] = 'Use a year between 1950 and ' . ((int) date('Y') + 1) . '.';
    }
    foreach (['mileage' => 'Mileage', 'horsepower' => 'Horsepower', 'number_of_gears' => 'Gears', 'previous_owners' => 'Previous owners'] as $key => $label) {
        $value = $text($key);
        if ($value !== '' && (filter_var($value, FILTER_VALIDATE_INT) === false || $value < 0)) {
            $errors[$key] = $label . ' must be a whole number, 0 or higher.';
        }
    }
    $price = str_replace(',', '.', $text('price'));
    if ($price !== '' && (!is_numeric($price) || $price <= 0 || $price > 9999999999)) {
        $errors['price'] = 'Price must be a number above 0.';
    }
    if (!isset(CAR_CATEGORIES[$text('car_category')])) {
        $errors['car_category'] = 'Pick a body type.';
    }
    if (!isset(ENGINE_TYPES[$text('engine_type')])) {
        $errors['engine_type'] = 'Pick a fuel type.';
    }
    if (!isset(TRANSMISSIONS[$text('transmission')])) {
        $errors['transmission'] = 'Pick a gearbox.';
    }
    if (!in_array($text('is_used'), ['0', '1'], true)) {
        $errors['is_used'] = 'Pick new or used.';
    }
    $vin = strtoupper($text('vin'));
    if ($vin !== '' && !preg_match('/^[A-HJ-NPR-Z0-9]{17}$/D', $vin)) {
        $errors['vin'] = 'A VIN has exactly 17 letters and numbers (no I, O or Q).';
    }
    $cutout = $text('cutout_url');
    if ($cutout !== '' && !(filter_var($cutout, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $cutout))) {
        $errors['cutout_url'] = 'Use a full image URL starting with http:// or https://';
    }

    // equipment: one item per line in the form, stored as a JSON array
    $equipment = array_values(array_filter(array_map('trim', preg_split('/\R/', $text('equipment'))), 'strlen'));

    $car = [];
    foreach (CarModel::FIELDS as $field) {
        $car[$field] = $text($field) === '' ? null : $text($field);
    }
    $car['price'] = $price === '' ? null : $price;
    $car['vin'] = $vin === '' ? null : $vin;
    $car['is_used'] = $text('is_used') === '1' ? 1 : 0;
    $car['equipment'] = json_encode($equipment, JSON_UNESCAPED_UNICODE);
    return [$car, $errors];
}

// the form shows equipment as lines of text
function equipment_lines($json){
    $items = json_decode((string) $json, true);
    return is_array($items) ? implode("\n", $items) : '';
}
