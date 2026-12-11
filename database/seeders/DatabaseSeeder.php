<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\Booking;
use App\Models\CampLot;
use App\Models\CampLotCategory;
use App\Models\Campsite;
use App\Models\CampsiteImage;
use App\Models\CampsiteMembership;
use App\Models\Facility;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        $admin = User::firstOrCreate(['email' => 'admin@lamancamp.test'], [
            'name' => 'System Admin', 'password' => $password, 'role' => 'super_admin',
            'phone' => '0120000000', 'locale' => 'en', 'is_active' => true,
        ]);
        $owner = User::firstOrCreate(['email' => 'owner@lamancamp.test'], [
            'name' => 'Aminah Camp', 'password' => $password, 'role' => 'owner',
            'phone' => '0123456789', 'locale' => 'en', 'is_active' => true,
        ]);
        $owner2 = User::firstOrCreate(['email' => 'owner2@lamancamp.test'], [
            'name' => 'Rizal Hills', 'password' => $password, 'role' => 'owner',
            'phone' => '0198765432', 'locale' => 'ms', 'is_active' => true,
        ]);
        $guest = User::firstOrCreate(['email' => 'guest@lamancamp.test'], [
            'name' => 'Guest Camper', 'password' => $password, 'role' => 'customer',
            'phone' => '0112222333', 'locale' => 'en', 'is_active' => true,
        ]);

        $facilityData = [
            ['name_en' => 'Toilet', 'name_ms' => 'Tandas', 'icon' => 'toilet'],
            ['name_en' => 'Shower', 'name_ms' => 'Pancuran', 'icon' => 'shower'],
            ['name_en' => 'Fire pit', 'name_ms' => 'Kawasan api unggun', 'icon' => 'fire'],
            ['name_en' => 'Picnic table', 'name_ms' => 'Meja piknik', 'icon' => 'picnic'],
            ['name_en' => 'Power supply', 'name_ms' => 'Bekalan elektrik', 'icon' => 'power'],
            ['name_en' => 'Lake view', 'name_ms' => 'Pemandangan tasik', 'icon' => 'lake'],
            ['name_en' => 'Parking', 'name_ms' => 'Parkir', 'icon' => 'parking'],
            ['name_en' => 'WiFi', 'name_ms' => 'WiFi', 'icon' => 'wifi'],
        ];
        foreach ($facilityData as $facility) {
            Facility::firstOrCreate(['name_en' => $facility['name_en']], $facility);
        }
        $facilityIds = Facility::pluck('id', 'name_en');

        $sites = [
            [
                'slug' => 'bukit-cempaka', 'owner' => $owner, 'status' => 'published',
                'name_en' => 'Bukit Cempaka Retreat', 'name_ms' => 'Peranginan Bukit Cempaka',
                'tagline_en' => 'Wake up to misty hills and birdsong',
                'tagline_ms' => 'Bangun dengan kabus bukit dan kicauan burung',
                'description_en' => "A quiet hillside campsite with wide open grass, a small lake and well-spaced lots. Perfect for families and first-time campers who want comfort without losing the wild feel.",
                'description_ms' => "Tapak perkhemahan di Bukit yang tenang dengan padang rumput luas, tasik kecil dan lot yang jaraknya luas. Sesuai untuk keluarga dan pemula yang mahu keselesaan tanpa kehilangan suasana alam.",
                'address' => 'Lot 12, Jalan Bukit Cempaka', 'district' => 'Hulu Langat', 'state' => 'Selangor',
                'postcode' => '43100', 'phone' => '012-345 6789', 'email' => 'hello@bukitcempaka.test',
                'policies_en' => "Check-in from 2pm, check-out by 12pm. Quiet hours after 10pm. Keep the campsite clean and respect other campers.",
                'policies_ms' => "Daftar masuk dari 2 petang, daftar keluar sebelum 12 tengah hari. Waktu senyap selepas 10 malam. Jaga kebersihan dan hormati pengunjung lain.",
            ],
            [
                'slug' => 'tasik-embun', 'owner' => $owner2, 'status' => 'published',
                'name_en' => 'Tasik Embun Campsite', 'name_ms' => 'Tapak Khemah Tasik Embun',
                'tagline_en' => 'Lakeside mornings, starry nights',
                'tagline_ms' => 'Pagi tepi tasik, malam penuh bintang',
                'description_en' => "Lakeside camping with gentle trails, shaded lots and a dedicated campfire area. Bring your kayak or just sit by the water.",
                'description_ms' => "Berkhemah tepi tasik dengan laluan lembut, lot berlorek dan kawasan api unggun. Bawa kayak atau sekadar duduk tepi air.",
                'address' => 'Kampung Tasik Embun', 'district' => 'Kajang', 'state' => 'Selangor',
                'postcode' => '43000', 'phone' => '019-876 5432', 'email' => 'hello@tasikembun.test',
            ],
            [
                'slug' => 'hutan-senja', 'owner' => $owner2, 'status' => 'draft',
                'name_en' => 'Hutan Senja', 'name_ms' => 'Hutan Senja',
                'tagline_en' => 'Sunset forest escape (coming soon)',
                'tagline_ms' => 'Pelarian hutan senja (akan datang)',
                'district' => 'Semenyih', 'state' => 'Selangor',
            ],
        ];

        foreach ($sites as $site) {
            $ownerUser = $site['owner'];
            unset($site['owner']);

            $campsite = Campsite::firstOrCreate(['slug' => $site['slug']], $site + ['owner_id' => $ownerUser->id]);

            if (! $campsite->wasRecentlyCreated) {
                continue;
            }

            CampsiteMembership::firstOrCreate([
                'campsite_id' => $campsite->id, 'user_id' => $ownerUser->id,
            ], ['status' => 'active']);

            $planPath = 'plans/'.$campsite->id.'/plan.svg';
            Storage::disk('public')->put($planPath, file_get_contents(public_path('assets/demo/site-plan.svg')));
            $campsite->update([
                'plan_path' => $planPath, 'plan_width' => 1200, 'plan_height' => 800, 'plan_version' => 1,
            ]);

            foreach (['gallery-sunrise.svg', 'gallery-riverside.svg'] as $index => $file) {
                $imagePath = 'campsites/'.$campsite->id.'/gallery/'.$file;
                Storage::disk('public')->put($imagePath, file_get_contents(public_path('assets/demo/'.$file)));
                CampsiteImage::create([
                    'campsite_id' => $campsite->id,
                    'path' => $imagePath,
                    'caption' => $index === 0 ? 'Morning at the campsite' : 'By the water',
                    'alt' => $campsite->name,
                    'sort_order' => $index + 1,
                    'is_main' => $index === 0,
                ]);
            }

            $standard = CampLotCategory::create([
                'campsite_id' => $campsite->id, 'name_en' => 'Standard Tent', 'name_ms' => 'Khemah Standard',
                'description_en' => 'Open grass lots for classic tent camping.', 'sort_order' => 1,
            ]);
            $premium = CampLotCategory::create([
                'campsite_id' => $campsite->id, 'name_en' => 'Premium Platform', 'name_ms' => 'Platform Premium',
                'description_en' => 'Raised wooden platforms with extra comfort.', 'sort_order' => 2,
            ]);

            $lots = [
                ['code' => 'A01', 'name_en' => 'Standard Lot A01', 'name_ms' => 'Lot Standard A01', 'category' => $standard,
                    'capacity' => 4, 'price' => 85, 'deposit' => 50, 'coords' => ['x' => 10, 'y' => 22.5, 'w' => 12.5, 'h' => 13.75],
                    'facilities' => ['Toilet', 'Fire pit', 'Picnic table']],
                ['code' => 'A02', 'name_en' => 'Standard Lot A02', 'name_ms' => 'Lot Standard A02', 'category' => $standard,
                    'capacity' => 4, 'price' => 85, 'deposit' => 50, 'coords' => ['x' => 26.7, 'y' => 22.5, 'w' => 12.5, 'h' => 13.75],
                    'facilities' => ['Toilet', 'Shower', 'Parking']],
                ['code' => 'A03', 'name_en' => 'Standard Lot A03', 'name_ms' => 'Lot Standard A03', 'category' => $standard,
                    'capacity' => 5, 'price' => 95, 'deposit' => 50, 'coords' => ['x' => 43.3, 'y' => 22.5, 'w' => 12.5, 'h' => 13.75],
                    'facilities' => ['Toilet', 'Lake view', 'Fire pit']],
                ['code' => 'B01', 'name_en' => 'Premium Lot B01', 'name_ms' => 'Lot Premium B01', 'category' => $premium,
                    'capacity' => 4, 'price' => 150, 'deposit' => 100, 'coords' => ['x' => 10, 'y' => 60, 'w' => 12.5, 'h' => 13.75],
                    'facilities' => ['Power supply', 'Shower', 'WiFi', 'Picnic table']],
                ['code' => 'B02', 'name_en' => 'Premium Lot B02', 'name_ms' => 'Lot Premium B02', 'category' => $premium,
                    'capacity' => 6, 'price' => 180, 'deposit' => 100, 'coords' => ['x' => 26.7, 'y' => 60, 'w' => 12.5, 'h' => 13.75],
                    'facilities' => ['Power supply', 'Shower', 'Lake view', 'WiFi']],
                ['code' => 'C01', 'name_en' => 'Lakeside Platform C01', 'name_ms' => 'Platform Tepi Tasik C01', 'category' => $premium,
                    'capacity' => 6, 'price' => 210, 'deposit' => 120, 'coords' => ['x' => 65, 'y' => 57.5, 'w' => 15.8, 'h' => 15],
                    'facilities' => ['Power supply', 'Shower', 'Lake view', 'Fire pit', 'Parking']],
            ];

            $palette = ['#C09030', '#2F7D6D', '#3C6E9F', '#A8553A', '#7A5C9E', '#C06A2E'];

            foreach ($lots as $index => $lot) {
                $model = CampLot::create([
                    'campsite_id' => $campsite->id,
                    'category_id' => $lot['category']->id,
                    'code' => $lot['code'],
                    'name_en' => $lot['name_en'],
                    'name_ms' => $lot['name_ms'],
                    'description_en' => 'A comfortable lot with easy access to shared facilities.',
                    'description_ms' => 'Lot yang selesa dengan akses mudah ke kemudahan bersama.',
                    'capacity' => $lot['capacity'],
                    'price_per_night' => $lot['price'],
                    'deposit_amount' => $lot['deposit'],
                    'size_sqm' => '6m x 8m',
                    'shape' => 'rect',
                    'color' => $palette[$index % count($palette)],
                    'coordinates' => $lot['coords'],
                    'status' => 'active',
                    'sort_order' => $index + 1,
                ]);
                $model->facilities()->sync(array_values(array_filter($facilityIds->only($lot['facilities'])->all())));
            }
        }

        $bukit = Campsite::where('slug', 'bukit-cempaka')->first();
        $tasik = Campsite::where('slug', 'tasik-embun')->first();

        if ($bukit) {
            $lot = $bukit->lots()->where('code', 'A01')->first();
            $booking = Booking::firstOrCreate(['reference' => 'LC-DEMO001'], [
                'campsite_id' => $bukit->id, 'camp_lot_id' => $lot->id, 'user_id' => $guest->id,
                'guest_name' => $guest->name, 'guest_email' => $guest->email, 'guest_phone' => $guest->phone,
                'check_in' => now()->addDays(5)->toDateString(), 'check_out' => now()->addDays(7)->toDateString(),
                'nights' => 2, 'guests' => 4, 'subtotal' => 170, 'deposit' => 50, 'fees' => 0, 'total' => 220,
                'status' => 'confirmed', 'payment_status' => 'paid', 'payment_option' => 'full',
                'payable_amount' => 220, 'paid_amount' => 220, 'toyyibpay_refno' => 'DEMO-REF-001',
            ]);
            Payment::firstOrCreate(['bill_code' => 'DEMO-BILL-001'], [
                'booking_id' => $booking->id, 'reference' => 'DEMO-REF-001', 'amount' => 220,
                'status' => 'paid', 'paid_at' => now()->subDays(2),
            ]);
        }

        if ($tasik) {
            $lot = $tasik->lots()->where('code', 'C01')->first();
            Booking::firstOrCreate(['reference' => 'LC-DEMO002'], [
                'campsite_id' => $tasik->id, 'camp_lot_id' => $lot->id, 'user_id' => $guest->id,
                'guest_name' => $guest->name, 'guest_email' => $guest->email, 'guest_phone' => $guest->phone,
                'check_in' => now()->addDays(10)->toDateString(), 'check_out' => now()->addDays(12)->toDateString(),
                'nights' => 2, 'guests' => 3, 'subtotal' => 420, 'deposit' => 120, 'fees' => 0, 'total' => 540,
                'status' => 'pending_payment', 'payment_status' => 'unpaid', 'payment_option' => 'full',
                'payable_amount' => 540, 'paid_amount' => 0,
            ]);
        }

        foreach (['toyyibpay_mode' => 'sandbox', 'platform_fee_percent' => 0, 'platform_fee_fixed' => 0] as $key => $value) {
            if (AppSetting::where('key', $key)->doesntExist()) {
                AppSetting::create(['key' => $key, 'value' => (string) $value]);
            }
        }

        $this->command?->info('Seeded LamanCamp demo data. Password for all demo accounts: password');
        $this->command?->info('Accounts: admin@lamancamp.test | owner@lamancamp.test | owner2@lamancamp.test | guest@lamancamp.test');
    }
}
