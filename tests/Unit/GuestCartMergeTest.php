<?php

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductPriceTier;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\Services\CartMergeService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    DB::beginTransaction();
});

afterEach(function () {
    DB::rollBack();
});

function seedCartTestFixtures(): array
{
    $memberRole = Role::firstOrCreate(['name' => 'member'], ['label' => 'Member']);
    $parishId = \App\Models\Parish::value('id');
    $seller = User::create([
        'name' => 'Test Seller',
        'email' => 'seller_' . uniqid() . '@example.com',
        'phone' => '980000' . rand(1000, 9999),
        'password' => 'secret123',
        'role_id' => $memberRole->id,
        'parish_id' => $parishId,
    ]);
    $category = Category::create(['name' => 'Test Cat ' . uniqid(), 'slug' => 'test-cat-' . uniqid(), 'is_active' => true]);
    $unit = Unit::create(['name' => 'Piece ' . uniqid(), 'short_name' => 'p' . rand(10, 99), 'type' => 'count', 'allow_decimal' => false]);

    $prodA = Product::create([
        'user_id' => $seller->id, 'category_id' => $category->id, 'unit_id' => $unit->id,
        'title' => 'Product A', 'slug' => 'product-a-' . uniqid(), 'sale_type' => 'both',
        'min_order_qty' => 5, 'max_order_qty' => 20, 'track_stock' => true, 'status' => 'active',
    ]);
    $varA1 = $prodA->variants()->create(['sku' => 'SKU-A1-' . uniqid(), 'price' => 100, 'mrp' => 120, 'stock' => 15, 'is_default' => true, 'is_active' => true]);
    $varA2 = $prodA->variants()->create(['sku' => 'SKU-A2-' . uniqid(), 'price' => 110, 'mrp' => 130, 'stock' => 10, 'is_default' => false, 'is_active' => true]);

    ProductPriceTier::create([
        'product_id' => $prodA->id, 'variant_id' => null, 'price_type' => 'wholesale',
        'min_qty' => 5, 'max_qty' => null, 'price' => 80,
    ]);

    $prodB = Product::create([
        'user_id' => $seller->id, 'category_id' => $category->id, 'unit_id' => $unit->id,
        'title' => 'Product B', 'slug' => 'product-b-' . uniqid(), 'sale_type' => 'retail',
        'track_stock' => true, 'status' => 'active',
    ]);
    $varB = $prodB->variants()->create(['sku' => 'SKU-B1-' . uniqid(), 'price' => 200, 'stock' => 10, 'is_default' => true, 'is_active' => true]);

    $prodC = Product::create([
        'user_id' => $seller->id, 'category_id' => $category->id, 'unit_id' => $unit->id,
        'title' => 'Product C', 'slug' => 'product-c-' . uniqid(), 'sale_type' => 'retail',
        'track_stock' => true, 'status' => 'active',
    ]);
    $varC = $prodC->variants()->create(['sku' => 'SKU-C1-' . uniqid(), 'price' => 300, 'stock' => 10, 'is_default' => true, 'is_active' => true]);

    $inactiveProd = Product::create([
        'user_id' => $seller->id, 'category_id' => $category->id, 'unit_id' => $unit->id,
        'title' => 'Inactive', 'slug' => 'inactive-prod-' . uniqid(), 'sale_type' => 'retail',
        'track_stock' => false, 'status' => 'inactive',
    ]);
    $inactiveVar = $inactiveProd->variants()->create(['sku' => 'SKU-INACT-' . uniqid(), 'price' => 50, 'stock' => 10, 'is_default' => true, 'is_active' => true]);

    return compact('memberRole', 'prodA', 'varA1', 'varA2', 'prodB', 'varB', 'prodC', 'varC', 'inactiveVar');
}

it('merges guest cart into empty account cart on login and clears guest session cart', function () {
    $fx = seedCartTestFixtures();
    $phone = '987654' . rand(1000, 9999);
    $user = User::create([
        'name' => 'Test Buyer 1',
        'email' => 'buyer1_' . uniqid() . '@example.com',
        'phone' => $phone,
        'password' => 'secret123',
        'role_id' => $fx['memberRole']->id,
        'parish_id' => \App\Models\Parish::value('id'),
    ]);

    $this->postJson(route('cart.add'), ['product_id' => $fx['prodA']->id, 'variant_id' => $fx['varA1']->id, 'qty' => 2, 'mode' => 'retail'])->assertOk();
    $this->postJson(route('cart.add'), ['product_id' => $fx['prodB']->id, 'variant_id' => $fx['varB']->id, 'qty' => 1, 'mode' => 'retail'])->assertOk();

    $this->postJson(route('login.submit'), ['phone' => $phone, 'password' => 'secret123'])->assertOk();

    expect(CartItem::where('user_id', $user->id)->count())->toBe(2);
    expect((float) CartItem::where(['user_id' => $user->id, 'variant_id' => $fx['varA1']->id, 'mode' => 'retail'])->value('qty'))->toBe(2.0);
    expect((float) CartItem::where(['user_id' => $user->id, 'variant_id' => $fx['varB']->id, 'mode' => 'retail'])->value('qty'))->toBe(1.0);
    // Repeated merge call is a safe no-op because guest session cart was cleared
    expect(app(CartMergeService::class)->mergeSessionToUser($user))->toBe(0);
});

