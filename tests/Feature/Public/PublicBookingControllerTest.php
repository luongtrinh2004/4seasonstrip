<?php

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Package;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

/** @return array<string, mixed> */
function publicBookingPayload(array $overrides = []): array
{
    return array_replace([
        'name' => 'Siti Rahma',
        'phone' => '0912-345-678',
        'email' => 'siti@example.com',
        'address' => 'Jl. Merdeka 10',
        'departure_date' => today()->toDateString(),
        'participant_count' => 3,
        'submission_token' => (string) Str::uuid(),
    ], $overrides);
}

test('guests can book today with authoritative price status and package', function () {
    $this->freezeTime();
    $package = Package::factory()->create(['price' => '1250000.15']);
    $otherPackage = Package::factory()->create();
    $otherCustomer = Customer::factory()->create();

    $this->post(route('packages.bookings.store', $package->slug), publicBookingPayload([
        'price' => 1, 'total_price' => 1, 'status' => 'completed',
        'package_id' => $otherPackage->id, 'customer_id' => $otherCustomer->id,
        'public_submission_key' => 'attacker-controlled',
    ]))->assertSessionHasNoErrors()->assertRedirect(route('packages.show', $package->slug));

    $booking = Booking::query()->sole();
    expect($booking->total_price)->toBe('3750000.45')
        ->and($booking->status)->toBe('pending')
        ->and($booking->package_id)->toBe($package->id)
        ->and($booking->customer_id)->not->toBe($otherCustomer->id)
        ->and($booking->departure_date->toDateString())->toBe(today()->toDateString())
        ->and($booking->toArray())->not->toHaveKey('public_submission_key');
    $this->assertDatabaseHas('customers', ['id' => $booking->customer_id, 'phone' => '0912345678', 'name' => 'Siti Rahma']);
    $this->assertDatabaseCount('invoices', 0);
});

test('public detail provides date limits and a submission token without customer data', function () {
    $this->withoutVite();
    config(['app.timezone' => 'Asia/Jakarta']);
    $this->travelTo(new DateTimeImmutable('2026-09-09 00:30:00', new DateTimeZone('Asia/Jakarta')));
    $package = Package::factory()->create();
    Customer::factory()->create(['name' => 'Private Customer']);

    $this->get(route('packages.show', $package->slug))->assertInertia(fn (Assert $page) => $page
        ->where('booking.min_departure_date', '2026-09-09')
        ->where('booking.max_participants', 50)
        ->where('booking.submission_token', fn ($token) => Str::isUuid($token))
        ->missing('customers')
        ->missing('package.public_submission_key'));
});

test('participant boundaries and an optional address are accepted', function (int $participants) {
    $this->freezeTime();
    $package = Package::factory()->create(['price' => '100.00']);
    $payload = publicBookingPayload(['participant_count' => $participants, 'departure_date' => today()->addDay()->toDateString()]);
    unset($payload['address']);

    $this->post(route('packages.bookings.store', $package->slug), $payload)->assertSessionHasNoErrors()->assertRedirect();

    $this->assertDatabaseHas('bookings', ['participant_count' => $participants, 'status' => 'pending']);
    $this->assertDatabaseHas('customers', ['email' => 'siti@example.com', 'address' => null]);
})->with([1, 50]);

test('invalid booking input saves neither customer nor booking', function (string $field, mixed $value, string $message) {
    $this->freezeTime();
    $package = Package::factory()->create();

    $this->from(route('packages.show', $package->slug))
        ->post(route('packages.bookings.store', $package->slug), publicBookingPayload([$field => $value]))
        ->assertRedirect(route('packages.show', $package->slug))
        ->assertSessionHasErrors([$field => $message]);

    $this->assertDatabaseCount('customers', 0);
    $this->assertDatabaseCount('bookings', 0);
})->with([
    'name required' => ['name', '', 'Vui lòng nhập họ và tên.'],
    'name array' => ['name', ['bad'], 'Họ và tên phải là chuỗi ký tự.'],
    'name length' => ['name', str_repeat('a', 256), 'Họ và tên tối đa 255 ký tự.'],
    'phone required' => ['phone', '', 'Vui lòng nhập số điện thoại.'],
    'phone array' => ['phone', ['0912345678'], 'Số điện thoại phải là chuỗi ký tự.'],
    'phone letters' => ['phone', '0912abc345678', 'Số điện thoại không hợp lệ, ví dụ: 0912345678 hoặc +84912345678.'],
    'phone too short' => ['phone', '123', 'Số điện thoại không hợp lệ, ví dụ: 0912345678 hoặc +84912345678.'],
    'phone too long' => ['phone', str_repeat('6', 16), 'Số điện thoại không hợp lệ, ví dụ: 0912345678 hoặc +84912345678.'],
    'email required' => ['email', '', 'Vui lòng nhập email.'],
    'email null' => ['email', null, 'Vui lòng nhập email.'],
    'email format' => ['email', 'invalid', 'Địa chỉ email không hợp lệ.'],
    'email length' => ['email', str_repeat('a', 245).'@example.com', 'Email tối đa 255 ký tự.'],
    'address array' => ['address', ['bad'], 'Địa chỉ phải là chuỗi ký tự.'],
    'address length' => ['address', str_repeat('a', 1001), 'Địa chỉ tối đa 1000 ký tự.'],
    'date required' => ['departure_date', '', 'Vui lòng nhập ngày khởi hành.'],
    'date format' => ['departure_date', 'next Monday', 'Ngày khởi hành không hợp lệ.'],
    'date impossible' => ['departure_date', '2027-02-30', 'Ngày khởi hành không hợp lệ.'],
    'past date' => ['departure_date', '2000-01-01', 'Ngày khởi hành không được trước ngày hôm nay.'],
    'count required' => ['participant_count', '', 'Vui lòng nhập số khách.'],
    'count zero' => ['participant_count', 0, 'Số khách tối thiểu là 1 khách.'],
    'count negative' => ['participant_count', -1, 'Số khách tối thiểu là 1 khách.'],
    'count too high' => ['participant_count', 51, 'Số khách tối đa là 50 khách.'],
    'count fractional' => ['participant_count', 1.5, 'Số khách phải là số nguyên.'],
    'token required' => ['submission_token', '', 'Vui lòng nhập mã biểu mẫu.'],
    'token invalid' => ['submission_token', 'invalid', 'Biểu mẫu đặt tour không hợp lệ. Vui lòng tải lại trang và thử lại.'],
]);

