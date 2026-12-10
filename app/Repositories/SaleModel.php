<?php
namespace App\Repositories;
use App\Models\{Sale,Car,Addition};
use Illuminate\Support\Facades\DB;
class SaleModel {
    private function query(){return Sale::select('Sales.*','Cars.brand','Cars.model')->selectRaw('COALESCE(Sales.customer_first_name, Users.first_name) as buyer_first_name, COALESCE(Sales.customer_last_name, Users.last_name) as buyer_last_name, COALESCE(Sales.customer_email, Users.email) as buyer_email, COALESCE(Sales.customer_phone, Users.phone) as buyer_phone')->join('Cars','Cars.id','=','Sales.car_id')->leftJoin('Users','Users.id','=','Sales.buyer_id');}
    public function all($column=null,$user=null){if($column && !in_array($column,['buyer_id','salesman_id'],true))throw new \InvalidArgumentException();return $this->query()->when($column,fn($q)=>$q->where("Sales.$column",$user))->orderByDesc('Sales.requested_at')->get()->toArray();}
    public function find($id){return $this->query()->where('Sales.id',$id)->first()?->toArray() ?: false;}
    public function additions($id){return Addition::select('Additions.id','Additions.name','SaleAdditions.price_at_purchase')->join('SaleAdditions','Additions.id','=','SaleAdditions.addition_id')->where('sale_id',$id)->get()->toArray();}
    public function create($car,$buyer,$additions,$reference){return DB::transaction(function()use($car,$buyer,$additions,$reference){
        $current=Car::whereKey($car['id'])->lockForUpdate()->first();
        if(!$current || $current->status!=='available')return false;
        $ids=array_column($additions,'id');
        $offered=Addition::select('Additions.*')->join('CarAdditions','Additions.id','=','CarAdditions.addition_id')->where('CarAdditions.car_id',$current->id)->where('is_active',1)->orderBy('Additions.id')->lockForUpdate()->get();
        $invalid=array_values(array_diff($ids,$offered->pluck('id')->all()));
        if($invalid)throw new \Illuminate\Http\Exceptions\HttpResponseException(response()->json(['error'=>['code'=>'addition_not_offered','message'=>'Some extras are not offered for this car.','details'=>['additions'=>$invalid,'offered'=>$offered->pluck('id')->all()]]],422));
        $selected=$offered->whereIn('id',$ids);$base=(int)round($current->price);$total=$base+$selected->sum(fn($a)=>(int)round($a->price));
        $sale=Sale::create(['car_id'=>$current->id,'buyer_id'=>null,'customer_first_name'=>$buyer['first_name'],'customer_last_name'=>$buyer['last_name'],'customer_email'=>$buyer['email'],'customer_phone'=>$buyer['phone'],'salesman_id'=>$current->salesman_id,'status'=>'requested','payment_status'=>'paid','payment_reference'=>$reference,'base_car_price'=>$base,'total_price'=>$total]);
        foreach($selected as $a)DB::table('SaleAdditions')->insert(['sale_id'=>$sale->id,'addition_id'=>$a->id,'price_at_purchase'=>(int)round($a->price)]);
        $current->update(['status'=>'reserved']);return $sale->id;
    });}
    private function transition($sale,$status,$carStatus){DB::transaction(function()use($sale,$status,$carStatus){
        $row=Sale::whereKey($sale['id'])->lockForUpdate()->firstOrFail();
        if($row->status!=='requested')throw new \Illuminate\Http\Exceptions\HttpResponseException(response()->json(['error'=>['code'=>'conflict','message'=>'Only requested sales can be changed.']],409));
        $row->update(['status'=>$status]+($status==='completed'?['completed_at'=>now()]:[]));Car::whereKey($row->car_id)->update(['status'=>$carStatus]);
    });}
    public function complete($sale){$this->transition($sale,'completed','sold');}
    public function cancel($sale){$this->transition($sale,'cancelled','available');}
}
