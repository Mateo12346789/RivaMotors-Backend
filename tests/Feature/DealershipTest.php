<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\{User,Role,Car,Addition};
use Illuminate\Support\Facades\DB;
class DealershipTest extends TestCase {
 use RefreshDatabase;
 protected function setUp(): void {parent::setUp();$this->seed(\Database\Seeders\PermissionsSeeder::class);}
 private function user($role='user'){return User::create(['role_id'=>Role::where('name',$role)->value('id'),'first_name'=>'Test','last_name'=>'Buyer','email'=>uniqid().'@example.test','password_hash'=>password_hash('secret123',PASSWORD_DEFAULT),'phone'=>'123456789']);}
 private function car($salesman=null){return Car::create(['slug'=>'test-car','brand'=>'Volvo','model'=>'V60','production_year'=>2022,'mileage'=>1000,'transmission'=>'automatic','is_used'=>1,'car_category'=>'estate','engine_type'=>'hybrid','price'=>25000,'description'=>'Test car','salesman_id'=>$salesman]);}
 public function test_public_contract_and_query_validation(){
    $this->car();$this->getJson('/api/v1/cars.json')->assertOk()->assertJsonPath('data.0.slug','test-car')->assertJsonPath('meta.total',1);
    $this->getJson('/api/v1/cars.json?max_price=100')->assertOk()->assertJsonPath('meta.total',0);
    $this->getJson('/api/v1/cars.json?sort=wrong')->assertStatus(422)->assertJsonPath('error.code','invalid_query');
    $this->getJson('/api/v1/cars/missing.json')->assertNotFound();
    $this->getJson('/api/v1/filters.json')->assertOk()->assertJsonPath('meta.cars_for_sale',1);
    $this->getJson('/api/v1/cars/test-car/finance.json')->assertOk()->assertJsonPath('data.car_price',25000);
 }
 public function test_sanctum_registration_logout_and_permissions(){
    $data=['first_name'=>'Test','last_name'=>'Buyer','email'=>'buyer@example.test','phone'=>'123456789','password'=>'secret123'];
    $token=$this->postJson('/api/v1/register',$data)->assertCreated()->json('data.token');$this->assertStringContainsString('|',$token);
    $this->withToken($token)->getJson('/api/v1/users.json')->assertForbidden();
    $this->withToken($token)->postJson('/api/v1/logout')->assertOk();
    $this->app['auth']->forgetGuards();
    $this->withToken($token)->getJson('/api/v1/sales.json')->assertUnauthorized();
    $this->postJson('/api/v1/login',['email'=>$data['email'],'password'=>'wrong'])->assertUnauthorized();
 }
 public function test_checkout_reservation_and_owner_access(){
    $buyer=$this->user('admin');$car=$this->car();$token=$buyer->createToken('test')->plainTextToken;
    $body=['car'=>'test-car','buyer'=>['first_name'=>'Ana','last_name'=>'Horvat','email'=>'ana@example.com','phone'=>'+385 98 000 2201'],'additions'=>[],'payment'=>['card_number'=>'4242424242424242','exp_month'=>12,'exp_year'=>(int)date('Y')+1,'cvc'=>'123']];
    $sale=$this->withToken($token)->postJson('/api/v1/sales',$body)->assertCreated()->json('data.id');
    $this->assertDatabaseHas('Cars',['id'=>$car->id,'status'=>'reserved']);
    $this->withToken($token)->postJson('/api/v1/sales',$body)->assertConflict();
    $this->withToken($token)->getJson('/api/v1/sales/'.$sale.'.json')->assertOk();
    $other=$this->user();$this->app['auth']->forgetGuards();$this->withToken($other->createToken('other')->plainTextToken)->getJson('/api/v1/sales/'.$sale.'.json')->assertForbidden();
 }
 public function test_salesman_cannot_edit_other_inventory(){
    $owner=$this->user('salesman');$other=$this->user('salesman');$car=$this->car($owner->id);
    $this->withToken($other->createToken('test')->plainTextToken)->postJson('/api/v1/cars/'.$car->id.'/update',['price'=>1])->assertForbidden();
 }
 public function test_invalid_json_and_unknown_routes(){
    $this->call('POST','/api/v1/login',[],[],[],['CONTENT_TYPE'=>'application/json'],'{')->assertStatus(422);
    $this->getJson('/api/v1/unknown')->assertNotFound()->assertJsonPath('error.code','not_found');
 }
 public function test_inventory_upload_and_additions(){
    $user=$this->user('admin');$token=$user->createToken('test')->plainTextToken;
    $car=$this->withToken($token)->postJson('/api/v1/cars',['brand'=>'Volvo','model'=>'V60','production_year'=>2022,'mileage'=>100,'transmission'=>'automatic','is_used'=>true,'car_category'=>'estate','engine_type'=>'hybrid','price'=>25000,'description'=>'Inventory test','equipment'=>['Heated seats']])->assertCreated()->json('data');
    $this->withToken($token)->postJson('/api/v1/cars/'.$car['id'].'/update',['price'=>24000])->assertOk()->assertJsonPath('data.price.amount',24000);
    $this->withToken($token)->postJson('/api/v1/cars/'.$car['id'].'/images',[])->assertStatus(422);
    $addition=$this->withToken($token)->postJson('/api/v1/additions',['name'=>'Warranty','description'=>'Extended','price'=>500,'is_active'=>true])->assertCreated()->json('data.id');
    $this->withToken($token)->postJson('/api/v1/cars/'.$car['id'].'/additions',['addition_ids'=>[$addition]])->assertOk()->assertJsonPath('data.0.name','Warranty');
 }
 public function test_documentation_covers_every_api_route(){
    $spec=json_decode(file_get_contents(public_path('api/openapi.yaml')),true,512,JSON_THROW_ON_ERROR);
    foreach(\Illuminate\Support\Facades\Route::getRoutes() as $route){if(str_starts_with($route->uri(),'api/'))foreach(array_diff($route->methods(),['HEAD']) as $method)$this->assertArrayHasKey(strtolower($method),$spec['paths']['/'.$route->uri()]);}
    $this->get('/api-docs')->assertOk();
 }

