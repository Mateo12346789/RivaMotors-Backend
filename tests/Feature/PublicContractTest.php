<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\{Car,Addition,Sale,User,Role};
class PublicContractTest extends TestCase {
 use RefreshDatabase;
 protected function setUp():void{parent::setUp();$this->seed(\Database\Seeders\PermissionsSeeder::class);}
 private function car($status='available') {return Car::create(['slug'=>'volkswagen-golf-2022','brand'=>'Volkswagen','model'=>'Golf','production_year'=>2022,'mileage'=>35000,'transmission'=>'manual','is_used'=>1,'horsepower'=>150,'car_category'=>'hatchback','engine_type'=>'petrol','price'=>23400,'description'=>'Golf','status'=>$status]);}
 private function payload(){return ['car'=>'volkswagen-golf-2022','buyer'=>['first_name'=>'Ana','last_name'=>'Horvat','email'=>'ana@example.com','phone'=>'+385 98 000 2201'],'payment'=>['card_number'=>'4242 4242 4242 4242','exp_month'=>12,'exp_year'=>2030,'cvc'=>'123']];}
 public function test_documented_guest_purchase_and_staff_visibility(){
  $car=$this->car();$a=Addition::create(['name'=>'Winter tyres','price'=>890,'is_active'=>1]);$b=Addition::create(['name'=>'Registration','price'=>290,'is_active'=>1]);foreach([$a,$b] as $extra)DB::table('CarAdditions')->insert(['car_id'=>$car->id,'addition_id'=>$extra->id]);
  $body=$this->payload()+['additions'=>[$a->id,$b->id,$a->id],'total_price'=>1];
  $receipt=$this->postJson('/api/v1/sales',$body)->assertCreated()->assertHeader('Location')->assertHeader('Access-Control-Allow-Origin','*')->assertJsonPath('data.total_price',24580)->assertJsonPath('data.vat_included',4916)->assertJsonPath('data.stored',true)->assertJsonPath('data.status','requested')->assertJsonPath('data.payment_status','paid')->assertJsonPath('data.buyer',$body['buyer'])->assertJsonCount(2,'data.additions')->assertJsonPath('data.card',['brand'=>'visa','last4'=>'4242']);
  $this->assertMatchesRegularExpression('/^RM-\d{4}-\d{5}$/',$receipt->json('data.id'));$this->assertDatabaseHas('Cars',['id'=>$car->id,'status'=>'reserved']);$this->assertDatabaseCount('Sales',1);$this->assertDatabaseCount('Users',0);
  $this->assertStringNotContainsString('4242 4242',json_encode(Sale::first()->toArray()));$this->assertStringNotContainsString('cvc',json_encode(Sale::first()->toArray()));
  $this->getJson('/api/v1/sales/'.$receipt->json('data.id').'.json')->assertUnauthorized();
  $admin=User::create(['role_id'=>Role::where('name','admin')->value('id'),'first_name'=>'Admin','last_name'=>'Staff','email'=>'admin@example.test','password_hash'=>'unused']);
  $this->withToken($admin->createToken('test')->plainTextToken)->getJson('/api/v1/sales.json')->assertOk()->assertJsonPath('data.0.buyer.email','ana@example.com');
 }
 public function test_validation_precedes_lookup_and_reports_all_fields(){
  $this->postJson('/api/v1/sales',['car'=>'missing','buyer'=>[],'payment'=>[]])->assertStatus(422)->assertJsonPath('error.code','validation_failed')->assertJsonStructure(['error'=>['details'=>['first name','last name','email','phone','card number','expiry month','expiry year','security code']]]);
  $body=$this->payload();$body['car']='missing';$this->postJson('/api/v1/sales',$body)->assertNotFound()->assertJsonPath('error.code','car_not_found');$this->assertDatabaseCount('Sales',0);
 }
 public function test_checkout_failure_order_and_no_side_effects(){
  $car=$this->car('reserved');$body=$this->payload();$body['additions']=[999];$body['payment']['card_number']='4000 0000 0000 0002';
  $this->postJson('/api/v1/sales',$body)->assertConflict()->assertJsonPath('error.code','car_unavailable');
  $car->update(['status'=>'available']);$this->postJson('/api/v1/sales',$body)->assertStatus(422)->assertJsonPath('error.code','addition_not_offered')->assertJsonPath('error.details.additions',[999]);
  unset($body['additions']);$this->postJson('/api/v1/sales',$body)->assertStatus(402)->assertJsonPath('error.code','payment_declined');$this->assertDatabaseCount('Sales',0);$this->assertDatabaseHas('Cars',['id'=>$car->id,'status'=>'available']);
 }
 public function test_year_finance_links_methods_and_errors(){
  $this->car();$this->getJson('/api/v1/cars.json?year_from=2101')->assertStatus(422)->assertJsonPath('error.code','invalid_query');$this->getJson('/api/v1/cars.json?year_from=2100')->assertOk();
  $this->getJson('/api/v1/cars/volkswagen-golf-2022/finance.json?deposit_percent=10&months=48')->assertOk()->assertJsonPath('data.monthly_payment',503)->assertJsonPath('data.total_payable',26484)->assertJsonPath('data.total_interest',3084);
  $this->getJson('/api/v1/cars.json')->assertJsonPath('data.0.links.self','https://dk129213.github.io/FrontEndProject/api/v1/cars/volkswagen-golf-2022.json');
  foreach(['GET','PUT','PATCH','DELETE'] as $method)$this->json($method,'/api/v1/sales')->assertStatus(405)->assertJsonPath('error.code','method_not_allowed')->assertHeader('Access-Control-Allow-Origin','*');
  $this->getJson('/api/missing')->assertNotFound()->assertJsonPath('error.code','not_found');
 }
 public function test_buyer_limits_and_optional_additions(){
  $this->car();$body=$this->payload();$body['buyer']['first_name']=str_repeat('A',61);$body['buyer']['phone']='1234567';$this->postJson('/api/v1/sales',$body)->assertStatus(422)->assertJsonStructure(['error'=>['details'=>['first name','phone']]]);
  $body=$this->payload();$body['buyer']['first_name']=str_repeat('A',60);$this->postJson('/api/v1/sales',$body)->assertCreated()->assertJsonPath('data.buyer.first_name',str_repeat('A',60));
 }
}
