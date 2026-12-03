# AI Handover Document

> **IMPORTANT INSTRUCTION FOR FUTURE AI AGENTS:**
> Before modifying category-wise brand management, read this handover document and the related AI documentation. Inspect the actual code and database migration status. Preserve completed work and continue from the first incomplete task. Never restart the implementation or create duplicate files.

---

## 1. Project Context
This is an **existing Laravel 12 marketplace application (IBNCC)** at `c:\Users\USER-NBT\Desktop\ibncc_project` with:
- **Networking Module:** Reference-only / locked. Do not modify.
- **Trading Module:** B2C Retail (`/products`) & B2B Wholesale (`/trading/products`).
- **Seller Hub:** Single-page workspace (`resources/views/seller/index.blade.php` + `public/js/cchub/seller_page.js`) under `auth` + `role:member,admin`.
- **Admin Panel:** Kaiadmin Bootstrap 5 theme (`resources/views/layouts/admin.blade.php`) under `auth:admin` + `role:admin`.

## 2. Category-Wise Brand Management â€” Current State
The category-wise brand management feature is **implemented and verified** across Database, Admin, Seller Hub, and Customer Catalog Listing:
- **Database:** `brand_category` pivot table, `brands.description`, and `brand_requests` table are migrated (Batch 20).
- **Admin:** Dedicated Brand Management (`/admin/brands`), Brand Requests moderation (`/admin/brand-requests`), and dynamic brand dropdowns on product create/edit forms.
- **Seller Hub:** Category-scoped `#productBrandSelect` dropdown (populated via `/seller/categories/{category}/brands`), strict `Brand::isValidForCategory()` validation in `SellerProductController::persist()`, and My Brand Requests panel + modal (`/seller/brand-requests`).
- **Customer Catalog Listing:** `ProductListingController` derives sidebar brands from the active category branch's eligible published products.

## 3. Key Files & Responsibilities
- **Migrations:**
  - `database/migrations/2026_11_27_000001_add_description_to_brands_and_create_brand_category_table.php`
  - `database/migrations/2026_11_27_000002_create_brand_requests_table.php`
- **Models:** `app/Models/Brand.php`, `app/Models/Category.php`, `app/Models/BrandRequest.php`, `app/Models/Product.php`, `app/Models/User.php`
- **Admin Controllers:** `app/Http/Controllers/Admin/BrandController.php`, `BrandRequestController.php`, `ProductController.php`, `CatalogController.php`
- **Seller Controllers & Services:** `app/Http/Controllers/Seller/SellerBrandRequestController.php`, `SellerCatalogController.php`, `SellerProductController.php`, `SellerController.php`, `app/Services/SellerProductService.php`
- **Customer Controller:** `app/Http/Controllers/ProductListingController.php`
- **Routes:** `routes/web.php`
- **Views & JS:** `resources/views/layouts/admin.blade.php`, `resources/views/admin/brands/index.blade.php`, `resources/views/admin/brand-requests/index.blade.php`, `resources/views/admin/products/create.blade.php`, `resources/views/admin/products/edit.blade.php`, `resources/views/admin/products/partials/brand-category-script.blade.php`, `resources/views/admin/catalog/index.blade.php`, `resources/views/seller/index.blade.php`, `public/js/cchub/seller_page.js`, `resources/views/catalog/listing.blade.php`, `public/js/cchub/ch-product-list.js`

## 4. Constraints & Safety Rules
- Never run `migrate:fresh`, `migrate:reset`, or `db:wipe`.
- File uploads go directly to `public/uploads/` (`uploads/brands/`, `uploads/brand-requests/`) using GD (`ImageResizer`), compatible with shared hosting/cPanel.
- Check `AI_DOCUMENTATION/IMPLEMENTATION_PROGRESS.md` and `AI_DOCUMENTATION/CATEGORY_WISE_BRAND_MANAGEMENT.md` for full details.

## 5. Guest-to-User Cart Merging — Current State
Implemented and tested (2026-11-30). Migration Batch 21 executed.

### Key Files
| File | Purpose |
|------|---------|
| database/migrations/2026_11_30_000001_add_mode_to_cart_items_table.php | Adds mode column, updates unique index on cart_items |
| pp/Services/CartMergeService.php | mergeSessionToUser(User) — transactional guest→DB cart merge |
| pp/Providers/AppServiceProvider.php | Login + Logout event listeners for web guard |
| pp/Http/Controllers/CartController.php | Session key format updated to "{variantId}:{mode}" |
| pp/Models/CartItem.php | mode added to \ |
| 	ests/Unit/GuestCartMergeTest.php | 3 Pest tests, 24 assertions — all passed |

### Architecture Notes
- **Guest cart:** session('cart') array keyed by "{variantId}:{mode}" (e.g. "12:retail", "12:wholesale")
- **Auth cart:** cart_items DB rows with user_id, ariant_id, mode, qty
- **Merge trigger:** Laravel Login event (fired by Auth::login() in RegisterController::login(), store(), erifyOtp())
- **Logout cleanup:** Laravel Logout event clears session('cart') and session('buy_now_item')
- **Idempotent:** If session cart is empty (or already merged), mergeSessionToUser() returns 0 — safe on page refresh
- **Test environment:** Must use MySQL (DB_CONNECTION=mysql DB_DATABASE=ibncc); SQLite in-memory does not support fulltext indexes used in product migrations