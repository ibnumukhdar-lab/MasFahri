<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\User;
if (in_array('--hapus', $argv, true)) { User::where('email', 'uji.kartu@uji.test')->delete(); echo "akun uji dihapus\n"; exit; }
User::updateOrCreate(['email' => 'uji.kartu@uji.test'], ['name' => 'Panitia Uji Kartu', 'password' => bcrypt('UjiKartu2026!'), 'peran' => 'super_admin', 'aktif' => true]);
echo "akun siap\n";
