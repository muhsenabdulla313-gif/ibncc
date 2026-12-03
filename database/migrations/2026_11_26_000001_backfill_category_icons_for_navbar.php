<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('categories', 'icon')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->string('icon', 100)->nullable()->after('is_active');
            });
        }

        // Backfill existing categories so they retain their Font Awesome 6 icons in DB
        $iconMap = [
            'food-grains'                 => 'fa-solid fa-wheat-awn',
            'agro-products'               => 'fa-solid fa-seedling',
            'electronics-wholesale'       => 'fa-solid fa-desktop',
            'home-furniture-trading'      => 'fa-solid fa-couch',
            'spices-oils'                 => 'fa-solid fa-mortar-pestle',
            'packaging-supplies'          => 'fa-solid fa-box',
            'electronics'                 => 'fa-solid fa-mobile-screen-button',
            'furniture'                   => 'fa-solid fa-couch',
            'tvs-appliances'              => 'fa-solid fa-tv',
            'clothing'                    => 'fa-solid fa-shirt',
            'men'                         => 'fa-solid fa-person',
            'women'                       => 'fa-solid fa-person-dress',
            'baby-kids'                   => 'fa-solid fa-baby',
            'home-furniture'              => 'fa-solid fa-house',
            'sports-books-more'           => 'fa-solid fa-futbol',
            'farm-garden'                 => 'fa-solid fa-leaf',
            'food-items'                  => 'fa-solid fa-apple-whole',
            'mobiles'                     => 'fa-solid fa-mobile-screen-button',
            'televisions'                 => 'fa-solid fa-tv',
            'television'                  => 'fa-solid fa-tv',
            'laptops'                     => 'fa-solid fa-laptop',
            'tablets'                     => 'fa-solid fa-tablet-screen-button',
            'smart-wearable-tech'         => 'fa-solid fa-clock',
            'health-care-appliances'      => 'fa-solid fa-heart-pulse',
            'mobile-accessories'          => 'fa-solid fa-headphones',
            'mobile-accessories-bulk'     => 'fa-solid fa-headphones',
            'computer-accessories'        => 'fa-solid fa-keyboard',
            'computer-peripherals'        => 'fa-solid fa-print',
            'commercial-displays'         => 'fa-solid fa-tv',
            'audio-peripherals-wholesale' => 'fa-solid fa-volume-high',
            'desktop-pcs'                 => 'fa-solid fa-desktop',
            'speakers'                    => 'fa-solid fa-volume-high',
            'refrigerators'               => 'fa-solid fa-temperature-low',
            'top-brands'                  => 'fa-solid fa-star',
            'footwear'                    => 'fa-solid fa-shoe-prints',
            'mens-grooming'               => 'fa-solid fa-scissors',
            'top-wear'                    => 'fa-solid fa-shirt',
            'western-wear'                => 'fa-solid fa-vest',
            'ethnic-wear'                 => 'fa-solid fa-vest-patches',
            'lingerie-sleepwear'          => 'fa-solid fa-vest',
            'boys-clothing'               => 'fa-solid fa-child',
            'girls-clothing'              => 'fa-solid fa-child-dress',
            'kids-footwear'               => 'fa-solid fa-shoe-prints',
            'kitchen-cookware'            => 'fa-solid fa-fire-burner',
            'kitchen-storage'             => 'fa-solid fa-box-archive',
            'bedroom-furniture'           => 'fa-solid fa-bed',
            'office-commercial-furniture' => 'fa-solid fa-chair',
            'hospitality-dining-furniture'=> 'fa-solid fa-utensils',
            'sports'                      => 'fa-solid fa-futbol',
            'exercise-fitness'            => 'fa-solid fa-dumbbell',
            'books'                       => 'fa-solid fa-book',
            'seeds-saplings'              => 'fa-solid fa-seedling',
            'soil-fertilizers'            => 'fa-solid fa-flask',
            'gardening-tools'             => 'fa-solid fa-trowel',
            'featured-stores'             => 'fa-solid fa-store',
            'fresh-produce'               => 'fa-solid fa-carrot',
            'dairy-eggs'                  => 'fa-solid fa-egg',
            'rice-paddy'                  => 'fa-solid fa-wheat-awn',
            'wheat-flour'                 => 'fa-solid fa-bowl-rice',
            'pulses-dal'                  => 'fa-solid fa-seedling',
            'bulk-vegetables'             => 'fa-solid fa-carrot',
            'plantation-crops'            => 'fa-solid fa-tree',
            'organic-fertilizers'         => 'fa-solid fa-flask',
            'whole-spices-bulk'           => 'fa-solid fa-pepper-hot',
            'ground-spices-wholesale'     => 'fa-solid fa-mortar-pestle',
            'commercial-oils'             => 'fa-solid fa-bottle-droplet',
            'corrugated-boxes'            => 'fa-solid fa-box',
            'sacks-and-bags'              => 'fa-solid fa-bag-shopping',
            'protective-and-tape'         => 'fa-solid fa-tape',
        ];

        $categories = DB::table('categories')->get(['id', 'slug', 'icon']);
        foreach ($categories as $cat) {
            $current = trim((string) ($cat->icon ?? ''));
            $newIcon = null;

            if ($current !== '') {
                // Normalize bare "fa-xxx" to "fa-solid fa-xxx"
                if (!preg_match('/^(fa-solid|fa-regular|fa-brands)\s+/i', $current)) {
                    $normalized = 'fa-solid ' . $current;
                } else {
                    $normalized = $current;
                }
                if ($normalized === 'fa-solid fa-container') {
                    $normalized = 'fa-solid fa-boxes-stacked';
                }
                if ($normalized !== $current) {
                    $newIcon = $normalized;
                }
            } elseif (isset($iconMap[$cat->slug])) {
                $newIcon = $iconMap[$cat->slug];
            }

            if ($newIcon !== null) {
                DB::table('categories')->where('id', $cat->id)->update(['icon' => $newIcon]);
            }
        }
    }

    public function down(): void
    {
        // Non-destructive data backfill; do not drop existing icon column on rollback
    }
};
