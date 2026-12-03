<?php

use App\Models\Category;
use App\Models\Order;
use App\Models\Parish;
use App\Models\Product;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\Services\GuestEmailOtpService;
use App\Services\OrderLinkingService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    DB::beginTransaction();
    Mail::fake();
    Cache::flush();
});

afterEach(function () {
    DB::rollBack();
});

function seedCheckoutFixtures(): array
{
    $memberRole = Role::firstOrCreate(['name' => 'member'], ['label' => 'Member']);
    $parishId = Parish::value('id');

    $seller = User::create([
        'name'      => 'Test Seller',
        'email'     => 'seller_' . uniqid() . '@example.com',
        'phone'     => '981111' . rand(1000, 9999),
        'password'  => 'secret123',
        'role_id'   => $memberRole->id,
        'parish_id' => $parishId,
    ]);

    $category = Category::create([
        'name'      => 'Test Cat ' . uniqid(),
        'slug'      => 'test-cat-' . uniqid(),
        'is_active' => true,
    ]);

    $unit = Unit::create([
        'name'          => 'Piece ' . uniqid(),
        'short_name'    => 'pc' . rand(10, 99),
        'type'          => 'count',
        'allow_decimal' => false,
    ]);

    $product = Product::create([
        'user_id'     => $seller->id,
        'category_id' => $category->id,
        'unit_id'     => $unit->id,
        'title'       => 'Test Product ' . uniqid(),
        'slug'        => 'test-prod-' . uniqid(),
        'sale_type'   => 'retail',
        'track_stock' => true,
        'status'      => 'active',
    ]);

    $variant = $product->variants()->create([
        'sku'        => 'SKU-' . uniqid(),
        'price'      => 250,
        'mrp'        => 300,
        'stock'      => 20,
        'is_default' => true,
        'is_active'  => true,
    ]);

    return compact('memberRole', 'parishId', 'seller', 'product', 'variant');
}

it('sends, validates, expires, and rate-limits guest email OTPs', function () {
    $service = app(GuestEmailOtpService::class);
    $sessionId = 'sess_' . uniqid();
    $email = 'Thomas@Example.com ';

    // 1. Send OTP
    $sendRes = $service->sendOtp($sessionId, $email);
    expect($sendRes['ok'])->toBeTrue();
    expect($sendRes['status'])->toBe(200);

    // 2. Immediate resend blocked by cooldown
    $resendRes = $service->sendOtp($sessionId, $email);
    expect($resendRes['ok'])->toBeFalse();
    expect($resendRes['status'])->toBe(429);

    // 3. Wrong OTP rejected
    $wrongRes = $service->verifyOtp($sessionId, $email, '000000');
    expect($wrongRes['ok'])->toBeFalse();
    expect($wrongRes['status'])->toBe(422);

    // 4. Expired OTP rejected
    $otpKey = "checkout_email_otp:{$sessionId}";
    $cached = Cache::get($otpKey);
    $cached['expires_at'] = now()->subMinute()->timestamp;
    Cache::put($otpKey, $cached, now()->addMinutes(5));

    $expiredRes = $service->verifyOtp($sessionId, $email, '123456');
    expect($expiredRes['ok'])->toBeFalse();
    expect($expiredRes['status'])->toBe(422);

    // 5. Fresh OTP succeeds and binds to normalized email + session
    Cache::forget("checkout_email_otp_cooldown:{$sessionId}");
    $service->sendOtp($sessionId, $email);

    // Replace hash with known OTP '654321' to verify full check
    $row = Cache::get($otpKey);
    $row['hash'] = bcrypt('654321');
    Cache::put($otpKey, $row, now()->addMinutes(5));

    $okRes = $service->verifyOtp($sessionId, $email, '654321');
    expect($okRes['ok'])->toBeTrue();
    expect($service->isEmailVerified($sessionId, 'thomas@example.com'))->toBeTrue();

    // 6. Changing email fails verification check
    expect($service->isEmailVerified($sessionId, 'other@example.com'))->toBeFalse();
});

it('blocks unverified guest checkout and saves verified guest order with NULL buyer_id', function () {
    $fx = seedCheckoutFixtures();
    $guestEmail = 'guest_buyer_' . uniqid() . '@gmail.com';
    $userCountBefore = User::count();

    $cartSession = [
        $fx['variant']->id . ':retail' => [
            'product_id' => $fx['product']->id,
            'variant_id' => $fx['variant']->id,
            'qty'        => 2,
            'mode'       => 'retail',
        ],
    ];

    // 1. Unverified guest cannot place order
    $blocked = $this->withSession(['cart' => $cartSession])->post(route('checkout.process'), [
        'checkout_type' => 'cart',
        'buyer_name'    => 'Thomas Guest',
        'buyer_phone'   => '9876543210',
        'buyer_email'   => $guestEmail,
        'street'        => '12 Church Road',
        'city'          => 'Kochi',
    ]);
    $blocked->assertSessionHas('error');
    expect(Order::where('buyer_email', $guestEmail)->exists())->toBeFalse();

    // 2. Send OTP endpoint returns 200 OK
    $sendResp = $this->withSession(['cart' => $cartSession])->postJson(route('checkout.otp.send'), [
        'email' => $guestEmail,
    ]);
    $sendResp->assertOk()->assertJson(['ok' => true]);

    // 3. Verified guest places order -> buyer_id MUST be NULL, no dummy user created
    $placed = $this->withSession([
        'cart'                    => $cartSession,
        'checkout_verified_email' => $guestEmail,
        'checkout_verified_at'    => now()->timestamp,
    ])->post(route('checkout.process'), [
        'checkout_type' => 'cart',
        'buyer_name'    => 'Thomas Guest',
        'buyer_phone'   => '9876543210',
        'buyer_email'   => strtoupper($guestEmail),
        'street'        => '12 Church Road',
        'city'          => 'Kochi',
    ]);
    $placed->assertRedirect();

    $order = Order::with('items')->where('buyer_email', $guestEmail)->first();
    expect($order)->not->toBeNull();
    expect($order->buyer_id)->toBeNull();
    expect($order->buyer_email)->toBe($guestEmail);
    expect($order->items)->toHaveCount(1);
    expect((int) $order->items->first()->qty)->toBe(2);
    expect(User::count())->toBe($userCountBefore);
    expect((int) $fx['variant']->fresh()->stock)->toBe(18);
});

