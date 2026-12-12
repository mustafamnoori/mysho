<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * ينشئ حساب مشرف أول مرة عند بناء المتجر على جهاز/خادم جديد.
 * ضع في ملف .env:  ADMIN_EMAIL=... و ADMIN_PASSWORD=...  ثم نفّذ:
 *   php artisan db:seed --class=AdminSeeder
 * (لا توجد كلمة مرور افتراضية عمداً.)
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! $email || ! $password) {
            $this->command?->warn('حدّد ADMIN_EMAIL و ADMIN_PASSWORD في ملف .env أولاً.');
            return;
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->name = $user->name ?: 'Admin';
        $user->password = $password; // يُشفَّر تلقائياً (cast: hashed)
        $user->role = 'admin';       // 'role' غير مسموح بتعيينه جماعياً عمداً
        $user->save();

        $this->command?->info("تم إنشاء/تحديث المشرف: {$email}");
    }
}
