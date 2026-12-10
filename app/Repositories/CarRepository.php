<?php
namespace App\Repositories;

use App\Models\{Car, CarImage, Addition, CarEquipment};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Cars with their photos, equipment and extras (Cars, CarImages, CarEquipment, CarAdditions)
class CarRepository {
    // the columns a salesman can fill in (CarController::carInput() checks them)
    const FIELDS = ['brand', 'model', 'production_year', 'mileage', 'transmission', 'horsepower', 'is_used',
                    'car_category', 'engine_type', 'number_of_gears', 'price', 'description', 'vin', 'variant',
                    'colour', 'engine', 'drivetrain', 'previous_owners', 'consumption', 'cutout_url'];
    // the values the API documentation allows
    const BODIES = ['suv', 'estate', 'hatchback', 'saloon'];
    const FUELS = ['petrol', 'diesel', 'hybrid', 'electric'];
    const GEARBOXES = ['automatic', 'manual'];
    // "for sale" means not sold yet; reserved cars are still shown
    const FOR_SALE = ['available', 'reserved'];

    // every car query starts here: all columns plus the main photo (primary_image)
    public function query(){
        return Car::select('Cars.*')->addSelect([
            'primary_image' => CarImage::select('image_url')
                ->whereColumn('car_id', 'Cars.id')
                ->orderByDesc('is_primary')->orderBy('id')
                ->limit(1),
        ]);
    }

    public function find($id){
        return $this->query()->where('Cars.id', $id)->first()?->toArray() ?: false;
    }

    public function findBySlug($slug){
        return $this->query()->where('slug', $slug)->first()?->toArray() ?: false;
    }

    // the car list of GET /api/v1/cars.json; $filters are already checked by CarController::query()
    public function publicStock($filters, $sort, $status){
        $query = $this->query();
        if ($status === 'for_sale') {
            $query->whereIn('status', self::FOR_SALE);
        } elseif ($status !== 'all') {
            $query->where('status', $status);
        }

        if (isset($filters['brand'])) {
            $query->whereRaw('LOWER(brand) = LOWER(?)', [$filters['brand']]);
        }
        if (isset($filters['body'])) {
            $query->where('car_category', $filters['body']);
        }
        if (isset($filters['fuel'])) {
            $query->whereIn('engine_type', explode(',', $filters['fuel'])); // "hybrid,electric"
        }
        if (isset($filters['gearbox'])) {
            $query->where('transmission', $filters['gearbox']);
        }
        if (isset($filters['condition'])) {
            $query->where('is_used', $filters['condition'] === 'used' ? 1 : 0);
        }
        if (isset($filters['min_price'])) {
            $query->whereRaw('ROUND(price) >= ?', [$filters['min_price']]);
        }
        if (isset($filters['max_price'])) {
            $query->whereRaw('ROUND(price) <= ?', [$filters['max_price']]);
        }
        if (isset($filters['max_mileage'])) {
            $query->where('mileage', '<=', $filters['max_mileage']);
        }
        if (isset($filters['year_from'])) {
            $query->where('production_year', '>=', $filters['year_from']);
        }

        [$column, $direction] = match ($sort) {
            'price_asc' => ['price', 'asc'],
            'price_desc' => ['price', 'desc'],
            'mileage_asc' => ['mileage', 'asc'],
            'year_desc' => ['production_year', 'desc'],
            default => ['created_at', 'desc'], // newest
        };
        return $query->orderBy($column, $direction)->orderByDesc('Cars.id')->get()->toArray();
    }

    // how many cars for sale have each value, like ['diesel' => 4, 'petrol' => 4], for GET /api/v1/filters.json
    public function countForSale($filter){
        $expression = match ($filter) {
            'brand', 'car_category', 'engine_type', 'transmission' => $filter,
            'condition' => "CASE WHEN is_used = 1 THEN 'used' ELSE 'new' END",
        };
        return Car::whereIn('status', self::FOR_SALE)
            ->selectRaw("$expression as value, COUNT(*) as aggregate")
            ->groupByRaw($expression)
            ->pluck('aggregate', 'value')->all();
    }

    // number of cars for sale and their lowest/highest price and year
    public function forSaleStats(){
        return Car::whereIn('status', self::FOR_SALE)
            ->selectRaw('COUNT(*) as cars, MIN(price) as min_price, MAX(price) as max_price,
                         MIN(production_year) as min_year, MAX(production_year) as max_year')
            ->first()->toArray();
    }

    // $data has the FIELDS and maybe 'equipment'; the slug is made from brand, model, year and id
    public function create($data, $salesmanId){
        return DB::transaction(function () use ($data, $salesmanId) {
            $equipment = $data['equipment'] ?? null;
            unset($data['equipment']);
            $car = Car::create($data + ['salesman_id' => $salesmanId]);
            $car->update(['slug' => Str::slug($car->brand . '-' . $car->model . '-' . $car->production_year) . '-' . $car->id]);
            if ($equipment !== null) {
                $this->setEquipment($car->id, $equipment);
            }
            return $car->id;
        });
    }

    public function update($id, $data){
        DB::transaction(function () use ($id, $data) {
            if (isset($data['equipment'])) {
                $this->setEquipment($id, $data['equipment']);
            }
            unset($data['equipment']);
            Car::whereKey($id)->update($data);
        });
    }

    public function delete($id){
        Car::whereKey($id)->delete();
    }

    // photos, the main one first
    public function images($carId){
        return CarImage::where('car_id', $carId)->orderByDesc('is_primary')->orderBy('id')->get()->toArray();
    }

    public function findImage($id){
        return CarImage::find($id)?->toArray() ?: false;
    }

    // a car has one main photo: a new main photo replaces the old one
    public function addImage($carId, $url, $isPrimary){
        return DB::transaction(function () use ($carId, $url, $isPrimary) {
            Car::whereKey($carId)->lockForUpdate()->firstOrFail();
            if ($isPrimary) {
                CarImage::where('car_id', $carId)->update(['is_primary' => 0]);
            }
            return CarImage::create(['car_id' => $carId, 'image_url' => $url, 'is_primary' => $isPrimary])->id;
        });
    }

    public function deleteImage($id){
        CarImage::whereKey($id)->delete();
    }

    // the extras offered for this car (switched-off extras are left out)
    public function additions($carId){
        return Addition::select('Additions.*')
            ->join('CarAdditions', 'Additions.id', '=', 'CarAdditions.addition_id')
            ->where('CarAdditions.car_id', $carId)
            ->where('is_active', 1)
            ->orderBy('Additions.id')
            ->get()->toArray();
    }

    // replaces the extras offered for this car; unknown ids are skipped
    public function setAdditions($carId, $additionIds){
        DB::transaction(function () use ($carId, $additionIds) {
            DB::table('CarAdditions')->where('car_id', $carId)->delete();
            foreach (Addition::whereIn('id', $additionIds)->pluck('id') as $additionId) {
                DB::table('CarAdditions')->insert(['car_id' => $carId, 'addition_id' => $additionId]);
            }
        });
    }

    public function equipment($carId){
        return CarEquipment::where('car_id', $carId)->orderBy('id')->pluck('name')->all();
    }

    // replaces the equipment list
    public function setEquipment($carId, $names){
        DB::transaction(function () use ($carId, $names) {
            CarEquipment::where('car_id', $carId)->delete();
            foreach ($names as $name) {
                CarEquipment::create(['car_id' => $carId, 'name' => $name]);
            }
        });
    }
}
