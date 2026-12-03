<?php

use App\Models\Attribute;
use App\Models\AttributeOption;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    DB::beginTransaction();
});

afterEach(function () {
    DB::rollBack();
});

function seedProductImageTestFixtures(): array
{
    $adminRole = Role::firstOrCreate(['name' => 'admin'], ['label' => 'Admin']);
    $admin = User::create([
        'name'     => 'Img Admin',
        'email'    => 'img_admin_' . uniqid() . '@example.com',
        'phone'    => '987777' . rand(1000, 9999),
        'password' => 'secret123',
        'role_id'  => $adminRole->id,
    ]);

    $category = Category::create([
        'name'      => 'Shoes ' . uniqid(),
        'slug'      => 'shoes-' . uniqid(),
        'is_active' => true,
    ]);

    $unit = Unit::create([
        'name'          => 'Pair ' . uniqid(),
        'short_name'    => 'pr' . rand(10, 99),
        'type'          => 'count',
        'allow_decimal' => false,
    ]);

    $colorAttr = Attribute::firstOrCreate(
        ['slug' => 'color'],
        ['name' => 'Color', 'input_type' => 'color', 'is_variant_axis' => true, 'is_visible' => true]
    );
    $sizeAttr = Attribute::firstOrCreate(
        ['slug' => 'size'],
        ['name' => 'Size', 'input_type' => 'select', 'is_variant_axis' => true, 'is_visible' => true]
    );

    $black = AttributeOption::firstOrCreate(
        ['attribute_id' => $colorAttr->id, 'value' => 'black'],
        ['label' => 'Black', 'color_hex' => '#111111', 'sort_order' => 1]
    );
    $brown = AttributeOption::firstOrCreate(
        ['attribute_id' => $colorAttr->id, 'value' => 'brown'],
        ['label' => 'Brown', 'color_hex' => '#7c4a2d', 'sort_order' => 2]
    );
    $size40 = AttributeOption::firstOrCreate(
        ['attribute_id' => $sizeAttr->id, 'value' => '40'],
        ['label' => '40', 'sort_order' => 1]
    );
    $size41 = AttributeOption::firstOrCreate(
        ['attribute_id' => $sizeAttr->id, 'value' => '41'],
        ['label' => '41', 'sort_order' => 2]
    );

    return compact('admin', 'category', 'unit', 'black', 'brown', 'size40', 'size41');
}