it('allows logged-in customer checkout without guest OTP and stores actual buyer_id', function () {
    $fx = seedCheckoutFixtures();
    $customer = User::create([
        'name'              => 'Logged Customer',
        'email'             => 'member_' . uniqid() . '@example.com',
        'email_verified_at' => now(),
        'phone'             => '982222' . rand(1000, 9999),
        'password'          => 'secret123',
        'role_id'           => $fx['memberRole']->id,
        'parish_id'         => $fx['parishId'],
    ]);

    $cartSession = [
        $fx['variant']->id . ':retail' => [
            'product_id' => $fx['product']->id,
            'variant_id' => $fx['variant']->id,
            'qty'        => 1,
            'mode'       => 'retail',
        ],
    ];

    $viewResp = $this->actingAs($customer)->withSession(['cart' => $cartSession])->get(route('checkout.index'));
    $viewResp->assertOk();
    $viewResp->assertDontSee('id="guestOtpBackdrop"', false);

    $resp = $this->actingAs($customer)->withSession(['cart' => $cartSession])->post(route('checkout.process'), [
        'checkout_type' => 'cart',
        'buyer_name'    => $customer->name,
        'buyer_phone'   => $customer->phone,
        'buyer_email'   => $customer->email,
        'street'        => '45 Market St',
        'city'          => 'Thrissur',
    ]);
    $resp->assertRedirect();

    $order = Order::where('buyer_id', $customer->id)->latest('id')->first();
    expect($order)->not->toBeNull();
    expect($order->buyer_id)->toBe($customer->id);
    expect($order->buyer_email)->toBe($customer->email);
});

it('links previous guest orders on registration with verified email and prevents unauthorized linking', function () {
    $fx = seedCheckoutFixtures();
    $email = 'thomas_' . uniqid() . '@gmail.com';
    $otherEmail = 'other_' . uniqid() . '@gmail.com';

    $otherUser = User::create([
        'name'              => 'Other User',
        'email'             => $otherEmail,
        'email_verified_at' => now(),
        'phone'             => '983333' . rand(1000, 9999),
        'password'          => 'secret123',
        'role_id'           => $fx['memberRole']->id,
        'parish_id'         => $fx['parishId'],
    ]);

    // Guest order matching Thomas's email (buyer_id = NULL)
    $guestOrder = Order::create([
        'order_no'         => 'ORD-TEST-' . strtoupper(uniqid()),
        'buyer_id'         => null,
        'buyer_name'       => 'Thomas',
        'buyer_phone'      => '9844441111',
        'buyer_email'      => $email,
        'shipping_address' => ['street' => '1 Main St', 'city' => 'Kochi'],
        'tax_total'        => 0,
        'total'            => 500,
        'status'           => 'placed',
    ]);

    // Order already owned by another user with same email (must NEVER be overwritten)
    $ownedOrder = Order::create([
        'order_no'         => 'ORD-OWNED-' . strtoupper(uniqid()),
        'buyer_id'         => $otherUser->id,
        'buyer_name'       => 'Other',
        'buyer_phone'      => '9833330000',
        'buyer_email'      => $email,
        'shipping_address' => ['street' => '2 Main St', 'city' => 'Kochi'],
        'tax_total'        => 0,
        'total'            => 750,
        'status'           => 'placed',
    ]);

    // Unverified user must NOT link orders
    $unverifiedUser = User::create([
        'name'              => 'Unverified',
        'email'             => $email,
        'email_verified_at' => null,
        'phone'             => '9844442222',
        'password'          => 'secret123',
        'role_id'           => $fx['memberRole']->id,
        'parish_id'         => $fx['parishId'],
    ]);
    expect(app(OrderLinkingService::class)->linkGuestOrdersToUser($unverifiedUser))->toBe(0);
    expect($guestOrder->fresh()->buyer_id)->toBeNull();

    // Remove unverified user so email is free for actual registration flow
    $unverifiedUser->delete();

    // Register via RegisterController::store() after email OTP verification
    Cache::put('reg_email_verified:' . md5($email), true, now()->addMinutes(30));

    $regResp = $this->postJson(route('register.store'), [
        'name'      => 'Thomas Member',
        'parish_id' => $fx['parishId'],
        'password'  => 'secret123',
        'confirm'   => 'secret123',
        'phone'     => '984444' . rand(1000, 9999),
        'email'     => $email,
    ]);
    $regResp->assertCreated();

    $thomas = User::where('email', $email)->firstOrFail();

    // Guest order is now linked to Thomas; ownedOrder remains with otherUser
    expect($guestOrder->fresh()->buyer_id)->toBe($thomas->id);
    expect($ownedOrder->fresh()->buyer_id)->toBe($otherUser->id);

    // My Orders page shows the linked guest order
    $myAccountResp = $this->actingAs($thomas)->get(route('trading.myaccount'));
    $myAccountResp->assertOk();
    $myAccountResp->assertSee($guestOrder->order_no);
    $myAccountResp->assertDontSee($ownedOrder->order_no);
});