 public function test_admin_reads_the_communication_log(){
    $file=storage_path('logs/communication-2000-01-01.log');
    $line=fn($method,$route,$status)=>json_encode(['message'=>'api_request','context'=>['request_id'=>uniqid(),'method'=>$method,'route'=>$route,'status'=>$status,'duration_ms'=>1.5,'actor_id'=>null],'datetime'=>'2000-01-01T10:00:00+00:00']);
    file_put_contents($file,$line('GET','api/v1/cars.json',200)."\nnot a request\n".$line('POST','api/v1/sales',402)."\n");
    try{
       $this->getJson('/api/v1/logs.json')->assertUnauthorized();
       $this->withToken($this->user()->createToken('t')->plainTextToken)->getJson('/api/v1/logs.json')->assertForbidden();
       $this->app['auth']->forgetGuards();
       $admin=$this->user('admin')->createToken('t')->plainTextToken;
       $this->withToken($admin)->getJson('/api/v1/logs.json?date=2000-01-01')->assertOk()->assertJsonPath('meta.summary.total',2)->assertJsonPath('meta.summary.4xx',1)->assertJsonPath('data.0.status',402)->assertJsonPath('data.1.route','api/v1/cars.json');
       $this->withToken($admin)->getJson('/api/v1/logs.json?date=2000-01-01&status=2xx')->assertOk()->assertJsonPath('meta.matching',1)->assertJsonPath('data.0.method','GET');
       $this->withToken($admin)->getJson('/api/v1/logs.json?date=2000-01-01&method=post&limit=1')->assertOk()->assertJsonPath('data.0.status',402);
       $this->withToken($admin)->getJson('/api/v1/logs.json?date=2000-01-01&status=404')->assertOk()->assertJsonPath('meta.matching',0);
       $this->withToken($admin)->getJson('/api/v1/logs.json?date=../../.env')->assertStatus(422);
       $this->withToken($admin)->getJson('/api/v1/logs.json?limit=0')->assertStatus(422);
       $this->withToken($admin)->getJson('/api/v1/logs.json?status=abc')->assertStatus(422);
    } finally { @unlink($file); }
 }
}