it('creates and edits a product with multiple gallery images and colour-grouped variant images', function () {
    $fx = seedProductImageTestFixtures();
    $createdFiles = [];

    try {
        // 1. Create product with 3 general gallery images + 2 Black sizes + 1 Brown size + 2 Black images + 2 Brown images
        $resp = $this->actingAs($fx['admin'], 'admin')->post(route('admin.products.store'), [
            'title'             => 'Mens Casual Heel Shoes ' . uniqid(),
            'category_id'       => $fx['category']->id,
            'unit_id'           => $fx['unit']->id,
            'sale_type'         => 'retail',
            'status'            => 'active',
            'price'             => 1999,
            'mrp'               => 2499,
            'stock'             => 20,
            'primary_new_index' => 1,
            'gallery_images'    => [
                UploadedFile::fake()->image('front.jpg', 400, 400),
                UploadedFile::fake()->image('side.jpg', 400, 400),
                UploadedFile::fake()->image('back.jpg', 400, 400),
            ],
            'new_variants'      => [
                ['color_option_id' => $fx['black']->id, 'size_option_id' => $fx['size40']->id, 'price' => 1999, 'stock' => 20],
                ['color_option_id' => $fx['black']->id, 'size_option_id' => $fx['size41']->id, 'price' => 1999, 'stock' => 15],
                ['color_option_id' => $fx['brown']->id, 'size_option_id' => $fx['size40']->id, 'price' => 2099, 'stock' => 10],
            ],
            'color_primary_new_index' => [
                $fx['black']->id => 0,
                $fx['brown']->id => 1,
            ],
            'color_images' => [
                $fx['black']->id => [
                    UploadedFile::fake()->image('black1.jpg', 400, 400),
                    UploadedFile::fake()->image('black2.jpg', 400, 400),
                ],
                $fx['brown']->id => [
                    UploadedFile::fake()->image('brown1.jpg', 400, 400),
                    UploadedFile::fake()->image('brown2.jpg', 400, 400),
                ],
            ],
        ]);
        $resp->assertRedirect(route('admin.products.index'));

        $product = Product::with(['images', 'variants.attributeValues.attribute', 'variants.attributeValues.option'])
            ->latest('id')
            ->firstOrFail();

        $createdFiles = $product->images->pluck('path')->all();

        // General gallery has 3 images, index 1 is primary
        $general = $product->images->whereNull('attribute_option_id')->whereNull('variant_id')->values();
        expect($general)->toHaveCount(3);
        expect($general->where('is_primary', true))->toHaveCount(1);
        expect($general[1]->is_primary)->toBeTrue();

        // Black & Brown galleries have 2 images each, shared across Black 40 & Black 41
        $blackImgs = $product->images->where('attribute_option_id', $fx['black']->id)->values();
        $brownImgs = $product->images->where('attribute_option_id', $fx['brown']->id)->values();
        expect($blackImgs)->toHaveCount(2);
        expect($brownImgs)->toHaveCount(2);
        expect($brownImgs[1]->is_primary)->toBeTrue();

        $blackVars = $product->variants->filter(fn ($v) => $v->attributeValues->contains('attribute_option_id', $fx['black']->id))->values();
        expect($blackVars)->toHaveCount(2);
        expect($blackVars[0]->variant_images->pluck('id')->all())->toBe($blackVars[1]->variant_images->pluck('id')->all());

        // 2. Edit page renders existing gallery & colour-grouped sections
        $editResp = $this->actingAs($fx['admin'], 'admin')->get(route('admin.products.edit', $product->id));
        $editResp->assertOk();
        $editResp->assertSee('Product Gallery Images', false);
        $editResp->assertSee('Variant Images &amp; Colour Galleries', false);
        $editResp->assertSee('name="gallery_images[]"', false);
        $editResp->assertSee('name="color_images[' . $fx['black']->id . '][]"', false);
        $editResp->assertSee('name="color_images[' . $fx['brown']->id . '][]"', false);

        // 3. Edit: add 1 more general image, remove 1 general image, change primary general image
        $keepPrimaryId = $general[2]->id;
        $removeId = $general[0]->id;

        $updResp = $this->actingAs($fx['admin'], 'admin')->put(route('admin.products.update', $product->id), [
            'title'            => $product->title,
            'category_id'      => $fx['category']->id,
            'unit_id'          => $fx['unit']->id,
            'sale_type'        => 'retail',
            'status'           => 'active',
            'price'            => 1999,
            'mrp'              => 2499,
            'stock'            => 20,
            'primary_image_id' => $keepPrimaryId,
            'remove_image_ids' => [$removeId],
            'gallery_images'   => [
                UploadedFile::fake()->image('sole.jpg', 400, 400),
            ],
        ]);
        $updResp->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $createdFiles = array_merge($createdFiles, $product->images->pluck('path')->all());

        $generalAfter = $product->images()->whereNull('attribute_option_id')->whereNull('variant_id')->get();
        expect($generalAfter)->toHaveCount(3); // 3 - 1 + 1 = 3
        expect(ProductImage::find($removeId))->toBeNull();
        expect(ProductImage::find($keepPrimaryId)?->is_primary)->toBeTrue();

        // 4. Customer catalog details page renders cleanly with variant image payloads
        $detailsResp = $this->get(route('products.show', $product->slug));
        $detailsResp->assertOk();
        $detailsResp->assertSee($product->title);
    } finally {
        foreach (array_unique($createdFiles) as $p) {
            if (str_starts_with($p, 'uploads/products/')) {
                File::delete(public_path($p));
            }
        }
    }
});
