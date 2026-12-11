<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CampLot;
use App\Models\Campsite;
use App\Models\CampsiteMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LamanCampTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed();
    }

    public function test_public_pages_render_demo_campsites_and_gallery(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Bukit Cempaka Retreat')
            ->assertSee('Tasik Embun Campsite')
            ->assertSee('Find your next favourite campsite');

        $this->get('/campsites/bukit-cempaka')
            ->assertOk()
            ->assertSee('Moments from the campsite')
            ->assertSee('gallery-sunrise.svg')
            ->assertSee('Standard Lot A01');
    }

    public function test_owner_can_upload_and_delete_a_gallery_image(): void
    {
        $owner = User::where('email', 'owner@lamancamp.test')->firstOrFail();
        $campsite = Campsite::where('slug', 'bukit-cempaka')->firstOrFail();

        $this->actingAs($owner)
            ->get('/owner/campsite?campsite='.$campsite->slug)
            ->assertOk()
            ->assertDontSee(__('owner.gallery_title'))
            ->assertDontSee(route('owner.campsite.images.store'), false);

        $this->actingAs($owner)
            ->get('/owner/gallery?campsite='.$campsite->slug)
            ->assertOk()
            ->assertSee(__('owner.gallery_title'))
            ->assertSee('id="gallery-dropzone"', false)
            ->assertSee('id="gallery-staging"', false)
            ->assertSee(route('owner.campsite.images.store'), false);

        $this->actingAs($owner)
            ->from('/owner/gallery?campsite='.$campsite->slug)
            ->post('/owner/campsite/images?campsite='.$campsite->slug, [
                'captions' => ['A test photo', 'Second view'],
                'images' => [
                    UploadedFile::fake()->image('gallery-test.jpg', 1200, 800),
                    UploadedFile::fake()->image('gallery-test-2.png', 1200, 800),
                ],
            ])
            ->assertRedirect('/owner/gallery?campsite='.$campsite->slug)
            ->assertSessionHas('success', __('owner.gallery_uploaded'));

        $image = $campsite->images()->where('caption', 'A test photo')->firstOrFail();
        $second = $campsite->images()->where('caption', 'Second view')->firstOrFail();
        Storage::disk('public')->assertExists($image->path);
        Storage::disk('public')->assertExists($second->path);
        $this->assertSame(4, $campsite->images()->count());

        $this->actingAs($owner)
            ->delete('/owner/campsite/images/'.$image->id.'?campsite='.$campsite->slug)
            ->assertRedirect()
            ->assertSessionHas('success', __('owner.gallery_deleted'));

        $this->assertDatabaseMissing('campsite_images', ['id' => $image->id]);
        Storage::disk('public')->assertMissing($image->path);
    }

    public function test_revoked_membership_blocks_owner_workspace_access(): void
    {
        $owner = User::where('email', 'owner@lamancamp.test')->firstOrFail();
        $campsite = Campsite::where('slug', 'bukit-cempaka')->firstOrFail();

        CampsiteMembership::where('campsite_id', $campsite->id)
            ->where('user_id', $owner->id)
            ->update(['status' => 'revoked', 'revoked_at' => now()]);

        $this->actingAs($owner)
            ->get('/owner?campsite='.$campsite->slug)
            ->assertForbidden();
    }

    public function test_booking_prevents_overlapping_dates(): void
    {
        $guest = User::where('email', 'guest@lamancamp.test')->firstOrFail();
        $existing = Booking::where('reference', 'LC-DEMO001')->firstOrFail();
        $bookingsBefore = Booking::count();

        $this->actingAs($guest)
            ->post('/bookings', [
                'campsite_id' => $existing->campsite_id,
                'lot_id' => $existing->camp_lot_id,
                'check_in' => $existing->check_in->toDateString(),
                'check_out' => $existing->check_out->toDateString(),
                'guests' => 2,
                'guest_name' => $guest->name,
                'guest_email' => $guest->email,
            ])
            ->assertRedirect()
            ->assertSessionHas('error', __('booking.unavailable'));

        $this->assertSame($bookingsBefore, Booking::count());
    }

    public function test_locale_can_switch_between_english_and_malay(): void
    {
        $this->from('/')
            ->post('/locale', ['locale' => 'ms', 'redirect' => url('/')])
            ->assertRedirect(url('/'));

        $this->get('/')
            ->assertOk()
            ->assertSee('Teroka tapak');
    }

    public function test_login_page_shows_demo_account_shortcuts_in_local_environment(): void
    {
        $this->app['env'] = 'local';

        $this->get('/login')
            ->assertOk()
            ->assertSee('data-email="admin@lamancamp.test"', false)
            ->assertSee('data-email="owner@lamancamp.test"', false)
            ->assertSee('data-email="owner2@lamancamp.test"', false)
            ->assertSee('data-email="guest@lamancamp.test"', false);
    }

    public function test_owner_can_save_drawn_lot_overlays_from_json(): void
    {
        $owner = User::where('email', 'owner@lamancamp.test')->firstOrFail();
        $lot = CampLot::where('campsite_id', Campsite::where('slug', 'bukit-cempaka')->firstOrFail()->id)
            ->firstOrFail();

        $coordinates = ['points' => [
            ['x' => 10, 'y' => 20],
            ['x' => 30, 'y' => 20],
            ['x' => 30, 'y' => 40],
        ]];

        $this->actingAs($owner)
            ->post('/owner/map/lots?campsite=bukit-cempaka', [
                'lots' => json_encode([[
                    'id' => $lot->id,
                    'shape' => 'polygon',
                    'color' => '#2f7d6d',
                    'coordinates' => $coordinates,
                ]]),
            ])
            ->assertRedirect()
            ->assertSessionHas('success', __('map.saved'));

        $lot->refresh();
        $this->assertSame('polygon', $lot->shape);
        $this->assertSame('#2F7D6D', $lot->color);
        $this->assertSame($coordinates, $lot->coordinates);
    }

    public function test_guest_can_add_items_to_cart_and_checkout(): void
    {
        $guest = User::where('email', 'guest@lamancamp.test')->firstOrFail();
        $campsite = Campsite::where('slug', 'bukit-cempaka')->firstOrFail();
        $lots = CampLot::where('campsite_id', $campsite->id)->where('status', 'active')->take(2)->get();

        $this->assertCount(2, $lots);

        foreach ($lots as $lot) {
            $this->actingAs($guest)
                ->post('/cart/add', [
                    'campsite_id' => $campsite->id,
                    'lot_id' => $lot->id,
                    'check_in' => '2027-01-10',
                    'check_out' => '2027-01-12',
                    'guests' => 1,
                ])
                ->assertRedirect(route('cart.index'));
        }

        $this->actingAs($guest)
            ->get('/cart')
            ->assertOk()
            ->assertSee($lots[0]->name)
            ->assertSee($lots[1]->name);

        $bookingsBefore = Booking::count();

        $this->actingAs($guest)
            ->post('/cart/checkout')
            ->assertRedirect(route('cart.success'));

        $this->assertSame($bookingsBefore + 2, Booking::count());
        $this->assertNull(session('cart'));
    }

    public function test_cart_payment_is_combined_into_one_bill(): void
    {
        $guest = User::where('email', 'guest@lamancamp.test')->firstOrFail();
        $campsite = Campsite::where('slug', 'bukit-cempaka')->firstOrFail();
        $lots = CampLot::where('campsite_id', $campsite->id)->where('status', 'active')->take(2)->get();

        foreach ($lots as $lot) {
            $this->actingAs($guest)->post('/cart/add', [
                'campsite_id' => $campsite->id,
                'lot_id' => $lot->id,
                'check_in' => '2027-02-10',
                'check_out' => '2027-02-12',
                'guests' => 1,
            ]);
        }

        $this->actingAs($guest)->post('/cart/checkout')->assertRedirect(route('cart.success'));

        \App\Models\AppSetting::set('toyyibpay_mode', 'sandbox');
        \App\Models\AppSetting::set('toyyibpay_sandbox_secret', 'secret123', true);
        \App\Models\AppSetting::set('toyyibpay_sandbox_category', 'cat123', true);

        \Illuminate\Support\Facades\Http::fake([
            'dev.toyyibpay.com/*' => \Illuminate\Support\Facades\Http::response([['BillCode' => 'CARTBILL1']], 200),
        ]);

        $ids = session('last_checkout_bookings');
        $this->assertCount(2, $ids);

        $this->actingAs($guest)
            ->post('/cart/pay')
            ->assertRedirect('https://dev.toyyibpay.com/CARTBILL1');

        foreach ($ids as $id) {
            $this->assertSame('CARTBILL1', Booking::findOrFail($id)->toyyibpay_bill_code);
        }

        $payment = \App\Models\Payment::where('bill_code', 'CARTBILL1')->firstOrFail();
        $expected = (float) Booking::whereIn('id', $ids)->sum('total');
        $this->assertEquals($expected, (float) $payment->amount);
    }

    public function test_cart_combined_payment_confirms_all_bookings(): void
    {
        $guest = User::where('email', 'guest@lamancamp.test')->firstOrFail();
        $campsite = Campsite::where('slug', 'bukit-cempaka')->firstOrFail();
        $lots = CampLot::where('campsite_id', $campsite->id)->where('status', 'active')->take(2)->get();

        foreach ($lots as $lot) {
            $this->actingAs($guest)->post('/cart/add', [
                'campsite_id' => $campsite->id,
                'lot_id' => $lot->id,
                'check_in' => '2027-03-10',
                'check_out' => '2027-03-12',
                'guests' => 1,
            ]);
        }

        $this->actingAs($guest)->post('/cart/checkout')->assertRedirect(route('cart.success'));
        $ids = session('last_checkout_bookings');

        \App\Models\AppSetting::set('toyyibpay_mode', 'sandbox');
        \App\Models\AppSetting::set('toyyibpay_sandbox_secret', 'secret123', true);
        \App\Models\AppSetting::set('toyyibpay_sandbox_category', 'cat123', true);

        foreach ($ids as $id) {
            Booking::findOrFail($id)->update(['toyyibpay_bill_code' => 'CARTBILL2']);
        }

        \Illuminate\Support\Facades\Http::fake([
            'dev.toyyibpay.com/*' => \Illuminate\Support\Facades\Http::response([
                ['billpaymentStatus' => '1', 'billpaymentInvoiceNo' => 'REF-CART'],
            ], 200),
        ]);

        $this->actingAs($guest)
            ->post('/bookings/'.$ids[0].'/check-status')
            ->assertRedirect();

        foreach ($ids as $id) {
            $booking = Booking::findOrFail($id)->fresh();
            $this->assertSame('paid', $booking->payment_status);
            $this->assertSame('confirmed', $booking->status);
        }

        $payment = \App\Models\Payment::where('bill_code', 'CARTBILL2')->firstOrFail();
        $this->assertSame('paid', $payment->status);
    }

    public function test_owner_bookings_filters_by_month_and_year(): void
    {
        $owner = User::where('email', 'owner@lamancamp.test')->firstOrFail();

        $this->actingAs($owner)
            ->get('/owner/bookings?campsite=bukit-cempaka&month='.now()->month.'&year='.now()->year)
            ->assertOk()
            ->assertSee('LC-DEMO001');

        $other = now()->addMonth();
        $this->actingAs($owner)
            ->get('/owner/bookings?campsite=bukit-cempaka&month='.$other->month.'&year='.$other->year)
            ->assertOk()
            ->assertSee($other->format('F Y'));
    }

    public function test_owner_bookings_search_filters_results(): void
    {
        $owner = User::where('email', 'owner@lamancamp.test')->firstOrFail();

        $this->actingAs($owner)
            ->get('/owner/bookings?campsite=bukit-cempaka&search=LC-DEMO001')
            ->assertOk()
            ->assertSee('LC-DEMO001');

        $this->actingAs($owner)
            ->get('/owner/bookings?campsite=bukit-cempaka&search=zzzz-not-found')
            ->assertOk()
            ->assertDontSee('LC-DEMO001');
    }

    public function test_owner_can_open_booking_details_from_reference(): void
    {
        $owner = User::where('email', 'owner@lamancamp.test')->firstOrFail();
        $booking = Booking::where('reference', 'LC-DEMO001')->firstOrFail();

        $this->actingAs($owner)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee($booking->reference);
    }

    public function test_owner_bookings_sort_options_are_accepted(): void
    {
        $owner = User::where('email', 'owner@lamancamp.test')->firstOrFail();

        foreach (['date_desc', 'date_asc', 'status', 'name', 'reference', 'email'] as $sort) {
            $this->actingAs($owner)
                ->get('/owner/bookings?campsite=bukit-cempaka&sort='.$sort)
                ->assertOk()
                ->assertSee('LC-DEMO001');
        }
    }

    public function test_only_super_admin_can_change_campsite_slug(): void
    {
        $owner = User::where('email', 'owner@lamancamp.test')->firstOrFail();
        $admin = User::where('email', 'admin@lamancamp.test')->firstOrFail();
        $campsite = Campsite::where('slug', 'bukit-cempaka')->firstOrFail();

        $this->actingAs($owner)
            ->get('/owner/campsite?campsite=bukit-cempaka')
            ->assertOk()
            ->assertDontSee('name="slug"', false)
            ->assertSee(__('owner.slug_admin_only'));

        $this->actingAs($owner)
            ->post('/owner/campsite?campsite=bukit-cempaka', [
                'slug' => 'hijacked-slug',
                'name_en' => 'Bukit Cempaka Updated',
                'status' => $campsite->status,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', __('common.saved'));

        $campsite->refresh();
        $this->assertSame('bukit-cempaka', $campsite->slug);
        $this->assertSame('Bukit Cempaka Updated', $campsite->name_en);

        $this->actingAs($owner)
            ->post(route('admin.campsites.slug', $campsite), ['slug' => 'owner-blocked'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.campsites.slug', $campsite), ['slug' => 'bukit-cempaka-new'])
            ->assertRedirect()
            ->assertSessionHas('success', __('common.saved'));

        $this->assertSame('bukit-cempaka-new', $campsite->fresh()->slug);

        $this->actingAs($admin)
            ->post(route('admin.impersonate', $campsite->fresh()))
            ->assertRedirect();

        $this->actingAs($admin)
            ->post('/owner/campsite?campsite=bukit-cempaka-new', [
                'slug' => 'bukit-cempaka-admin',
                'name_en' => 'Bukit Cempaka Retreat',
                'status' => $campsite->status,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', __('common.saved'));

        $this->assertSame('bukit-cempaka-admin', $campsite->fresh()->slug);
    }

    public function test_owner_can_set_main_gallery_photo_for_frontend_card(): void
    {
        $owner = User::where('email', 'owner@lamancamp.test')->firstOrFail();
        $campsite = Campsite::where('slug', 'bukit-cempaka')->firstOrFail();
        $second = $campsite->images()->orderBy('sort_order')->skip(1)->firstOrFail();
        $otherSiteImage = Campsite::where('slug', 'tasik-embun')->firstOrFail()->images()->firstOrFail();

        $this->actingAs($owner)
            ->post('/owner/campsite/images/'.$otherSiteImage->id.'/main?campsite='.$campsite->slug)
            ->assertNotFound();

        $this->actingAs($owner)
            ->post('/owner/campsite/images/'.$second->id.'/main?campsite='.$campsite->slug)
            ->assertRedirect()
            ->assertSessionHas('success', __('owner.gallery_main_updated'));

        $this->assertTrue($second->fresh()->is_main);
        $this->assertSame(1, $campsite->images()->where('is_main', true)->count());

        $this->get('/')
            ->assertOk()
            ->assertSee('campsites/'.$campsite->id.'/gallery/gallery-riverside.svg');
    }

    public function test_owner_can_create_manual_booking_and_prevent_double_booking(): void
    {
        $owner = User::where('email', 'owner@lamancamp.test')->firstOrFail();
        $campsite = Campsite::where('slug', 'bukit-cempaka')->firstOrFail();
        $lot = CampLot::where('campsite_id', $campsite->id)->where('status', 'active')->firstOrFail();
        $otherLot = CampLot::where('campsite_id', '!=', $campsite->id)->firstOrFail();

        $this->actingAs($owner)
            ->get('/owner/bookings?campsite='.$campsite->slug)
            ->assertOk()
            ->assertSee('id="manual-booking-form"', false);

        $checkIn = '2027-06-10';
        $checkOut = '2027-06-13';
        $expectedSubtotal = 3 * (float) $lot->price_per_night;
        $expectedDeposit = (float) $lot->deposit_amount;

        $this->actingAs($owner)
            ->post('/owner/bookings?campsite='.$campsite->slug, [
                'lot_id' => $lot->id,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'guests' => 1,
                'guest_name' => 'Walk-in Camper',
                'guest_email' => 'walkin@example.com',
                'guest_phone' => '012-9998888',
                'status' => 'confirmed',
                'payment_status' => 'paid',
                'notes' => 'Walk-in cash payment',
            ])
            ->assertRedirect(route('owner.bookings.index', ['month' => 6, 'year' => 2027]));

        $booking = Booking::where('guest_email', 'walkin@example.com')->firstOrFail();
        $this->assertSame($campsite->id, $booking->campsite_id);
        $this->assertSame($lot->id, $booking->camp_lot_id);
        $this->assertSame(3, $booking->nights);
        $this->assertEquals($expectedSubtotal, (float) $booking->subtotal);
        $this->assertEquals($expectedDeposit, (float) $booking->deposit);
        $this->assertEquals(0.0, (float) $booking->fees);
        $this->assertEquals($expectedSubtotal + $expectedDeposit, (float) $booking->total);
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame('paid', $booking->payment_status);

        $this->actingAs($owner)
            ->get('/owner/bookings?campsite='.$campsite->slug.'&month=6&year=2027')
            ->assertOk()
            ->assertSee($booking->reference)
            ->assertSee('Walk-in Camper');

        $this->actingAs($owner)
            ->post('/owner/bookings?campsite='.$campsite->slug, [
                'lot_id' => $lot->id,
                'check_in' => '2027-06-11',
                'check_out' => '2027-06-12',
                'guests' => 1,
                'guest_name' => 'Overlap Camper',
                'guest_email' => 'overlap@example.com',
                'status' => 'confirmed',
                'payment_status' => 'paid',
            ])
            ->assertRedirect()
            ->assertSessionHas('error', __('booking.unavailable'));

        $this->actingAs($owner)
            ->post('/owner/bookings?campsite='.$campsite->slug, [
                'lot_id' => $otherLot->id,
                'check_in' => '2027-07-01',
                'check_out' => '2027-07-02',
                'guests' => 1,
                'guest_name' => 'Wrong Site',
                'guest_email' => 'wrong@example.com',
                'status' => 'confirmed',
                'payment_status' => 'paid',
            ])
            ->assertRedirect()
            ->assertSessionHas('error', __('booking.unavailable'));
    }

    public function test_paid_booking_generates_downloadable_pdf_receipt(): void
    {
        $guest = User::where('email', 'guest@lamancamp.test')->firstOrFail();
        $owner = User::where('email', 'owner@lamancamp.test')->firstOrFail();
        $otherOwner = User::where('email', 'owner2@lamancamp.test')->firstOrFail();
        $admin = User::where('email', 'admin@lamancamp.test')->firstOrFail();

        $paidBooking = Booking::where('payment_status', 'paid')->firstOrFail();
        $unpaidBooking = Booking::where('payment_status', 'unpaid')->firstOrFail();

        $this->actingAs($guest)
            ->get(route('bookings.show', $unpaidBooking))
            ->assertOk()
            ->assertDontSee(route('bookings.receipt', $unpaidBooking), false);

        $this->actingAs($guest)
            ->get(route('bookings.receipt', $unpaidBooking))
            ->assertNotFound();

        $this->actingAs($otherOwner)
            ->get(route('bookings.receipt', $paidBooking))
            ->assertForbidden();

        $this->actingAs($guest)
            ->get(route('bookings.show', $paidBooking))
            ->assertOk()
            ->assertSee(route('bookings.receipt', $paidBooking), false);

        $this->actingAs($owner)
            ->get('/owner/bookings?campsite='.$paidBooking->campsite->slug)
            ->assertOk()
            ->assertSee(route('bookings.receipt', $paidBooking), false);

        $this->actingAs($admin)
            ->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertSee(route('bookings.receipt', $paidBooking), false);

        foreach ([$paidBooking->user, $owner, $admin] as $authorizedUser) {
            $response = $this->actingAs($authorizedUser)
                ->get(route('bookings.receipt', $paidBooking))
                ->assertOk()
                ->assertHeader('Content-Type', 'application/pdf');

            $disposition = $response->headers->get('Content-Disposition');
            $this->assertStringContainsString('receipt-'.$paidBooking->reference.'.pdf', (string) $disposition);
            $this->assertStringStartsWith('%PDF-', $response->getContent());
        }
    }

    public function test_owner_deposit_settings_and_frontend_deposit_or_full_payment_options(): void
    {
        $owner = User::where('email', 'owner@lamancamp.test')->firstOrFail();
        $guest = User::where('email', 'guest@lamancamp.test')->firstOrFail();
        $campsite = Campsite::where('slug', 'bukit-cempaka')->firstOrFail();
        $lot = CampLot::where('campsite_id', $campsite->id)->where('status', 'active')->firstOrFail();

        $this->actingAs($guest)
            ->get('/campsites/'.$campsite->slug)
            ->assertOk()
            ->assertSee('Deposit: RM'.number_format((float) $lot->deposit_amount, 2));

        $this->actingAs($owner)
            ->post('/owner/campsite?campsite='.$campsite->slug, [
                'name_en' => $campsite->name_en,
                'status' => $campsite->status,
                'deposit_mode' => 'half',
                'allow_deposit_payment' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', __('common.saved'));

        $campsite->refresh();
        $this->assertSame('half', $campsite->deposit_mode);
        $this->assertTrue($campsite->allow_deposit_payment);

        $this->actingAs($guest)
            ->get('/campsites/'.$campsite->slug)
            ->assertOk()
            ->assertSee(__('booking.deposit_half_badge'));

        $this->actingAs($guest)
            ->get(route('bookings.create', [$campsite, $lot]))
            ->assertOk()
            ->assertSee('name="payment_option"', false)
            ->assertSee(__('booking.pay_deposit_only'));

        $this->actingAs($guest)
            ->post('/bookings', [
                'campsite_id' => $campsite->id,
                'lot_id' => $lot->id,
                'check_in' => '2027-08-10',
                'check_out' => '2027-08-12',
                'guests' => 2,
                'guest_name' => $guest->name,
                'guest_email' => $guest->email,
                'payment_option' => 'deposit',
            ])
            ->assertRedirect();

        $booking = Booking::where('check_in', '2027-08-10 00:00:00')->firstOrFail();
        $expectedSubtotal = 2 * (float) $lot->price_per_night;
        $expectedDeposit = round($expectedSubtotal * 0.5, 2);

        $this->assertEquals($expectedSubtotal, (float) $booking->subtotal);
        $this->assertEquals($expectedDeposit, (float) $booking->deposit);
        $this->assertEquals($expectedSubtotal, (float) $booking->total);
        $this->assertSame('deposit', $booking->payment_option);
        $this->assertEquals($expectedDeposit, $booking->payableAmount());

        \App\Models\AppSetting::set('toyyibpay_mode', 'sandbox');
        \App\Models\AppSetting::set('toyyibpay_sandbox_secret', 'secret123', true);
        \App\Models\AppSetting::set('toyyibpay_sandbox_category', 'cat123', true);

        \Illuminate\Support\Facades\Http::fake([
            'dev.toyyibpay.com/*createBill*' => \Illuminate\Support\Facades\Http::response([['BillCode' => 'DEPBILL1']], 200),
            'dev.toyyibpay.com/*getBillTransactions*' => \Illuminate\Support\Facades\Http::response([
                ['billpaymentStatus' => '1', 'billpaymentInvoiceNo' => 'REF-DEP-1'],
            ], 200),
        ]);

        $this->actingAs($guest)
            ->post(route('bookings.pay', $booking))
            ->assertRedirect('https://dev.toyyibpay.com/DEPBILL1');

        \Illuminate\Support\Facades\Http::assertSent(function ($request) use ($expectedDeposit) {
            return str_contains($request->url(), 'createBill')
                && (int) $request['billAmount'] === (int) round($expectedDeposit * 100);
        });

        $this->actingAs($guest)
            ->post(route('payments.check-status', $booking))
            ->assertRedirect();

        $booking->refresh();
        $this->assertSame('deposit_paid', $booking->payment_status);
        $this->assertSame('confirmed', $booking->status);
        $this->assertEquals($expectedDeposit, $booking->paidAmount());
        $this->assertEquals($expectedSubtotal - $expectedDeposit, $booking->balanceDue());

        $this->actingAs($guest)
            ->get(route('bookings.receipt', $booking))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($owner)
            ->post('/owner/bookings/'.$booking->id.'/mark-paid?campsite='.$campsite->slug)
            ->assertRedirect()
            ->assertSessionHas('success', __('common.saved'));

        $booking->refresh();
        $this->assertSame('paid', $booking->payment_status);
        $this->assertEquals(0.0, $booking->balanceDue());
    }

    public function test_cart_shows_deposit_info_and_supports_deposit_only_checkout_and_manual_deposit_override(): void
    {
        $owner = User::where('email', 'owner@lamancamp.test')->firstOrFail();
        $guest = User::where('email', 'guest@lamancamp.test')->firstOrFail();
        $campsite = Campsite::where('slug', 'bukit-cempaka')->firstOrFail();
        $lot = CampLot::where('campsite_id', $campsite->id)->where('status', 'active')->firstOrFail();

        $this->actingAs($guest)->post('/cart/add', [
            'campsite_id' => $campsite->id,
            'lot_id' => $lot->id,
            'check_in' => '2027-09-10',
            'check_out' => '2027-09-12',
            'guests' => 1,
        ])->assertRedirect(route('cart.index'));

        $this->actingAs($guest)
            ->get('/cart')
            ->assertOk()
            ->assertSee('Deposit: RM'.number_format((float) $lot->deposit_amount, 2))
            ->assertSee(__('booking.pay_deposit_only'));

        $this->actingAs($guest)
            ->post('/cart/checkout', ['payment_option' => 'deposit'])
            ->assertRedirect(route('cart.success'));

        $ids = session('last_checkout_bookings');
        $cartBooking = Booking::findOrFail($ids[0]);
        $this->assertSame('deposit', $cartBooking->payment_option);
        $this->assertEquals((float) $lot->deposit_amount, $cartBooking->payableAmount());

        $this->actingAs($owner)
            ->post('/owner/bookings?campsite='.$campsite->slug, [
                'lot_id' => $lot->id,
                'check_in' => '2027-10-01',
                'check_out' => '2027-10-03',
                'guests' => 2,
                'guest_name' => 'Deposit Manual Guest',
                'guest_email' => 'depmanual@example.com',
                'status' => 'confirmed',
                'payment_status' => 'deposit_paid',
                'deposit' => 30,
            ])
            ->assertRedirect();

        $manualBooking = Booking::where('guest_email', 'depmanual@example.com')->firstOrFail();
        $this->assertSame('deposit_paid', $manualBooking->payment_status);
        $this->assertEquals(30.0, (float) $manualBooking->deposit);
        $this->assertEquals(30.0, $manualBooking->paidAmount());
        $this->assertEquals((2 * (float) $lot->price_per_night) + 30.0, (float) $manualBooking->total);
        $this->assertEquals(2 * (float) $lot->price_per_night, $manualBooking->balanceDue());
    }
}
