<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

DB::table('users')->where('email', 'uji.gesenta@contoh.test')->delete();

DB::table('users')->insert([
    'name' => 'Uji Gesenta',
    'email' => 'uji.gesenta@contoh.test',
    'password' => Hash::make('UjiGesenta123!'),
    'peran' => 'admin',
    'aktif' => 1,
    'created_at' => now(),
    'updated_at' => now(),
]);

echo 'user_uji_dibuat total=' . DB::table('users')->count() . "\n";
