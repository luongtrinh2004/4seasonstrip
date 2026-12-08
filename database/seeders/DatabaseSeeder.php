<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Vai trò, quyền và tài khoản mặc định (admin@travel.com, staff@travel.com).
        $this->call(RoleAndPermissionSeeder::class);

        // Tài khoản quản trị dùng cho môi trường phát triển.
        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'Quản trị viên',
                'password' => Hash::make('123456'),
                'email_verified_at' => now(),
            ],
        );
        $admin->syncRoles(['admin']);

        // Dữ liệu mẫu (tour, khách hàng, booking…) KHÔNG nạp mặc định.
        // Khi cần dữ liệu demo: php artisan db:seed --class=VietnamDemoSeeder
    }
}
