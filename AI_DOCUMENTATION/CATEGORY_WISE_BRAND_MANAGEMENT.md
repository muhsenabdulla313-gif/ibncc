# Category-Wise Brand Management

## 1. Feature Overview
Category-wise brand management restricts brands so that:
- Admins assign brands to one or more categories (`brand_category` pivot).
- Admin and Seller product forms dynamically load only active brands valid for the selected category branch.
- Sellers can request new brands for a specific category via Seller Hub, and Admins can approve (creating or reusing the brand and attaching the category) or reject (with required rejection notes).
- Customer Catalog Listing displays only brands relevant to the active category/search context while preserving retail/wholesale mode, sorting, and pagination.

## 2. Database Tables & Migrations
Both migrations have been executed (Batch 20):
1. `database/migrations/2026_11_27_000001_add_description_to_brands_and_create_brand_category_table.php`
   - Adds `description` (`text`, nullable) to `brands`.
   - Creates `brand_category` (`id`, `brand_id` FK -> `brands.id`, `category_id` FK -> `categories.id`, `timestamps`, unique `[brand_id, category_id]`, index `[category_id, brand_id]`).
   - Backfills existing `products.brand_id` -> `products.category_id` relationships.
2. `database/migrations/2026_11_27_000002_create_brand_requests_table.php`
   - Creates `brand_requests` (`id`, `seller_id` FK -> `users.id`, `brand_name`, `category_id` FK -> `categories.id`, `logo`, `description`, `status` enum `['pending','approved','rejected']`, `admin_notes`, `approved_brand_id` FK -> `brands.id`, `reviewed_by` FK -> `users.id`, `reviewed_at`, `timestamps`).

## 3. Models & Relationships
- **`App\Models\Brand` (`app/Models/Brand.php`)**
  - `categories()`: `BelongsToMany` via `brand_category` with timestamps.
  - `brandRequests()`: `HasMany` (`BrandRequest`, `approved_brand_id`).
  - `scopeActive($query)`: filters `is_active = true`.
  - `scopeForCategoryBranch($query, Category $category)`: matches brands assigned to any category in `$category->branchIds()` (ancestors + self + descendants).
  - `isValidForCategory(int $brandId, ?int $categoryId): bool`: verifies brand is active and assigned to the category branch.
- **`App\Models\Category` (`app/Models/Category.php`)**
  - `brands()`: `BelongsToMany` via `brand_category` with timestamps.
  - `brandRequests()`: `HasMany` (`BrandRequest`).
  - `ancestorIds()`, `descendantIds(bool $activeOnly = true)`, `branchIds(bool $activeOnly = true)`: hierarchy helpers using `categories.path`.
- **`App\Models\BrandRequest` (`app/Models/BrandRequest.php`)**
  - Relationships: `seller()`, `category()`, `approvedBrand()`, `reviewer()`.
  - Scopes: `scopePending()`, `scopeApproved()`, `scopeRejected()`.
- **`App\Models\User` (`app/Models/User.php`)**: `brandRequests()` `HasMany`.
- **`App\Models\Product` (`app/Models/Product.php`)**: `isBrandValidForCategory()` helper.

## 4. Controllers & Responsibilities
- **`App\Http\Controllers\Admin\BrandController`** (`app/Http/Controllers/Admin/BrandController.php`)
  - `index`, `store`, `update`, `toggleStatus`, `destroy`, `byCategory(Category $category)` (JSON for Admin product forms).
  - Logo uploads stored in `public/uploads/brands/` via `App\Services\ImageResizer`.
- **`App\Http\Controllers\Admin\BrandRequestController`** (`app/Http/Controllers/Admin/BrandRequestController.php`)
  - `index` (filterable by `status` and `q`), `approve` (DB transaction + `lockForUpdate()`, prevents duplicate brands by slug/lowercase name, attaches category via `syncWithoutDetaching`), `reject` (requires `admin_notes` min 3 chars).
- **`App\Http\Controllers\Admin\ProductController`** (`app/Http/Controllers/Admin/ProductController.php`)
  - `create()` / `edit()` pass category-filtered brands; `store()` / `update()` validate `Brand::isValidForCategory()`.
- **`App\Http\Controllers\Admin\CatalogController`** (`app/Http/Controllers/Admin/CatalogController.php`)
  - Updated brand `list()`, `show()`, and `saveBrand()` to support `description` and `category_ids`.
- **`App\Http\Controllers\Seller\SellerBrandRequestController`** (`app/Http/Controllers/Seller/SellerBrandRequestController.php`)
  - `index()` (lists `auth()->id()` requests), `store()` (validates `brand_name`, `category_id`, `description`, `logo` up to 2 MB in `public/uploads/brand-requests/`, blocks duplicate pending requests and already-assigned brands).
- **`App\Http\Controllers\Seller\SellerCatalogController`** (`app/Http/Controllers/Seller/SellerCatalogController.php`)
  - `brands(Category $category)` returns active brands for the category branch.
- **`App\Http\Controllers\Seller\SellerProductController`** (`app/Http/Controllers/Seller/SellerProductController.php`)
  - `persist()` validates `brand_id` (`nullable|integer|exists:brands,id`) and enforces `Brand::isValidForCategory($brandId, $cat->id)`.
- **`App\Http\Controllers\ProductListingController`** (`app/Http/Controllers/ProductListingController.php`)
  - Derives `$brands` from the base category-filtered product query before sidebar filters, preserving retail/wholesale mode, search, sorting, and pagination.

## 5. Views, Layouts & Frontend JS
- **Admin Layout:** `resources/views/layouts/admin.blade.php` — Sidebar links for `Brands` (`admin.brands.index`) and `Brand Requests` (`admin.brand-requests.index`) with pending count badge.
- **Admin Views:** `resources/views/admin/brands/index.blade.php`, `resources/views/admin/brand-requests/index.blade.php`, `resources/views/admin/products/create.blade.php`, `resources/views/admin/products/edit.blade.php`, `resources/views/admin/products/partials/brand-category-script.blade.php`, `resources/views/admin/catalog/index.blade.php` (Brands tab links to `admin.brands.index`).
- **Seller Hub:** `resources/views/seller/index.blade.php` & `public/js/cchub/seller_page.js` — `#productBrandSelect` dropdown refreshed dynamically on category selection, `My Brand Requests` sidebar tab & panel, `#brandReqModal` form.
- **Customer Catalog:** `resources/views/catalog/listing.blade.php` & `public/js/cchub/ch-product-list.js`.
