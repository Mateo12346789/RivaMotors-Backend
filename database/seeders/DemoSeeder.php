<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\{User,Role,Car,Addition};
use Illuminate\Support\Facades\DB;
class DemoSeeder extends Seeder {
 public function run():void {
    if(!app()->environment('local') || config('database.connections.mysql.database')!=='riva_demo')throw new \RuntimeException('Demo seeding is restricted to the local riva_demo database.');
    $password=getenv('RIVA_DEMO_PASSWORD');if(!$password)throw new \RuntimeException('Set RIVA_DEMO_PASSWORD before seeding.');
    $this->call(PermissionsSeeder::class);
    $admin=User::firstOrCreate(['email'=>'admin@riva.test'],['role_id'=>Role::where('name','admin')->value('id'),'first_name'=>'Demo','last_name'=>'Administrator','password_hash'=>password_hash($password,PASSWORD_DEFAULT),'phone'=>'000000000']);
    $buyer=User::firstOrCreate(['email'=>'buyer@riva.test'],['role_id'=>Role::where('name','user')->value('id'),'first_name'=>'Demo','last_name'=>'Buyer','password_hash'=>password_hash($password,PASSWORD_DEFAULT),'phone'=>'000000001']);
    foreach([['demo-volvo-v60','Volvo','V60',28900,'estate','hybrid'],['demo-bmw-x3','BMW','X3',34900,'suv','diesel'],['demo-vw-golf','Volkswagen','Golf',19900,'hatchback','petrol']] as [$slug,$brand,$model,$price,$body,$fuel]){
      $car=Car::firstOrCreate(['slug'=>$slug],['brand'=>$brand,'model'=>$model,'production_year'=>2022,'mileage'=>35000,'transmission'=>'automatic','horsepower'=>190,'is_used'=>1,'car_category'=>$body,'engine_type'=>$fuel,'price'=>$price,'description'=>'Local demonstration vehicle.','salesman_id'=>$admin->id]);
      foreach(['GPS navigation'=>450,'Extended warranty'=>900] as $name=>$price){$addition=Addition::firstOrCreate(['name'=>$name],['price'=>$price,'description'=>'Optional demo addition','is_active'=>1]);DB::table('CarAdditions')->insertOrIgnore(['car_id'=>$car->id,'addition_id'=>$addition->id]);}
    }
 }
}
