<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$n = DB::table('users')->where('email', 'uji.gesenta@contoh.test')->delete();
echo "user_uji_dihapus={$n} total=" . DB::table('users')->count() . "\n";
