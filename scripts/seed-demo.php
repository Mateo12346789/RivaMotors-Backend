<?php
require dirname(__DIR__).'/vendor/autoload.php';
$app=require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(config('database.connections.mysql.database')!=='riva_demo')throw new RuntimeException('Only riva_demo is allowed.');
$file=dirname(__DIR__).'/.demo-credentials.txt';
if(!file_exists($file)){
    $password=bin2hex(random_bytes(10));
    file_put_contents($file,"Local demo only\nAdmin: admin@riva.test\nBuyer: buyer@riva.test\nPassword: $password\n");
}else{preg_match('/Password: (.+)/',file_get_contents($file),$m);$password=trim($m[1]);}
putenv('RIVA_DEMO_PASSWORD='.$password);
Illuminate\Support\Facades\Artisan::call('migrate',['--force'=>true]);
Illuminate\Support\Facades\Artisan::call('db:seed',['--class'=>'DemoSeeder','--force'=>true]);
echo "Demo ready. Login details are in .demo-credentials.txt.\n";
