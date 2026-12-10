<?php
namespace App\Http\Controllers;
use App\Models\Car;
use App\Repositories\CarModel;
class BackofficeController extends Controller {
    public function me(){
        $user=$this->requireUser();$permissions=[];
        foreach(['manage_cars','manage_all_cars','manage_additions','manage_users'] as $permission)if($this->can($user,$permission))$permissions[]=$permission;
        if(!$permissions)$this->fail('forbidden','A staff account is required.',403);
        $this->respond(['data'=>$user+['permissions'=>$permissions]]);
    }
    public function inventory(){
        $user=$this->requirePermission('manage_cars');
        $q=(new CarModel)->query();
        if(!$this->can($user,'manage_all_cars'))$q->where('salesman_id',$user['id']);
        $this->respond(['data'=>$q->orderByDesc('id')->get()->toArray()]);
    }
    public function edit($id){
        $car=$this->ownedCar($id);$repo=new CarModel;
        $this->respond(['data'=>$car+['equipment'=>$repo->equipment($id),'addition_ids'=>array_column($repo->additions($id),'id')]]);
    }
}
