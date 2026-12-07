<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Categories
        $categories = [
            ['id' => 'nasi', 'name' => 'Nasi Goreng', 'group' => 'Makanan', 'addon_type' => 'nasi', 'sort_order' => 1],
            ['id' => 'kuning', 'name' => 'Mi Kuning', 'group' => 'Makanan', 'addon_type' => 'mi', 'sort_order' => 2],
            ['id' => 'mihun', 'name' => 'Mihun', 'group' => 'Makanan', 'addon_type' => 'mi', 'sort_order' => 3],
            ['id' => 'sagu', 'name' => 'Mi Sagu', 'group' => 'Makanan', 'addon_type' => 'mi', 'sort_order' => 4],
            ['id' => 'kwetiau', 'name' => 'Kwetiau', 'group' => 'Makanan', 'addon_type' => 'mi', 'sort_order' => 5],
            ['id' => 'lauk', 'name' => 'Nasi Lauk', 'group' => 'Makanan', 'addon_type' => 'lauk', 'sort_order' => 6],
            ['id' => 'kopi', 'name' => 'Coffee', 'group' => 'Minuman', 'addon_type' => 'kopi', 'sort_order' => 7],
            ['id' => 'nonkopi', 'name' => 'Non Coffee', 'group' => 'Minuman', 'addon_type' => 'nonkopi', 'sort_order' => 8],
            ['id' => 'teh', 'name' => 'Teh', 'group' => 'Minuman', 'addon_type' => 'teh', 'sort_order' => 9],
            ['id' => 'cemilan', 'name' => 'Cemilan', 'group' => 'Lainnya', 'addon_type' => 'cemilan', 'sort_order' => 10],
        ];

        foreach ($categories as $cat) {
            DB::table('categories')->updateOrInsert(['id' => $cat['id']], array_merge($cat, ['created_at' => now(), 'updated_at' => now()]));
        }

        // 2. Add-ons
        $addons = [
            // nasi
            ['addon_type' => 'nasi', 'name' => 'Telur', 'price' => 3000],
            ['addon_type' => 'nasi', 'name' => 'Kerupuk', 'price' => 3000],
            ['addon_type' => 'nasi', 'name' => 'Sambal Extra', 'price' => 2000],
            ['addon_type' => 'nasi', 'name' => 'Air Mineral', 'price' => 7000],
            // mi
            ['addon_type' => 'mi', 'name' => 'Telur', 'price' => 3000],
            ['addon_type' => 'mi', 'name' => 'Nasi', 'price' => 5000],
            ['addon_type' => 'mi', 'name' => 'Sambal Extra', 'price' => 2000],
            ['addon_type' => 'mi', 'name' => 'Air Mineral', 'price' => 7000],
            // lauk
            ['addon_type' => 'lauk', 'name' => 'Telur', 'price' => 3000],
            ['addon_type' => 'lauk', 'name' => 'Nasi Tambah', 'price' => 5000],
            ['addon_type' => 'lauk', 'name' => 'Sambal Extra', 'price' => 2000],
            ['addon_type' => 'lauk', 'name' => 'Air Mineral', 'price' => 7000],
            // kopi
            ['addon_type' => 'kopi', 'name' => 'Extra Shot', 'price' => 5000],
            ['addon_type' => 'kopi', 'name' => 'Oat Milk', 'price' => 6000],
            ['addon_type' => 'kopi', 'name' => 'Whipped Cream', 'price' => 4000],
            // nonkopi
            ['addon_type' => 'nonkopi', 'name' => 'Whipped Cream', 'price' => 4000],
            ['addon_type' => 'nonkopi', 'name' => 'Oat Milk', 'price' => 6000],
            ['addon_type' => 'nonkopi', 'name' => 'Boba', 'price' => 5000],
            // teh
            ['addon_type' => 'teh', 'name' => 'Boba', 'price' => 5000],
            ['addon_type' => 'teh', 'name' => 'Nata de Coco', 'price' => 4000],
            // cemilan
            ['addon_type' => 'cemilan', 'name' => 'Saus Sambal', 'price' => 2000],
            ['addon_type' => 'cemilan', 'name' => 'Mayones', 'price' => 2000],
            ['addon_type' => 'cemilan', 'name' => 'Air Mineral', 'price' => 7000],
        ];

        DB::table('addons')->truncate();
        foreach ($addons as $addon) {
            DB::table('addons')->insert(array_merge($addon, ['created_at' => now(), 'updated_at' => now()]));
        }

        // 3. Menus
        $menus = [
            // Nasi Goreng
            ['category_id' => 'nasi', 'name' => 'Nasi Goreng Ayam Bawang', 'price' => 23000, 'description' => 'Nasi goreng bumbu bawang dengan telur, udang, dan ayam.', 'excluded_addons' => null],
            ['category_id' => 'nasi', 'name' => 'Nasi Goreng Ayam Merah Malaysia', 'price' => 25000, 'description' => 'Nasi goreng dengan telur, udang, dan ayam bumbu merah khas Malaysia.', 'excluded_addons' => null],
            ['category_id' => 'nasi', 'name' => 'Nasi Goreng Kari Ayam Bawang', 'price' => 25000, 'description' => 'Nasi goreng bumbu kari dan bawang dengan telur, udang, dan ayam.', 'excluded_addons' => null],
            ['category_id' => 'nasi', 'name' => 'Nasi Goreng Kari Ayam Merah Malaysia', 'price' => 28000, 'description' => 'Nasi goreng bumbu kari dengan telur, udang, dan ayam bumbu merah Malaysia.', 'excluded_addons' => null],

            // Mi Kuning
            ['category_id' => 'kuning', 'name' => 'Mi Kuning Ayam Bawang', 'price' => 23000, 'description' => 'Mi kuning bumbu bawang dengan telur, udang, dan ayam.', 'excluded_addons' => null],
            ['category_id' => 'kuning', 'name' => 'Mi Kuning Ayam Merah Malaysia', 'price' => 25000, 'description' => 'Mi kuning dengan telur, udang, dan ayam bumbu merah khas Malaysia.', 'excluded_addons' => null],

            // Mihun
            ['category_id' => 'mihun', 'name' => 'Mihun Ayam Bawang', 'price' => 23000, 'description' => 'Mihun bumbu bawang dengan telur, udang, dan ayam.', 'excluded_addons' => null],
            ['category_id' => 'mihun', 'name' => 'Mihun Ayam Merah Malaysia', 'price' => 25000, 'description' => 'Mihun dengan telur, udang, dan ayam bumbu merah khas Malaysia.', 'excluded_addons' => null],

            // Mi Sagu
            ['category_id' => 'sagu', 'name' => 'Mi Sagu Ayam Bawang', 'price' => 23000, 'description' => 'Mi sagu bumbu bawang dengan telur, udang, dan ayam.', 'excluded_addons' => null],
            ['category_id' => 'sagu', 'name' => 'Mi Sagu Ayam Merah Malaysia', 'price' => 25000, 'description' => 'Mi sagu dengan telur, udang, dan ayam bumbu merah khas Malaysia.', 'excluded_addons' => null],

            // Kwetiau
            ['category_id' => 'kwetiau', 'name' => 'Kwetiau Udang', 'price' => 23000, 'description' => 'Kwetiau goreng dengan telur dan udang.', 'excluded_addons' => null],
            ['category_id' => 'kwetiau', 'name' => 'Kwetiau Ayam Bawang', 'price' => 27000, 'description' => 'Kwetiau bumbu bawang dengan telur, udang, dan ayam.', 'excluded_addons' => null],
            ['category_id' => 'kwetiau', 'name' => 'Kwetiau Ayam Merah Malaysia', 'price' => 30000, 'description' => 'Kwetiau dengan telur, udang, dan ayam bumbu merah khas Malaysia.', 'excluded_addons' => null],

            // Nasi Lauk
            ['category_id' => 'lauk', 'name' => 'Nasi Ayam Sambal Matah', 'price' => 28000, 'description' => 'Nasi, telur, dan ayam dengan sambal matah segar.', 'excluded_addons' => null],
            ['category_id' => 'lauk', 'name' => 'Nasi Ayam Sambalado', 'price' => 28000, 'description' => 'Nasi, telur, dan ayam dengan sambalado pedas.', 'excluded_addons' => null],
            ['category_id' => 'lauk', 'name' => 'Nasi Ayam Bawang Putih', 'price' => 30000, 'description' => 'Nasi dan ayam bumbu bawang putih.', 'excluded_addons' => null],
            ['category_id' => 'lauk', 'name' => 'Nasi Ayam Merah Malaysia', 'price' => 32000, 'description' => 'Nasi dan ayam bumbu merah khas Malaysia.', 'excluded_addons' => null],
            ['category_id' => 'lauk', 'name' => 'Ayam Katsu', 'price' => 35000, 'description' => 'Ayam katsu berbalut tepung renyah, disajikan dengan nasi.', 'excluded_addons' => null],
            ['category_id' => 'lauk', 'name' => 'Curry Katsu', 'price' => 35000, 'description' => 'Ayam katsu dengan siraman saus kari, disajikan dengan nasi.', 'excluded_addons' => null],

            // Coffee
            ['category_id' => 'kopi', 'name' => 'Black Coffee', 'price' => 16000, 'description' => 'Kopi hitam tanpa susu.', 'excluded_addons' => json_encode(['Oat Milk', 'Whipped Cream'])],
            ['category_id' => 'kopi', 'name' => 'Kopi Susu Malaka', 'price' => 16000, 'description' => 'Espresso dan susu, racikan khas Kupi Malaka.', 'excluded_addons' => null],
            ['category_id' => 'kopi', 'name' => 'Kopi Aren Malaka', 'price' => 17000, 'description' => 'Kopi susu dengan gula aren.', 'excluded_addons' => null],
            ['category_id' => 'kopi', 'name' => 'Cappuccino', 'price' => 18000, 'description' => 'Espresso dengan susu dan busa susu yang tebal.', 'excluded_addons' => null],
            ['category_id' => 'kopi', 'name' => 'Coffee Latte', 'price' => 18000, 'description' => 'Espresso dengan susu yang lembut.', 'excluded_addons' => null],
            ['category_id' => 'kopi', 'name' => 'Pistachio Latte', 'price' => 20000, 'description' => 'Latte dengan sirup pistachio.', 'excluded_addons' => null],
            ['category_id' => 'kopi', 'name' => 'Vanilla Latte', 'price' => 20000, 'description' => 'Latte dengan sirup vanila.', 'excluded_addons' => null],
            ['category_id' => 'kopi', 'name' => 'Caramel Latte', 'price' => 20000, 'description' => 'Latte dengan sirup karamel.', 'excluded_addons' => null],
            ['category_id' => 'kopi', 'name' => 'Butterscotch Latte', 'price' => 21000, 'description' => 'Latte dengan sirup butterscotch yang manis dan gurih.', 'excluded_addons' => null],
            ['category_id' => 'kopi', 'name' => 'Caramel Macchiato', 'price' => 22000, 'description' => 'Espresso, susu, dan saus karamel.', 'excluded_addons' => null],

            // Non Coffee
            ['category_id' => 'nonkopi', 'name' => 'Coklat', 'price' => 18000, 'description' => 'Minuman coklat dengan susu.', 'excluded_addons' => null],
            ['category_id' => 'nonkopi', 'name' => 'Matcha', 'price' => 20000, 'description' => 'Matcha dengan susu.', 'excluded_addons' => null],
            ['category_id' => 'nonkopi', 'name' => 'Red Velvet', 'price' => 18000, 'description' => 'Minuman red velvet yang manis dan lembut.', 'excluded_addons' => null],
            ['category_id' => 'nonkopi', 'name' => 'Milo Es', 'price' => 15000, 'description' => 'Milo dingin dengan es batu.', 'excluded_addons' => null],
            ['category_id' => 'nonkopi', 'name' => 'Jeruk Peras', 'price' => 18000, 'description' => 'Perasan jeruk segar.', 'excluded_addons' => json_encode(['Oat Milk', 'Whipped Cream'])],

            // Teh
            ['category_id' => 'teh', 'name' => 'Leci Tea', 'price' => 15000, 'description' => 'Teh dengan rasa leci.', 'excluded_addons' => null],
            ['category_id' => 'teh', 'name' => 'Lemon Tea', 'price' => 15000, 'description' => 'Teh dengan perasan lemon.', 'excluded_addons' => null],
            ['category_id' => 'teh', 'name' => 'Teh Malaka', 'price' => 15000, 'description' => 'Teh racikan khas Kupi Malaka.', 'excluded_addons' => null],
            ['category_id' => 'teh', 'name' => 'Thai Tea', 'price' => 18000, 'description' => 'Teh Thailand dengan susu, manis dan creamy.', 'excluded_addons' => null],

            // Cemilan
            ['category_id' => 'cemilan', 'name' => 'Kentang Goreng', 'price' => 18000, 'description' => 'Kentang goreng renyah.', 'excluded_addons' => null],
            ['category_id' => 'cemilan', 'name' => 'Mix Platter', 'price' => 22000, 'description' => 'Aneka cemilan goreng untuk dinikmati bersama.', 'excluded_addons' => null],
            ['category_id' => 'cemilan', 'name' => 'Salad Sayur', 'price' => 20000, 'description' => 'Sayuran segar dengan saus.', 'excluded_addons' => null],
            ['category_id' => 'cemilan', 'name' => 'Chicken Cordon Blue', 'price' => 20000, 'description' => 'Ayam isi keju dan daging, digoreng renyah.', 'excluded_addons' => null],
            ['category_id' => 'cemilan', 'name' => 'Enoki Krispi', 'price' => 18000, 'description' => 'Jamur enoki goreng tepung yang renyah.', 'excluded_addons' => null],
        ];

        DB::table('menus')->truncate();
        foreach ($menus as $m) {
            DB::table('menus')->insert(array_merge($m, [
                'is_available' => true,
                'created_at' => now(),
                'updated_at' => now()
            ]));
        }

        // 4. Sample Orders (Dikosongkan untuk testing alur pesanan dari tampilan-pelanggan ke dashboard admin)
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('order_items')->truncate();
        DB::table('orders')->truncate();
        DB::table('activity_logs')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // Database transaksi siap digunakan dalam kondisi bersih (kosongan).
        // Pesanan yang dibuat oleh pelanggan dari tampilan-pelanggan akan masuk langsung ke tabel orders.
    }
}
