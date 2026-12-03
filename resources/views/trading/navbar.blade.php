@php
    /**
     * Trading Navbar – 100% Dynamic, Database-Driven Mega-Menu.
     * Displays all active parent categories in a horizontally scrollable row,
     * with mega-menus rendered outside the scroll track so they never clip.
     */
    $categories = $categories ?? \App\Models\Category::navbarTree();
    $listingRoute = request()->routeIs('products.*') ? 'products.index' : 'trading.products.index';
@endphp

<nav class="category-nav" aria-label="Product categories">
    <div class="category-nav-shell">
        <button type="button" class="category-scroll-btn category-scroll-btn--prev" aria-label="Scroll categories left" hidden>
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>

        <div class="category-nav-inner" role="menubar" tabindex="0">
            @foreach($categories as $category)
                @php
                    $catIcon = $category->resolvedIcon();
                    $catUrl = route($listingRoute, ['cat' => $category->slug]);
                    $hasChildren = $category->children->isNotEmpty();
                @endphp

                <div class="category-dropdown" data-mega="{{ $category->slug }}">
                    <a href="{{ $catUrl }}"
                       class="category-item"
                       role="menuitem"
                       @if($hasChildren) aria-haspopup="true" aria-expanded="false" aria-controls="mega-{{ $category->slug }}" @endif>
                        <span class="category-icon">
                            <i class="{{ $catIcon }}" aria-hidden="true"></i>
                        </span>
                        <span class="category-label">{{ $category->name }}</span>
                        @if($hasChildren)
                            <i class="fa-solid fa-chevron-down category-chevron" aria-hidden="true"></i>
                        @endif
                    </a>
                </div>
            @endforeach
        </div>

        <button type="button" class="category-scroll-btn category-scroll-btn--next" aria-label="Scroll categories right" hidden>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>

        {{-- Mega-menus live outside .category-nav-inner so horizontal scrolling never clips dropdowns --}}
        <div class="mega-menu-stage">
            @foreach($categories as $category)
                @if($category->children->isNotEmpty())
                    @php
                        $catIcon = $category->resolvedIcon();
                        $catUrl = route($listingRoute, ['cat' => $category->slug]);
                        $featuredImg = $category->resolvedImage();
                        $groups = $category->children;
                        $colCount = min(max($groups->count(), 1), 4);
                        $perCol = $colCount > 0 ? (int) ceil($groups->count() / $colCount) : 1;
                        $columns = $groups->chunk($perCol > 0 ? $perCol : 1);
                    @endphp
                    <div class="mega-menu"
                         id="mega-{{ $category->slug }}"
                         data-mega="{{ $category->slug }}"
                         role="menu"
                         aria-label="{{ $category->name }} subcategories"
                         hidden>
                        <div class="mega-menu-mobile-bar">
                            <span class="mega-menu-mobile-title">
                                <i class="{{ $catIcon }}" aria-hidden="true"></i>
                                {{ $category->name }}
                            </span>
                            <button type="button" class="mega-menu-close" aria-label="Close {{ $category->name }} menu">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="mega-menu-scroll">
                            <div class="mega-menu-shell">
                                {{-- Featured Aside Card --}}
                                <aside class="mega-featured">
                                    <p class="mega-featured-eyebrow">Shop {{ $category->name }}</p>
                                    <h3 class="mega-featured-title">
                                        {{ $category->is_trading ? 'Wholesale & Bulk Supply' : $category->name }}
                                    </h3>
                                    <p class="mega-featured-subtitle">
                                        {{ $category->description ?: 'Discover top quality ' . strtolower($category->name) . ' in bulk with wholesale tiers.' }}
                                    </p>
                                    <a href="{{ $catUrl }}" class="mega-featured-cta">
                                        Shop Now
                                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                    </a>
                                    <div class="mega-featured-media">
                                        <img src="{{ $featuredImg }}" alt="{{ $category->name }}" loading="lazy" />
                                    </div>
                                </aside>

                                {{-- Subcategory Mega Columns --}}
                                <div class="mega-columns" style="--mega-cols: {{ $colCount }}">
                                    @foreach($columns as $chunk)
                                        <div class="mega-col">
                                            @foreach($chunk as $group)
                                                @php
                                                    $groupIcon = $group->resolvedIcon();
                                                    $groupUrl = route($listingRoute, [
                                                        'cat' => $category->slug,
                                                        'group' => $group->slug,
                                                    ]);
                                                @endphp
                                                <div class="mega-group{{ $group->children->isNotEmpty() ? ' has-children' : '' }}">
                                                    <a href="{{ $groupUrl }}" class="mega-heading">
                                                        <span class="mega-heading-icon">
                                                            <i class="{{ $groupIcon }}" aria-hidden="true"></i>
                                                        </span>
                                                        <span class="mega-heading-text">{{ $group->name }}</span>
                                                        <i class="fa-solid fa-chevron-right mega-heading-chevron" aria-hidden="true"></i>
                                                    </a>

                                                    @if($group->children->isNotEmpty())
                                                        <ul class="mega-list">
                                                            @foreach($group->children as $item)
                                                                <li>
                                                                    <a href="{{ route($listingRoute, ['cat' => $category->slug, 'group' => $group->slug, 'item' => $item->slug]) }}">
                                                                        <i class="{{ $item->resolvedIcon('fa-solid fa-angle-right') }} mega-item-icon" aria-hidden="true"></i>
                                                                        <span>{{ $item->name }}</span>
                                                                    </a>
                                                                </li>
                                                            @endforeach
                                                        </ul>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </div>
</nav>
