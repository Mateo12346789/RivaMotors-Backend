<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\{User,Role,Car};
use Illuminate\Support\Facades\Log;
class BackofficeTest extends TestCase {
 use RefreshDatabase;
 private function account($role){return User::create(['role_id'=>Role::where('name',$role)->value('id'),'first_name'=>'Test','last_name'=>'Staff','email'=>uniqid().'@example.test','password_hash'=>password_hash('test-password',PASSWORD_DEFAULT)]);}
 protected function setUp():void{parent::setUp();$this->seed(\Database\Seeders\PermissionsSeeder::class);}
 public function test_backend_has_no_backoffice_page_and_protects_inventory(){ $this->get('/backoffice')->assertNotFound();$this->getJson('/api/v1/backoffice/cars')->assertUnauthorized(); }
 public function test_only_staff_can_access_backoffice_and_inventory_is_scoped(){
  $buyer=$this->account('user');$this->withToken($buyer->createToken('test')->plainTextToken)->getJson('/api/v1/backoffice/me')->assertForbidden();$this->app['auth']->forgetGuards();
  $salesman=$this->account('salesman');$other=$this->account('salesman');
  foreach([$salesman,$other] as $u)Car::create(['slug'=>'car-'.$u->id,'brand'=>'Volvo','model'=>'V60','production_year'=>2022,'mileage'=>100,'transmission'=>'automatic','is_used'=>1,'car_category'=>'estate','engine_type'=>'hybrid','price'=>25000,'description'=>'Test','salesman_id'=>$u->id]);
  $token=$salesman->createToken('staff')->plainTextToken;
  $this->withToken($token)->getJson('/api/v1/backoffice/me')->assertOk()->assertJsonPath('data.permissions.0','manage_cars');
  $this->withToken($token)->getJson('/api/v1/backoffice/cars')->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.salesman_id',$salesman->id);
  $this->withToken($token)->getJson('/api/v1/backoffice/cars/'.Car::where('salesman_id',$other->id)->value('id'))->assertForbidden();
 }
 public function test_communication_log_excludes_credentials_and_payment_data(){
  $logger=\Mockery::mock();Log::shouldReceive('channel')->with('communication')->andReturn($logger);
  $logger->shouldReceive('info')->once()->with('api_request',\Mockery::on(fn($data)=>$data['status']===401 && isset($data['request_id'],$data['duration_ms']) && !str_contains(json_encode($data),'sensitive')));
  $this->postJson('/api/v1/login',['email'=>'sensitive@example.test','password'=>'sensitive','payment'=>['card_number'=>'sensitive']])->assertUnauthorized()->assertHeader('X-Request-ID');
 }
 public function test_photo_upload_and_removal(){
  $admin=$this->account('admin');$car=Car::create(['slug'=>'photo-test','brand'=>'Volvo','model'=>'V60','production_year'=>2022,'mileage'=>100,'transmission'=>'automatic','is_used'=>1,'car_category'=>'estate','engine_type'=>'hybrid','price'=>25000,'description'=>'Test','salesman_id'=>$admin->id]);
  $token=$admin->createToken('test')->plainTextToken;
  $photo=$this->withToken($token)->post('/api/v1/cars/'.$car->id.'/images',['image'=>\Illuminate\Http\UploadedFile::fake()->createWithContent('test.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=')),'is_primary'=>'1'],['Accept'=>'application/json'])->assertCreated()->json('data.0');
  $stored=\App\Models\CarImage::findOrFail($photo['id']);$path=public_path(substr($stored->image_url,7));
  $this->assertFileExists($path);
  $this->withToken($token)->postJson('/api/v1/images/'.$photo['id'].'/delete')->assertOk();$this->assertFileDoesNotExist($path);
 }
}


