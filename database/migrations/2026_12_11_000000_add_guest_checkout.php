<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::table('Sales',function(Blueprint $table){
   $table->integer('buyer_id')->nullable()->change();
   $table->string('customer_first_name',60)->nullable();
   $table->string('customer_last_name',60)->nullable();
   $table->string('customer_email',254)->nullable();
   $table->string('customer_phone',30)->nullable();
  });
 }
 public function down():void {throw new RuntimeException('Guest sales contain customer records; automatic destructive rollback is disabled.');}
};
