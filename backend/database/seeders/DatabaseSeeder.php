<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

        $buyer = User::query()->updateOrCreate(
            ['email' => 'buyer@example.com'],
            ['id' => 1, 'name' => '測試買家', 'password' => Hash::make('password')]
        );
        $buyer->syncRoles(['customer']);

        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => '測試管理員', 'password' => Hash::make('password')]
        );
        $admin->syncRoles(['admin']);

        DB::table('categories')->upsert([
            ['id' => 1, 'name' => '數位電子書', 'slug' => 'ebooks', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => '軟體啟動序號', 'slug' => 'software-keys', 'created_at' => now(), 'updated_at' => now()],
        ], ['id'], ['name', 'slug', 'updated_at']);

        Storage::disk('local')->put(
            'products/laravel-guide.txt',
            "這是 Laravel 全端開發實戰手冊的數位內容測試檔。\n感謝購買！"
        );

        DB::table('products')->upsert([
            [
                'id' => 1, 'category_id' => 1, 'name' => 'Laravel 全端開發實戰手冊',
                'description' => '購買後立即解鎖私有檔案下載權限。',
                'price' => 450.00, 'type' => 'file', 'file_path' => 'products/laravel-guide.txt',
                'cover_image' => null, 'is_active' => true, 'deleted_at' => null,
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => 2, 'category_id' => 2, 'name' => '專業剪輯軟體 1 年期授權序號',
                'description' => '購買後自動從庫存配發唯一啟動碼。',
                'price' => 1200.00, 'type' => 'serial_key', 'file_path' => null,
                'cover_image' => null, 'is_active' => true, 'deleted_at' => null,
                'created_at' => now(), 'updated_at' => now(),
            ],
        ], ['id'], [
            'category_id', 'name', 'description', 'price', 'type', 'file_path',
            'cover_image', 'is_active', 'deleted_at', 'updated_at',
        ]);

        // 只補上不存在的測試序號，避免重跑 seeder 時把已售出的序號重設為未售出。
        DB::table('product_serial_keys')->insertOrIgnore(
            collect(['PRO-2026-AAAA-1111', 'PRO-2026-BBBB-2222', 'PRO-2026-CCCC-3333'])
                ->map(fn (string $serialCode) => [
                    'product_id' => 2, 'serial_code' => $serialCode, 'order_item_id' => null,
                    'is_sold' => false, 'created_at' => now(), 'updated_at' => now(),
                ])
                ->all()
        );
    }
}
