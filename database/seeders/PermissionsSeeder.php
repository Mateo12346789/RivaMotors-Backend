<?php
namespace Database\Seeders;

use App\Models\{Role, Permission};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// The roles and what each may do (Roles, Permissions, RolePermissions). Safe to run again.
class PermissionsSeeder extends Seeder {
    const ROLES = [
        'guest' => ['view_cars'],
        'user' => ['view_cars', 'manage_favorites', 'buy_cars'],
        'salesman' => ['view_cars', 'manage_cars'],
        'admin' => ['view_cars', 'manage_favorites', 'buy_cars', 'manage_cars', 'manage_all_cars', 'manage_additions', 'manage_users', 'view_logs'],
    ];

    public function run(): void {
        foreach (self::ROLES as $roleName => $permissions) {
            $role = Role::firstOrCreate(['name' => $roleName]);
            foreach ($permissions as $permissionName) {
                $permission = Permission::firstOrCreate(['name' => $permissionName]);
                DB::table('RolePermissions')->insertOrIgnore(['role_id' => $role->id, 'permission_id' => $permission->id]);
            }
        }
    }
}
