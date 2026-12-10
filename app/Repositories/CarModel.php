<?php
namespace App\Repositories;
use App\Models\{Car,CarImage,Addition,Equipment};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class CarModel {
    const FIELDS=['brand','model','production_year','mileage','transmission','horsepower','is_used','car_category','engine_type','number_of_gears','price','description','vin','variant','colour','engine','drivetrain','previous_owners','consumption','cutout_url'];
    const BODIES=['suv','estate','hatchback','saloon'];
    const FUELS=['petrol','diesel','hybrid','electric'];
    const GEARBOXES=['automatic','manual'];
    public function query(){return Car::select('Cars.*')->addSelect(['primary_image'=>CarImage::select('image_url')->whereColumn('car_id','Cars.id')->orderByDesc('is_primary')->orderBy('id')->limit(1)]);}
    public function find($id){return $this->query()->where('Cars.id',$id)->first()?->toArray() ?: false;}
    public function findBySlug($slug){return $this->query()->where('slug',$slug)->first()?->toArray() ?: false;}
    public function create($data,$salesman){return DB::transaction(function()use($data,$salesman){$equipment=$data['equipment']??null;unset($data['equipment']);$car=Car::create($data+['salesman_id'=>$salesman]);$car->update(['slug'=>Str::slug($car->brand.'-'.$car->model.'-'.$car->production_year).'-'.$car->id]);if($equipment!==null)$this->setEquipment($car->id,$equipment);return $car->id;});}
    public function update($id,$data){DB::transaction(function()use($id,$data){if(isset($data['equipment']))$this->setEquipment($id,$data['equipment']);unset($data['equipment']);Car::whereKey($id)->update($data);});}
    public function delete($id){Car::whereKey($id)->delete();}
    public function images($id){return CarImage::where('car_id',$id)->orderByDesc('is_primary')->orderBy('id')->get()->toArray();}
    public function findImage($id){return CarImage::find($id)?->toArray() ?: false;}
    public function addImage($id,$url,$primary){return DB::transaction(function()use($id,$url,$primary){Car::whereKey($id)->lockForUpdate()->firstOrFail();if($primary)CarImage::where('car_id',$id)->update(['is_primary'=>0]);return CarImage::create(['car_id'=>$id,'image_url'=>$url,'is_primary'=>$primary])->id;});}
    public function deleteImage($id){CarImage::whereKey($id)->delete();}
    public function additions($id){return Addition::select('Additions.*')->join('CarAdditions','Additions.id','=','CarAdditions.addition_id')->where('CarAdditions.car_id',$id)->where('is_active',1)->orderBy('Additions.id')->get()->toArray();}
    public function setAdditions($id,$ids){DB::transaction(function()use($id,$ids){DB::table('CarAdditions')->where('car_id',$id)->delete();foreach(Addition::whereIn('id',$ids)->pluck('id') as $addition)DB::table('CarAdditions')->insert(['car_id'=>$id,'addition_id'=>$addition]);});}
    public function equipment($id){return Equipment::where('car_id',$id)->orderBy('id')->pluck('name')->all();}
    public function setEquipment($id,$names){DB::transaction(function()use($id,$names){Equipment::where('car_id',$id)->delete();foreach($names as $name)Equipment::create(['car_id'=>$id,'name'=>$name]);});}
    public function publicStock($filters,$sort,$status){
        $q=$this->query();if($status==='for_sale')$q->whereIn('status',['available','reserved']);elseif($status!=='all')$q->where('status',$status);
        foreach(['body'=>'car_category','gearbox'=>'transmission','max_mileage'=>'mileage','year_from'=>'production_year'] as $key=>$column)if(isset($filters[$key]))$q->where($column,match($key){'max_mileage'=>'<=','year_from'=>'>=',default=>'='},$filters[$key]);
        if(isset($filters['brand']))$q->whereRaw('LOWER(brand) = LOWER(?)',[$filters['brand']]);
        if(isset($filters['condition']))$q->where('is_used',$filters['condition']==='used'?1:0);
        foreach(['min_price'=>'>=','max_price'=>'<='] as $key=>$op)if(isset($filters[$key]))$q->whereRaw("ROUND(price) $op ?",[$filters[$key]]);
        if(isset($filters['fuel']))$q->whereIn('engine_type',explode(',',$filters['fuel']));
        [$col,$dir]=match($sort){'price_asc'=>['price','asc'],'price_desc'=>['price','desc'],'mileage_asc'=>['mileage','asc'],'year_desc'=>['production_year','desc'],default=>['created_at','desc']};
        return $q->orderBy($col,$dir)->orderByDesc('Cars.id')->get()->toArray();
    }
    public function countForSale($column){
        $expr=match($column){'brand','car_category','engine_type','transmission'=>$column,"IF(is_used, 'used', 'new')"=>"CASE WHEN is_used = 1 THEN 'used' ELSE 'new' END",default=>throw new \InvalidArgumentException('Unsupported filter')};
        return Car::whereIn('status',['available','reserved'])->selectRaw("$expr as value, COUNT(*) as aggregate")->groupByRaw($expr)->pluck('aggregate','value')->all();
    }
    public function forSaleStats(){return Car::whereIn('status',['available','reserved'])->selectRaw('COUNT(*) as cars, MIN(price) as min_price, MAX(price) as max_price, MIN(production_year) as min_year, MAX(production_year) as max_year')->first()->toArray();}
}
