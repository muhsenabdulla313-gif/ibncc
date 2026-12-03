<?php

use App\Models\Attribute;
use App\Models\AttributeOption;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductPriceTier;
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

function seedUnifiedFormFixtures(): array
{
    $adminRole = Role::firstOrCreate(['name' => 'admin'], ['label' => 'Admin']);
    $admin = User::create([
        'name'     => 'Unified Admin',
        'email'    => 'u_admin_' . uniqid() . '@example.com',
        'phone'    => '986666' . rand(1000, 9999),
        'password' => 'secret123',
        'role_id'  => $adminRole->id,
    ]);

    $category = Category::create([
        'name'      => 'Groceries ' . uniqid(),
        'slug'      => 'groceries-' . uniqid(),
        'is_active' => true,
    ]);

    $weightAttr = Attribute::create([
        'name'       => 'Pack Weight ' . uniqid(),
        'slug'       => 'pack-weight-' . uniqid(),
        'input_type' => 'text',
        'is_visible' => true,
    ]);
    DB::table('category_attributes')->insert([
        'category_id'     => $category->id,
        'attribute_id'    => $weightAttr->id,
        'is_required'     => false,
        'is_filterable'   => false,
        'is_variant_axis' => false,
        'applies_to'      => 'both',
        'sort_order'      => 1,
        'created_at'      => now(),
        'updated_at'      => now(),
    ]);

    $unit = Unit::create([
        'name'          => 'Pack ' . uniqid(),
        'short_name'    => 'pk' . rand(10, 99),
        'type'          => 'pack',
        'allow_decimal' => false,
    ]);

    $colorAttr = Attribute::firstOrCreate(
        ['slug' => 'color'],
        ['name' => 'Color', 'input_type' => 'color', 'is_variant_axis' => true, 'is_visible' => true]
    );
    $red = AttributeOption::firstOrCreate(
        ['attribute_id' => $colorAttr->id, 'value' => 'red'],
        ['label' => 'Red', 'color_hex' => '#dc2626', 'sort_order' => 1]
    );
    $blue = AttributeOption::firstOrCreate(
        ['attribute_id' => $colorAttr->id, 'value' => 'blue'],
        ['label' => 'Blue', 'color_hex' => '#2563eb', 'sort_order' => 2]
    );

    return compact('admin', 'category', 'weightAttr', 'unit', 'red', 'blue');
}

it('creates quick colours, prevents duplicates, and returns category attributes via AJAX', function () {
    $fx = seedUnifiedFormFixtures();

    // 1. Category attributes endpoint returns non-variant attribute for Groceries
    $attrResp = $this->actingAs($fx['admin'], 'admin')
        ->getJson(route('admin.products.category-attributes', $fx['category']->id));
    $attrResp->assertOk();
    $detailIds = collect($attrResp->json('details'))->pluck('id')->all();
    expect($detailIds)->toContain($fx['weightAttr']->id);

    // 2. Quick colour creation succeeds
    $colorName = 'Emerald ' . uniqid();
    $qcResp = $this->actingAs($fx['admin'], 'admin')->postJson(route('admin.products.quick-color'), [
        'label'     => $colorName,
        'color_hex' => '#10b981',
    ]);
    $qcResp->assertCreated()->assertJson(['ok' => true]);
    expect($qcResp->json('option.label'))->toBe($colorName);

    // 3. Duplicate colour is rejected with 422
    $dupResp = $this->actingAs($fx['admin'], 'admin')->postJson(route('admin.products.quick-color'), [
        'label'     => strtolower($colorName),
        'color_hex' => '#10b981',
    ]);
    $dupResp->assertStatus(422);

    // 4. Invalid HEX is rejected with 422
    $badHex = $this->actingAs($fx['admin'], 'admin')->postJson(route('admin.products.quick-color'), [
        'label'     => 'Teal ' . uniqid(),
        'color_hex' => 'not-a-hex',
    ]);
    $badHex->assertStatus(422);
});