test('inactive packages cannot receive bookings even after their page was opened', function () {
    $this->withoutVite();
    $this->freezeTime();
    $package = Package::factory()->create();
    $this->get(route('packages.show', $package->slug))->assertOk();
    $package->update(['is_active' => false]);

    $this->post(route('packages.bookings.store', $package->slug), publicBookingPayload())->assertNotFound();

    $this->assertDatabaseCount('customers', 0);
    $this->assertDatabaseCount('bookings', 0);
});

test('missing package slugs cannot receive bookings', function () {
    $this->freezeTime();
    $this->post(route('packages.bookings.store', 'missing-package'), publicBookingPayload())->assertNotFound();
    $this->assertDatabaseCount('bookings', 0);
    $this->assertDatabaseCount('customers', 0);
});

test('matching normalized contacts reuse a customer without modifying it', function (string $phone) {
    $this->freezeTime();
    $package = Package::factory()->create();
    $customer = Customer::factory()->create([
        'name' => 'Siti Rahma', 'phone' => '0912345678',
        'email' => 'siti@example.com', 'address' => 'Jl. Merdeka 10',
    ]);
    $original = $customer->getAttributes();

    $this->post(route('packages.bookings.store', $package->slug), publicBookingPayload(['phone' => $phone]))->assertSessionHasNoErrors();

    $this->assertDatabaseCount('customers', 1);
    $this->assertDatabaseHas('bookings', ['customer_id' => $customer->id]);
    expect($customer->fresh()->getAttributes())->toEqual($original);
})->with(['0912-345-678', '+84912345678', '+84 (912) 345-678', '84912345678']);

test('the same phone with different contact details cannot overwrite an existing customer', function () {
    $this->freezeTime();
    $package = Package::factory()->create();
    $customer = Customer::factory()->create(['phone' => '0912345678']);
    $original = $customer->getAttributes();

    $this->post(route('packages.bookings.store', $package->slug), publicBookingPayload())->assertSessionHasNoErrors();

    expect($customer->fresh()->getAttributes())->toEqual($original)
        ->and(Booking::query()->sole()->customer_id)->not->toBe($customer->id);
    $this->assertDatabaseCount('customers', 2);
    $this->assertDatabaseHas('customers', ['phone' => '0912345678', 'name' => 'Siti Rahma']);
});

test('replaying a submission creates only one booking and returns a private success message', function () {
    $this->freezeTime();
    $this->withoutVite();
    $package = Package::factory()->create();
    $payload = publicBookingPayload();
    $this->post(route('packages.bookings.store', $package->slug), $payload)->assertSessionHasNoErrors();

    $this->post(route('packages.bookings.store', $package->slug), $payload)->assertSessionHasNoErrors()->assertRedirect();

    $this->assertDatabaseCount('bookings', 1);
    $this->assertDatabaseCount('customers', 1);
    $this->get(route('packages.show', $package->slug))->assertInertia(fn (Assert $page) => $page
        ->hasFlash('toast.type', 'success')
        ->hasFlash('toast.message', 'Đã nhận yêu cầu đặt tour. Chúng tôi sẽ liên hệ với bạn để xác nhận chỗ và lịch khởi hành.')
        ->missing('customer')->missing('invoice')->missing('booking.id'));
});

