<?php

use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

function siteSettingsUser(string $email): User
{
    test()->seed(RoleAndPermissionSeeder::class);

    return User::query()->where('email', $email)->firstOrFail();
}

test('guests are redirected from site settings', function () {
    $this->get(route('admin.site-settings.edit'))
        ->assertRedirect(route('login'));
});

test('staff cannot manage site settings', function () {
    $staff = siteSettingsUser('staff@travel.com');

    $this->actingAs($staff)
        ->get(route('admin.site-settings.edit'))
        ->assertForbidden();
});

test('admin can view stored site settings and defaults', function () {
    $this->withoutVite();
    $admin = siteSettingsUser('admin@travel.com');
    SiteSetting::factory()->create([
        'key' => 'company_name',
        'value' => 'ForTrip Indonesia',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.site-settings.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/site-settings')
            ->where('settings.company_name', 'ForTrip Indonesia')
            ->where('settings.company_tagline', 'Hành trình đẳng cấp')
            ->where('settings.about_title', 'Những hành trình được thiết kế bằng cả trái tim')
            ->where('settings.tiktok_url', null)
            ->where('settings.google_maps_url', null)
            ->has('settings', 24));
});

test('admin can update site settings', function () {
    $admin = siteSettingsUser('admin@travel.com');
    SiteSetting::factory()->create([
        'key' => 'company_name',
        'value' => 'Old Travel',
    ]);

    $response = $this->actingAs($admin)
        ->put(route('admin.site-settings.update'), validSiteSettings([
            'company_name' => 'ForTrip Indonesia',
            'unexpected_key' => 'must not be stored',
        ]));

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.site-settings.edit'));

    $this->assertDatabaseHas('site_settings', [
        'key' => 'company_name',
        'value' => 'ForTrip Indonesia',
    ]);
    $this->assertDatabaseHas('site_settings', [
        'key' => 'hero_title',
        'value' => 'Jelajahi Indonesia',
    ]);
    $this->assertDatabaseHas('site_settings', [
        'key' => 'seo_default_title',
        'value' => 'ForTrip — Liburan Lebih Mudah',
    ]);
    $this->assertDatabaseHas('site_settings', [
        'key' => 'tiktok_url',
        'value' => 'https://www.tiktok.com/@fortrip',
    ]);
    $this->assertDatabaseHas('site_settings', [
        'key' => 'google_maps_url',
        'value' => 'https://maps.app.goo.gl/ForTripLocation',
    ]);
    $this->assertDatabaseMissing('site_settings', [
        'key' => 'unexpected_key',
    ]);
});

test('admin can save a Vietnamese Google Maps link', function (string $googleMapsUrl) {
    $admin = siteSettingsUser('admin@travel.com');

    $this->actingAs($admin)
        ->put(route('admin.site-settings.update'), validSiteSettings([
            'google_maps_url' => $googleMapsUrl,
        ]))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('site_settings', [
        'key' => 'google_maps_url',
        'value' => $googleMapsUrl,
    ]);
})->with([
    'www.google.com.vn' => 'https://www.google.com.vn/maps/place/Nguyen+Hue',
    'maps.google.com.vn' => 'https://maps.google.com.vn/?q=Nguyen+Hue',
]);

test('zalo number is normalized and must be a Vietnamese phone number', function () {
    $admin = siteSettingsUser('admin@travel.com');

    $this->actingAs($admin)
        ->put(route('admin.site-settings.update'), validSiteSettings(['zalo_number' => '+84 909 123 456']))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('site_settings', ['key' => 'zalo_number', 'value' => '0909123456']);

    $this->actingAs($admin)
        ->put(route('admin.site-settings.update'), validSiteSettings(['zalo_number' => '12345']))
        ->assertSessionHasErrors(['zalo_number' => 'Số Zalo không hợp lệ, ví dụ: 0909123456.']);
});

test('admin receives validation errors for invalid site settings', function () {
    $admin = siteSettingsUser('admin@travel.com');

    $response = $this->actingAs($admin)
        ->from(route('admin.site-settings.edit'))
        ->put(route('admin.site-settings.update'), validSiteSettings([
            'company_name' => '',
            'company_email' => 'not-an-email',
            'google_maps_url' => 'https://example.com/location',
            'facebook_url' => 'javascript:alert(1)',
            'tiktok_url' => 'javascript:alert(1)',
            'hero_title' => '',
            'about_title' => '',
            'seo_default_description' => '',
        ]));

    $response
        ->assertSessionHasErrors([
            'company_name',
            'company_email',
            'google_maps_url',
            'facebook_url',
            'tiktok_url',
            'hero_title',
            'about_title',
            'seo_default_description',
        ])
        ->assertRedirect(route('admin.site-settings.edit'));

    $this->assertDatabaseCount('site_settings', 0);
});

/**
 * @param  array<string, string|null>  $overrides
 * @return array<string, string|null>
 */
function validSiteSettings(array $overrides = []): array
{
    return array_replace([
        'company_name' => 'ForTrip',
        'company_tagline' => 'Teman perjalanan Anda',
        'company_address' => 'Jakarta, Indonesia',
        'google_maps_url' => 'https://maps.app.goo.gl/ForTripLocation',
        'company_phone' => '0211234567',
        'company_email' => 'hello@fortrip.test',
        'zalo_number' => '0909123456',
        'facebook_url' => 'https://facebook.com/fortrip',
        'instagram_url' => 'https://instagram.com/fortrip',
        'tiktok_url' => 'https://www.tiktok.com/@fortrip',
        'youtube_url' => 'https://youtube.com/@fortrip',
        'hero_title' => 'Jelajahi Indonesia',
        'hero_subtitle' => 'Paket wisata pilihan untuk pengalaman terbaik.',
        'about_title' => 'Tentang ForTrip',
        'about_description' => 'Kami menyiapkan perjalanan yang nyaman dan berkesan.',
        'home_packages_title' => 'Paket Pilihan',
        'home_packages_subtitle' => 'Temukan destinasi terbaik untuk liburan berikutnya.',
        'home_testimonials_title' => 'Cerita Pelanggan',
        'home_testimonials_subtitle' => 'Pengalaman pelanggan bersama ForTrip.',
        'home_cta_title' => 'Mari Mulai Perjalanan',
        'home_cta_description' => 'Konsultasikan rencana perjalanan Anda bersama kami.',
        'home_cta_button_text' => 'Hubungi via Zalo',
        'seo_default_title' => 'ForTrip — Liburan Lebih Mudah',
        'seo_default_description' => 'Paket wisata pilihan untuk perjalanan berkesan bersama ForTrip.',
    ], $overrides);
}