it('supports common pricing and variant-specific pricing for retail, wholesale, and both', function () {
    $fx = seedUnifiedFormFixtures();

    // 1. Common pricing + Both (Retail & Wholesale) + common tiers (variant_id = NULL) + category attribute
    $commonResp = $this->actingAs($fx['admin'], 'admin')->post(route('admin.products.store'), [
        'title'           => 'Organic Rice ' . uniqid(),
        'category_id'     => $fx['category']->id,
        'unit_id'         => $fx['unit']->id,
        'sale_type'       => 'both',
        'pricing_mode'    => 'common',
        'status'          => 'active',
        'price'           => 500,
        'mrp'             => 600,
        'stock'           => 50,
        'min_order_qty'   => 10,
        'product_details' => [
            $fx['weightAttr']->id => '5kg Bag',
        ],
        'new_variants'    => [
            ['color_option_id' => $fx['red']->id, 'sku' => 'RICE-RED-' . uniqid(), 'stock' => 20],
            ['color_option_id' => $fx['blue']->id, 'sku' => 'RICE-BLU-' . uniqid(), 'stock' => 30],
        ],
        'tiers'           => [
            ['min_qty' => 10, 'max_qty' => 49, 'price' => 450],
            ['min_qty' => 50, 'max_qty' => null, 'price' => 400],
        ],
    ]);
    $commonResp->assertRedirect(route('admin.products.index'));

    $prodCommon = Product::with(['variants', 'priceTiers', 'attributeValues'])->latest('id')->firstOrFail();
    expect($prodCommon->variants)->toHaveCount(2);
    expect((float) $prodCommon->variants[0]->price)->toBe(500.0);
    expect((float) $prodCommon->variants[1]->price)->toBe(500.0);
    expect($prodCommon->priceTiers->whereNull('variant_id'))->toHaveCount(2);
    expect($prodCommon->attributeValues->first()?->value_text)->toBe('5kg Bag');

    // 2. Overlapping wholesale tiers are rejected
    $overlapResp = $this->actingAs($fx['admin'], 'admin')->post(route('admin.products.store'), [
        'title'        => 'Overlap Product ' . uniqid(),
        'category_id'  => $fx['category']->id,
        'unit_id'      => $fx['unit']->id,
        'sale_type'    => 'wholesale',
        'pricing_mode' => 'common',
        'status'       => 'active',
        'price'        => 300,
        'tiers'        => [
            ['min_qty' => 10, 'max_qty' => 30, 'price' => 280],
            ['min_qty' => 25, 'max_qty' => 50, 'price' => 250],
        ],
    ]);
    $overlapResp->assertSessionHasErrors('tiers');

    // 3. Variant-specific pricing + per-variant wholesale tiers (no common price required)
    $varResp = $this->actingAs($fx['admin'], 'admin')->post(route('admin.products.store'), [
        'title'             => 'Designer Shoes ' . uniqid(),
        'category_id'       => $fx['category']->id,
        'unit_id'           => $fx['unit']->id,
        'sale_type'         => 'both',
        'pricing_mode'      => 'variant',
        'status'            => 'active',
        'new_variants'      => [
            ['color_option_id' => $fx['red']->id, 'sku' => 'SHOE-R-' . uniqid(), 'price' => 1200, 'mrp' => 1500, 'stock' => 15],
            ['color_option_id' => $fx['blue']->id, 'sku' => 'SHOE-B-' . uniqid(), 'price' => 1400, 'mrp' => 1700, 'stock' => 25],
        ],
        'new_variant_tiers' => [
            0 => [['min_qty' => 5, 'max_qty' => null, 'price' => 1000]],
            1 => [['min_qty' => 5, 'max_qty' => null, 'price' => 1150]],
        ],
    ]);
    $varResp->assertRedirect(route('admin.products.index'));

    $prodVar = Product::with(['variants', 'priceTiers'])->latest('id')->firstOrFail();
    expect((float) $prodVar->variants->min('price'))->toBe(1200.0);
    expect((float) $prodVar->variants->max('price'))->toBe(1400.0);
    expect($prodVar->priceTiers->where('variant_id', $prodVar->variants[0]->id))->toHaveCount(1);
    expect($prodVar->priceTiers->where('variant_id', $prodVar->variants[1]->id))->toHaveCount(1);

    // 4. Edit page detects variant mode and trading/retail catalog pages render cleanly
    $editPage = $this->actingAs($fx['admin'], 'admin')->get(route('admin.products.edit', $prodVar->id));
    $editPage->assertOk();
    $editPage->assertSee('Different price per variant');

    $this->get(route('products.show', $prodVar->slug))->assertOk();
    $this->get(route('trading.products.show', $prodVar->slug))->assertOk();
});
