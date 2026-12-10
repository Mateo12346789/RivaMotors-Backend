<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
        if (!Schema::hasTable('Roles')) Schema::create('Roles', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('name', 50)->unique();
        });
        if (!Schema::hasTable('Users')) Schema::create('Users', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('role_id');
            $table->string('first_name', 50);
            $table->string('last_name', 50);
            $table->string('email', 150)->unique();
            $table->string('password_hash', 255);
            $table->string('phone', 30)->nullable();
            $table->char('api_token', 64)->nullable()->unique();
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('role_id')->references('id')->on('Roles');
        });
        if (!Schema::hasTable('Permissions')) Schema::create('Permissions', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('name', 100)->unique();
            $table->string('description', 255)->nullable();
        });
        if (!Schema::hasTable('RolePermissions')) Schema::create('RolePermissions', function (Blueprint $table) {
            $table->integer('role_id');
            $table->integer('permission_id');
            $table->primary(array (
  0 => 'role_id',
  1 => 'permission_id',
));
            $table->foreign('role_id')->references('id')->on('Roles')->onDelete('cascade');
            $table->foreign('permission_id')->references('id')->on('Permissions')->onDelete('cascade');
        });
        if (!Schema::hasTable('Cars')) Schema::create('Cars', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('slug', 180)->nullable()->unique();
            $table->string('brand', 50);
            $table->string('model', 50);
            $table->integer('production_year');
            $table->integer('mileage');
            $table->string('transmission', 30);
            $table->integer('horsepower')->nullable();
            $table->boolean('is_used');
            $table->string('car_category', 50);
            $table->string('engine_type', 50);
            $table->integer('number_of_gears')->nullable();
            $table->decimal('price', 12, 2);
            $table->text('description');
            $table->string('vin', 17)->nullable()->unique();
            $table->string('variant', 100)->nullable();
            $table->string('colour', 100)->nullable();
            $table->string('engine', 100)->nullable();
            $table->string('drivetrain', 100)->nullable();
            $table->integer('previous_owners')->nullable();
            $table->string('consumption', 100)->nullable();
            $table->string('cutout_url', 500)->nullable();
            $table->string('status', 30)->default('available');
            $table->integer('salesman_id')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();
            $table->foreign('salesman_id')->references('id')->on('Users')->onDelete('set null');
        });
        if (!Schema::hasTable('CarImages')) Schema::create('CarImages', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('car_id');
            $table->string('image_url', 500);
            $table->boolean('is_primary')->default(false);
            $table->foreign('car_id')->references('id')->on('Cars')->onDelete('cascade');
        });
        if (!Schema::hasTable('CarEquipment')) Schema::create('CarEquipment', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('car_id');
            $table->string('name', 100);
            $table->foreign('car_id')->references('id')->on('Cars')->onDelete('cascade');
        });
        if (!Schema::hasTable('Additions')) Schema::create('Additions', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->boolean('is_active')->default(true);
        });
        if (!Schema::hasTable('CarAdditions')) Schema::create('CarAdditions', function (Blueprint $table) {
            $table->integer('car_id');
            $table->integer('addition_id');
            $table->primary(array (
  0 => 'car_id',
  1 => 'addition_id',
));
            $table->foreign('car_id')->references('id')->on('Cars')->onDelete('cascade');
            $table->foreign('addition_id')->references('id')->on('Additions')->onDelete('cascade');
        });
        if (!Schema::hasTable('Favorites')) Schema::create('Favorites', function (Blueprint $table) {
            $table->integer('user_id');
            $table->integer('car_id');
            $table->timestamp('created_at')->useCurrent();
            $table->primary(array (
  0 => 'user_id',
  1 => 'car_id',
));
            $table->foreign('user_id')->references('id')->on('Users')->onDelete('cascade');
            $table->foreign('car_id')->references('id')->on('Cars')->onDelete('cascade');
        });
        if (!Schema::hasTable('Sales')) Schema::create('Sales', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('car_id');
            $table->integer('buyer_id');
            $table->integer('salesman_id')->nullable();
            $table->string('status', 30)->default('requested');
            $table->string('payment_status', 30)->default('pending');
            $table->timestamp('requested_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();
            $table->decimal('base_car_price', 12, 2);
            $table->decimal('total_price', 12, 2);
            $table->string('payment_reference', 100)->nullable();
            $table->foreign('car_id')->references('id')->on('Cars');
            $table->foreign('buyer_id')->references('id')->on('Users');
            $table->foreign('salesman_id')->references('id')->on('Users')->onDelete('set null');
        });
        if (!Schema::hasTable('SaleAdditions')) Schema::create('SaleAdditions', function (Blueprint $table) {
            $table->integer('sale_id');
            $table->integer('addition_id');
            $table->decimal('price_at_purchase', 10, 2);
            $table->primary(array (
  0 => 'sale_id',
  1 => 'addition_id',
));
            $table->foreign('sale_id')->references('id')->on('Sales')->onDelete('cascade');
            $table->foreign('addition_id')->references('id')->on('Additions');
        });
    }
 public function down(): void { throw new RuntimeException('Automatic rollback is disabled to protect existing dealership data.'); }
};