test('new submission tokens allow a separate intentional booking', function () {
    $this->freezeTime();
    $package = Package::factory()->create();
    $this->post(route('packages.bookings.store', $package->slug), publicBookingPayload())->assertSessionHasNoErrors();

    $this->post(route('packages.bookings.store', $package->slug), publicBookingPayload())->assertSessionHasNoErrors();

    $this->assertDatabaseCount('bookings', 2);
    $this->assertDatabaseCount('customers', 1);
});

test('excessive requests are rate limited before writing data', function () {
    $this->freezeTime();
    $package = Package::factory()->create();
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('packages.bookings.store', $package->slug), [])->assertSessionHasErrors();
    }

    $this->post(route('packages.bookings.store', $package->slug), publicBookingPayload())->assertTooManyRequests()->assertHeader('Retry-After');

    $this->assertDatabaseCount('bookings', 0);
    $this->assertDatabaseCount('customers', 0);
});

test('totals exceeding database precision are rejected without partial writes', function () {
    $this->freezeTime();
    $package = Package::factory()->create(['price' => '9999999999.99']);

    $this->post(route('packages.bookings.store', $package->slug), publicBookingPayload())
        ->assertSessionHasErrors(['participant_count' => 'Tổng tiền vượt quá giới hạn cho phép của một booking. Vui lòng giảm số khách hoặc liên hệ với chúng tôi.']);

    $this->assertDatabaseCount('bookings', 0);
    $this->assertDatabaseCount('customers', 0);
});

test('a booking persistence failure rolls back the newly created customer', function () {
    $this->freezeTime();
    $package = Package::factory()->create();
    Exceptions::fake();
    DB::statement("CREATE TRIGGER reject_test_booking BEFORE INSERT ON bookings BEGIN SELECT RAISE(ABORT, 'Booking persistence failure'); END");

    $this->post(route('packages.bookings.store', $package->slug), publicBookingPayload())->assertInternalServerError();

    $this->assertDatabaseCount('bookings', 0);
    $this->assertDatabaseCount('customers', 0);
    Exceptions::assertReported(QueryException::class);
});

test('local today is accepted after midnight in the application timezone', function () {
    config(['app.timezone' => 'Asia/Jakarta']);
    $this->travelTo(new DateTimeImmutable('2026-09-09 00:30:00', new DateTimeZone('Asia/Jakarta')));
    $package = Package::factory()->create();

    $this->post(route('packages.bookings.store', $package->slug), publicBookingPayload(['departure_date' => '2026-09-09']))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('bookings', ['departure_date' => '2026-09-09 00:00:00']);
});

test('UTC today is rejected when it is already yesterday in the application timezone', function () {
    config(['app.timezone' => 'Asia/Jakarta']);
    $this->travelTo(new DateTimeImmutable('2026-09-09 00:30:00', new DateTimeZone('Asia/Jakarta')));
    $package = Package::factory()->create();

    $this->post(route('packages.bookings.store', $package->slug), publicBookingPayload(['departure_date' => '2026-09-08']))
        ->assertSessionHasErrors(['departure_date' => 'Ngày khởi hành không được trước ngày hôm nay.']);

    $this->assertDatabaseCount('bookings', 0);
    $this->assertDatabaseCount('customers', 0);
});
test('hourly rate limiting prevents sustained submissions across minute windows', function () {
    $this->freezeTime();
    $package = Package::factory()->create();
    for ($window = 0; $window < 4; $window++) {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('packages.bookings.store', $package->slug), [])->assertSessionHasErrors();
        }
        $this->travel(61)->seconds();
    }

    $this->post(route('packages.bookings.store', $package->slug), publicBookingPayload())->assertTooManyRequests();

    $this->assertDatabaseCount('bookings', 0);
    $this->assertDatabaseCount('customers', 0);
});

test('submission token casing cannot bypass duplicate protection', function () {
    $this->freezeTime();
    $package = Package::factory()->create();
    $payload = publicBookingPayload();
    $this->post(route('packages.bookings.store', $package->slug), $payload)->assertSessionHasNoErrors();

    $this->post(route('packages.bookings.store', $package->slug), array_replace($payload, ['submission_token' => strtoupper($payload['submission_token'])]))->assertSessionHasNoErrors();

    $this->assertDatabaseCount('bookings', 1);
    $this->assertDatabaseCount('customers', 1);
});

test('booking submissions without csrf protection are rejected outside the test bypass', function () {
    $this->freezeTime();
    $package = Package::factory()->create();
    $this->app['env'] = 'local';

    $this->post(route('packages.bookings.store', $package->slug), publicBookingPayload())->assertStatus(419);

    $this->assertDatabaseCount('bookings', 0);
    $this->assertDatabaseCount('customers', 0);
});

test('omitting email rejects the booking without saving customer data', function () {
    $this->freezeTime();
    $package = Package::factory()->create();
    $payload = publicBookingPayload();
    unset($payload['email']);

    $this->post(route('packages.bookings.store', $package->slug), $payload)
        ->assertSessionHasErrors(['email' => 'Vui lòng nhập email.']);

    $this->assertDatabaseCount('bookings', 0);
    $this->assertDatabaseCount('customers', 0);
});