it('combines duplicate items, preserves existing account items, keeps variants and retail/wholesale separate, and respects stock', function () {
    $fx = seedCartTestFixtures();
    $phone = '987653' . rand(1000, 9999);
    $user = User::create([
        'name' => 'Test Buyer 2',
        'email' => 'buyer2_' . uniqid() . '@example.com',
        'phone' => $phone,
        'password' => 'secret123',
        'role_id' => $fx['memberRole']->id,
        'parish_id' => \App\Models\Parish::value('id'),
    ]);

    // Existing account cart: Product A (varA1 retail qty 3) + Product C (qty 2)
    CartItem::create(['user_id' => $user->id, 'product_id' => $fx['prodA']->id, 'variant_id' => $fx['varA1']->id, 'mode' => 'retail', 'qty' => 3]);
    CartItem::create(['user_id' => $user->id, 'product_id' => $fx['prodC']->id, 'variant_id' => $fx['varC']->id, 'mode' => 'retail', 'qty' => 2]);

    // Guest cart: Product A (varA1 retail qty 2, varA1 wholesale qty 6, varA2 retail qty 1) + Product B (qty 1) + inactive item
    $this->withSession([
        'cart' => [
            "{$fx['varA1']->id}:retail"        => ['product_id' => $fx['prodA']->id, 'variant_id' => $fx['varA1']->id, 'qty' => 2, 'mode' => 'retail'],
            "{$fx['varA1']->id}:wholesale"     => ['product_id' => $fx['prodA']->id, 'variant_id' => $fx['varA1']->id, 'qty' => 6, 'mode' => 'wholesale'],
            "{$fx['varA2']->id}:retail"        => ['product_id' => $fx['prodA']->id, 'variant_id' => $fx['varA2']->id, 'qty' => 1, 'mode' => 'retail'],
            "{$fx['varB']->id}:retail"         => ['product_id' => $fx['prodB']->id, 'variant_id' => $fx['varB']->id, 'qty' => 1, 'mode' => 'retail'],
            "{$fx['inactiveVar']->id}:retail"  => ['product_id' => $fx['inactiveVar']->product_id, 'variant_id' => $fx['inactiveVar']->id, 'qty' => 1, 'mode' => 'retail'],
        ],
    ]);

    $this->postJson(route('login.submit'), ['phone' => $phone, 'password' => 'secret123'])->assertOk();

    expect(CartItem::where('user_id', $user->id)->count())->toBe(5);
    expect((float) CartItem::where(['user_id' => $user->id, 'variant_id' => $fx['varA1']->id, 'mode' => 'retail'])->value('qty'))->toBe(5.0);
    expect((float) CartItem::where(['user_id' => $user->id, 'variant_id' => $fx['varA1']->id, 'mode' => 'wholesale'])->value('qty'))->toBe(6.0);
    expect((float) CartItem::where(['user_id' => $user->id, 'variant_id' => $fx['varA2']->id, 'mode' => 'retail'])->value('qty'))->toBe(1.0);
    expect((float) CartItem::where(['user_id' => $user->id, 'variant_id' => $fx['varB']->id, 'mode' => 'retail'])->value('qty'))->toBe(1.0);
    expect((float) CartItem::where(['user_id' => $user->id, 'variant_id' => $fx['varC']->id, 'mode' => 'retail'])->value('qty'))->toBe(2.0);

    // Navigating to /cart after login does NOT duplicate quantities
    $this->get(route('cart.index'))->assertOk();
    expect((float) CartItem::where(['user_id' => $user->id, 'variant_id' => $fx['varA1']->id, 'mode' => 'retail'])->value('qty'))->toBe(5.0);
});

it('merges guest cart on OTP-verified registration and clears cart on logout', function () {
    $fx = seedCartTestFixtures();
    $parish = \App\Models\Parish::first();
    expect($parish)->not->toBeNull();

    $phone = '987652' . rand(1000, 9999);
    $email = 'newbuyer_' . uniqid() . '@example.com';

    $this->postJson(route('cart.add'), ['product_id' => $fx['prodB']->id, 'variant_id' => $fx['varB']->id, 'qty' => 3, 'mode' => 'retail'])->assertOk();

    // Simulate OTP verified for registration
    Cache::put('reg_email_verified:' . md5($email), true, now()->addMinutes(30));

    $this->postJson(route('register.store'), [
        'name'      => 'New Buyer',
        'parish_id' => $parish->id,
        'password'  => 'secret123',
        'confirm'   => 'secret123',
        'phone'     => $phone,
        'email'     => $email,
    ])->assertStatus(201);

    $newUser = User::where('phone', $phone)->firstOrFail();
    expect(CartItem::where('user_id', $newUser->id)->count())->toBe(1);
    expect((float) CartItem::where('user_id', $newUser->id)->value('qty'))->toBe(3.0);

    // Approve & log in user, then verify logging out clears session cart
    $newUser->update(['approval_status' => 'approved']);
    $this->actingAs($newUser, 'web')->post(route('logout'))->assertRedirect('/');
    expect(session()->get('cart', []))->toBeEmpty();
});
