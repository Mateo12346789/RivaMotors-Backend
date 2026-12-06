<?php
class SaleController extends Controller{
    // GET index.php?route=sales
    // admin sees all sales, salesman the sales of their cars, user their own purchases
    public function index(){
        $saleModel = new SaleModel();
        if ($this->can('manage_all_cars')) {
            $this->json($saleModel->all());
        }
        if ($this->can('manage_cars')) {
            $this->json($saleModel->all('salesman_id', $_SESSION['user_id']));
        }
        $this->requirePermission('buy_cars');
        $this->json($saleModel->all('buyer_id', $_SESSION['user_id']));
    }

    // GET index.php?route=sale&id=7
    public function show(){
        $sale = $this->allowedSale();
        $sale['additions'] = (new SaleModel())->additions($sale['id']);
        $this->json($sale);
    }

    // POST index.php?route=sale/create with {"car_id": 5, "addition_ids": [1, 2]}
    public function create(){
        $this->requirePermission('buy_cars');
        $data = $this->input();
        $this->requireFields($data, ['car_id']);

        $carModel = new CarModel();
        $car = $carModel->find($data['car_id']);
        if (!$car) {
            $this->error('Car not found', 404);
        }
        if ($car['status'] !== 'available') {
            $this->error('This car is not available anymore', 409);
        }

        // buyers can only pick active additions that this car supports
        $allowed = array_column($carModel->additions($car['id']), null, 'id');
        $additions = [];
        foreach (array_unique((array) ($data['addition_ids'] ?? [])) as $additionId) {
            if (!isset($allowed[$additionId])) {
                $this->error("Addition $additionId is not available for this car", 422);
            }
            $additions[] = $allowed[$additionId];
        }

        $saleModel = new SaleModel();
        $saleId = $saleModel->create($car, $_SESSION['user_id'], $additions);
        if (!$saleId) {
            $this->error('This car is not available anymore', 409);
        }
        $sale = $saleModel->find($saleId);
        $sale['additions'] = $saleModel->additions($saleId);
        $this->json($sale, 201);
    }

    // POST index.php?route=sale/complete&id=7, marks the sale paid and the car sold
    public function complete(){
        $this->requirePermission('manage_cars');
        $sale = $this->allowedSale();
        if ($sale['status'] !== 'pending') {
            $this->error('Only pending sales can be completed', 409);
        }
        $saleModel = new SaleModel();
        $saleModel->complete($sale);
        $this->json($saleModel->find($sale['id']));
    }

    // POST index.php?route=sale/cancel&id=7, the car becomes available again
    public function cancel(){
        $sale = $this->allowedSale();
        if ($sale['status'] !== 'pending') {
            $this->error('Only pending sales can be cancelled', 409);
        }
        $saleModel = new SaleModel();
        $saleModel->cancel($sale);
        $this->json($saleModel->find($sale['id']));
    }

    // a sale can be seen and changed by its buyer, the car's salesman, or an admin
    private function allowedSale(){
        if (!isset($_SESSION['user_id'])) {
            $this->error('You must be logged in', 401);
        }
        $sale = (new SaleModel())->find($this->id());
        if (!$sale) {
            $this->error('Sale not found', 404);
        }
        $me = $_SESSION['user_id'];
        $isBuyer = $sale['buyer_id'] == $me;
        $isSalesman = $sale['salesman_id'] == $me && $this->can('manage_cars');
        if (!$isBuyer && !$isSalesman && !$this->can('manage_all_cars')) {
            $this->error('You are not allowed to do this', 403);
        }
        return $sale;
    }
}
