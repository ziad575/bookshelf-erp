<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');
        $name = env('ADMIN_NAME', 'BookShelf Administrator');

        if (!$email || !$password) {
            throw new RuntimeException(
                'أضف ADMIN_EMAIL و ADMIN_PASSWORD إلى ملف .env ثم أعد تشغيل هذا Seeder.'
            );
        }

        $user = User::firstOrNew(['email' => $email]);

        if (!$user->exists) {
            $user->name = $name;
            $user->password = Hash::make($password);
        }

        $user->forceFill(['role' => 'admin'])->save();
    }
}