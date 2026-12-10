<?php
namespace App\Repositories;

use App\Models\{Sale, Car, Addition};
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;

// Sales and the extras bought with them (Sales, SaleAdditions)
class SaleRepository {
    // a sale with its car's brand and model and the buyer's details.
    // Checkout sales keep the buyer's details on the sale (customer_*), older sales point to a user account.
    private function query(){
        return Sale::select('Sales.*', 'Cars.brand', 'Cars.model')
            ->selectRaw('COALESCE(Sales.customer_first_name, Users.first_name) as buyer_first_name,
                         COALESCE(Sales.customer_last_name, Users.last_name) as buyer_last_name,
                         COALESCE(Sales.customer_email, Users.email) as buyer_email,
                         COALESCE(Sales.customer_phone, Users.phone) as buyer_phone')
            ->join('Cars', 'Cars.id', '=', 'Sales.car_id')
            ->leftJoin('Users', 'Users.id', '=', 'Sales.buyer_id');
    }

    // every sale, or only those where $column (buyer_id or salesman_id) is $userId
    public function all($column = null, $userId = null){
        if ($column && !in_array($column, ['buyer_id', 'salesman_id'], true)) {
            throw new \InvalidArgumentException();
        }
        return $this->query()
            ->when($column, fn($query) => $query->where("Sales.$column", $userId))
            ->orderByDesc('Sales.requested_at')
            ->get()->toArray();
    }

    public function find($id){
        return $this->query()->where('Sales.id', $id)->first()?->toArray() ?: false;
    }

    public function additions($saleId){
        return Addition::select('Additions.id', 'Additions.name', 'SaleAdditions.price_at_purchase')
            ->join('SaleAdditions', 'Additions.id', '=', 'SaleAdditions.addition_id')
            ->where('sale_id', $saleId)
            ->get()->toArray();
    }

    // saves a paid sale and reserves the car, all or nothing (one transaction).
    // Returns the new sale's id, or false when someone else reserved the car a moment ago.
    public function create($car, $buyer, $additions, $paymentReference, $buyerId = null){
        return DB::transaction(function () use ($car, $buyer, $additions, $paymentReference, $buyerId) {
            // lockForUpdate: a second checkout for the same car waits here until this one is finished
            $current = Car::whereKey($car['id'])->lockForUpdate()->first();
            if (!$current || $current->status !== 'available') {
                return false;
            }

            // the extras are checked again inside the transaction, with the prices from the database
            $ids = array_column($additions, 'id');
            $offered = Addition::select('Additions.*')
                ->join('CarAdditions', 'Additions.id', '=', 'CarAdditions.addition_id')
                ->where('CarAdditions.car_id', $current->id)
                ->where('is_active', 1)
                ->orderBy('Additions.id')
                ->lockForUpdate()
                ->get();
            $invalid = array_values(array_diff($ids, $offered->pluck('id')->all()));
            if ($invalid) {
                throw new HttpResponseException(response()->json(['error' => [
                    'code' => 'addition_not_offered',
                    'message' => 'Some extras are not offered for this car.',
                    'details' => ['additions' => $invalid, 'offered' => $offered->pluck('id')->all()],
                ]], 422));
            }

            $selected = $offered->whereIn('id', $ids);
            $basePrice = (int) round($current->price);
            $total = $basePrice + $selected->sum(fn($addition) => (int) round($addition->price));
            $sale = Sale::create([
                'car_id' => $current->id,
                'buyer_id' => $buyerId, // null without an account: the buyer's details are kept on the sale
                'customer_first_name' => $buyer['first_name'],
                'customer_last_name' => $buyer['last_name'],
                'customer_email' => $buyer['email'],
                'customer_phone' => $buyer['phone'],
                'salesman_id' => $current->salesman_id,
                'status' => 'requested',
                'payment_status' => 'paid',
                'payment_reference' => $paymentReference,
                'base_car_price' => $basePrice,
                'total_price' => $total,
            ]);
            foreach ($selected as $addition) {
                DB::table('SaleAdditions')->insert([
                    'sale_id' => $sale->id,
                    'addition_id' => $addition->id,
                    'price_at_purchase' => (int) round($addition->price),
                ]);
            }
            $current->update(['status' => 'reserved']);
            return $sale->id;
        });
    }

    // the buyer picked up the car: the sale is completed and the car sold
    public function complete($sale){
        $this->changeStatus($sale, 'completed', 'sold');
    }

    // the sale is cancelled and the car can be bought again
    public function cancel($sale){
        $this->changeStatus($sale, 'cancelled', 'available');
    }

    private function changeStatus($sale, $status, $carStatus){
        DB::transaction(function () use ($sale, $status, $carStatus) {
            $row = Sale::whereKey($sale['id'])->lockForUpdate()->firstOrFail();
            if ($row->status !== 'requested') {
                throw new HttpResponseException(response()->json(['error' => [
                    'code' => 'conflict',
                    'message' => 'Only requested sales can be changed.',
                ]], 409));
            }
            $row->update(['status' => $status] + ($status === 'completed' ? ['completed_at' => now()] : []));
            Car::whereKey($row->car_id)->update(['status' => $carStatus]);
        });
    }
}
