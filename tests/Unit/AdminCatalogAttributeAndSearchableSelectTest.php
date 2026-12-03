<?php

use App\Models\Attribute;
use App\Models\Category;
use App\Models\Role;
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

function createAdminUser(): User
{
    $adminRole = Role::firstOrCreate(['name' => 'admin'], ['label' => 'Admin']);
    return User::create([
        'name'     => 'Test Admin',
        'email'    => 'admin_' . uniqid() . '@example.com',
        'phone'    => '989999' . rand(1000, 9999),
        'password' => 'secret123',
        'role_id'  => $adminRole->id,
    ]);
}

it('creates a new attribute via catalog endpoint, blocks duplicates, and assigns it to a category', function () {
    $admin = createAdminUser();
    $attrName = 'Spice Level ' . uniqid();

    // 1. Create new select attribute with options
    $createAttr = $this->actingAs($admin, 'admin')->postJson(route('admin.catalog.store', 'attributes'), [
        'name'          => $attrName,
        'input_type'    => 'select',
        'is_filterable' => 1,
        'is_visible'    => 1,
        'options_json'  => json_encode([
            ['label' => 'Mild', 'value' => 'mild', 'sort_order' => 0],
            ['label' => 'Hot', 'value' => 'hot', 'sort_order' => 1],
        ]),
    ]);
    $createAttr->assertOk();
    $attrId = $createAttr->json('id');
    expect($attrId)->not->toBeNull();
    expect(Attribute::find($attrId)?->name)->toBe($attrName);

    // 2. Duplicate name (case-insensitive) is rejected with 422
    $dupName = $this->actingAs($admin, 'admin')->postJson(route('admin.catalog.store', 'attributes'), [
        'name'       => strtolower($attrName),
        'input_type' => 'text',
    ]);
    $dupName->assertStatus(422);

    // 3. Lookups endpoint includes the new attribute
    $lookups = $this->actingAs($admin, 'admin')->getJson(route('admin.catalog.lookups'));
    $lookups->assertOk();
    $ids = collect($lookups->json('attributes'))->pluck('id')->all();
    expect($ids)->toContain($attrId);

    // 4. Create category with the new attribute assigned
    $catResp = $this->actingAs($admin, 'admin')->postJson(route('admin.catalog.store', 'categories'), [
        'name'       => 'Test Pickles ' . uniqid(),
        'is_active'  => 1,
        'attrs_json' => json_encode([
            [
                'attribute_id'    => $attrId,
                'is_required'     => true,
                'is_filterable'   => '1',
                'is_variant_axis' => '',
                'applies_to'      => 'both',
                'sort_order'      => 0,
            ],
        ]),
    ]);
    $catResp->assertOk();
    $catId = $catResp->json('id');

    $showCat = $this->actingAs($admin, 'admin')->getJson(route('admin.catalog.show', ['categories', $catId]));
    $showCat->assertOk();
    $assignedAttrIds = collect($showCat->json('attrs'))->pluck('attribute_id')->all();
    expect($assignedAttrIds)->toContain($attrId);
});

it('renders searchable dropdowns and quick attribute modal across admin pages', function () {
    $admin = createAdminUser();

    $catalog = $this->actingAs($admin, 'admin')->get(route('admin.catalog.index'));
    $catalog->assertOk();
    $catalog->assertSee('select2.full.min.js', false);
    $catalog->assertSee('initAdminSearchableSelect', false);
    $catalog->assertSee('id="quickAttrModal"', false);
    $catalog->assertSee('a-new-attr', false);

    $prodCreate = $this->actingAs($admin, 'admin')->get(route('admin.products.create'));
    $prodCreate->assertOk();
    $prodCreate->assertSee('name="category_id" class="form-select js-searchable-select"', false);
    $prodCreate->assertSee('name="brand_id" class="form-select js-searchable-select"', false);
    $prodCreate->assertSee('name="user_id" class="form-select js-searchable-select"', false);

    $prodIndex = $this->actingAs($admin, 'admin')->get(route('admin.products.index'));
    $prodIndex->assertOk();
    $prodIndex->assertSee('js-searchable-select', false);

    $brandsIndex = $this->actingAs($admin, 'admin')->get(route('admin.brands.index'));
    $brandsIndex->assertOk();
    $brandsIndex->assertSee('js-searchable-select', false);
});
