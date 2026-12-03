<?php

use App\Models\Attribute;
use App\Models\AttributeOption;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    DB::beginTransaction();
});

afterEach(function () {
    DB::rollBack();
});

it('creates brand via JSON, creates quick size option, and enforces seller ownership', function () {
    $adminRole = Role::firstOrCreate(['name' => 'admin'], ['label' => 'Admin']);
    $memberRole = Role::firstOrCreate(['name' => 'member'], ['label' => 'Member']);

    $admin = User::create([
        'name' => 'Audit Admin',
        'email' => 'audit_admin_' . uniqid() . '@example.com',
        'phone' => '981111' . rand(1000, 9999),
        'password' => 'secret123',
        'role_id' => $adminRole->id,
    ]);

    $sellerA = User::create([
        'name' => 'Seller A',
        'email' => 'seller_a_' . uniqid() . '@example.com',
        'phone' => '982222' . rand(1000, 9999),
        'password' => 'secret123',
        'role_id' => $memberRole->id,
    ]);

    $sellerB = User::create([
        'name' => 'Seller B',
        'email' => 'seller_b_' . uniqid() . '@example.com',
        'phone' => '983333' . rand(1000, 9999),
        'password' => 'secret123',
        'role_id' => $memberRole->id,
    ]);

    $category = Category::create([
        'name' => 'Shirts ' . uniqid(),
        'slug' => 'shirts-' . uniqid(),
        'is_active' => true,
    ]);

    // 1. Admin creates Brand inline via JSON
    $brandName = 'Inline Brand ' . uniqid();
    $resBrand = $this->actingAs($admin, 'admin')
        ->postJson(route('admin.brands.store'), [
            'name' => $brandName,
            'categories' => [$category->id],
            'is_active' => 1,
        ]);

    $resBrand->assertStatus(201)
        ->assertJsonPath('ok', true)
        ->assertJsonPath('brand.name', $brandName);

    $brandId = $resBrand->json('brand.id');
    expect(Brand::isValidForCategory($brandId, $category->id))->toBeTrue();

    // 2. Admin creates Size option inline via quickOption
    $sizeLabel = 'XXXL-' . rand(10, 99);
    $resSize = $this->actingAs($admin, 'admin')
        ->postJson(route('admin.products.quick-option'), [
            'attribute_name' => 'size',
            'label' => $sizeLabel,
        ]);

    $resSize->assertStatus(201)
        ->assertJsonPath('ok', true)
        ->assertJsonPath('option.label', $sizeLabel);

    // Duplicate size option should be rejected (422)
    $this->actingAs($admin, 'admin')
        ->postJson(route('admin.products.quick-option'), [
            'attribute_name' => 'size',
            'label' => strtolower($sizeLabel),
        ])
        ->assertStatus(422);

    // 3. Model inverse relationships on User
    $unit = Unit::firstOrCreate(['name' => 'Piece'], ['short_name' => 'pc', 'type' => 'count', 'allow_decimal' => false]);
    $productA = Product::create([
        'user_id' => $sellerA->id,
        'category_id' => $category->id,
        'brand_id' => $brandId,
        'unit_id' => $unit->id,
        'title' => 'Seller A Product',
        'slug' => 'seller-a-product-' . uniqid(),
        'sale_type' => 'retail',
        'status' => 'active',
        'published_at' => now(),
    ]);

    expect($sellerA->products()->whereKey($productA->id)->exists())->toBeTrue();

    // 4. Seller B cannot view or delete Seller A's product
    $this->actingAs($sellerB, 'web')
        ->getJson(route('seller.products.show', $productA->uuid))
        ->assertStatus(404);

    $this->actingAs($sellerB, 'web')
        ->deleteJson(route('seller.products.destroy', $productA->uuid))
        ->assertStatus(404);
});
