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
            ->post('/owner/campsite/images?campsite='.$campsite->slug, [
                'caption' => 'A test photo',
                'images' => [UploadedFile::fake()->image('gallery-test.jpg', 1200, 800)],
            ])
            ->assertRedirect()
            ->assertSessionHas('success', __('owner.gallery_uploaded'));

        $image = $campsite->images()->where('caption', 'A test photo')->firstOrFail();
        Storage::disk('public')->assertExists($image->path);
        $this->assertSame(3, $campsite->images()->count());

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
                    'coordinates' => $coordinates,
                ]]),
            ])
            ->assertRedirect()
            ->assertSessionHas('success', __('map.saved'));

        $lot->refresh();
        $this->assertSame('polygon', $lot->shape);
        $this->assertSame($coordinates, $lot->coordinates);
    }
}
