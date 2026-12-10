<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\{Role,Permission};
class PermissionsSeeder extends Seeder {
 public function run(): void {
    $rules=['guest'=>['view_cars'],'user'=>['view_cars','manage_favorites','buy_cars'],'salesman'=>['view_cars','manage_cars'],'admin'=>['view_cars','manage_favorites','buy_cars','manage_cars','manage_all_cars','manage_additions','manage_users']];
    foreach($rules as $name=>$permissions){$role=Role::firstOrCreate(['name'=>$name]);foreach($permissions as $name){$permission=Permission::firstOrCreate(['name'=>$name]);DB::table('RolePermissions')->insertOrIgnore(['role_id'=>$role->id,'permission_id'=>$permission->id]);}}
 }
}
