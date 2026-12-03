# Pending Tasks â€” Trading Module

The following tasks are required to bring the Trading module to 100% completion:

---

## High Priority (Core E-Commerce Gaps)

### 1. Buyer Shopping Cart Implementation
- [x] Create `CartController` with actions:
  - `index`: View current cart items for authenticated user and guest session.
  - `add`: Add product/variant to cart with quantity validation (retail MOQ = 1, wholesale MOQ = `min_order_qty`).
  - `update`: Update quantity of existing cart item with dynamic wholesale tier recalculation.
  - `remove`: Remove item from cart.
  - `count`: Return active cart item count for header badge.
  - `buyNow`: Direct Buy Now checkout flow without disturbing cart.
- [x] Convert `public/cart.html` to Blade: `resources/views/cart/index.blade.php`.
- [x] Wire up "Add to Cart" and "Buy Now" client hooks in `resources/views/catalog/details.blade.php`.
- [x] Wire up cart button on product cards in `resources/views/catalog/listing.blade.php`.
- [x] Update header cart badge across layouts to reflect live database count.

### 2. Buyer Checkout & Order Placement
- [x] Create `CheckoutController`:
  - Checkout form: delivery address selection, pre-filling saved addresses, buyer note.
  - Order creation transaction:
    - Validate variant stock against cart quantity.
    - Decrement stock and audit in `stock_movements`.
    - Create parent `orders` record.
    - Snapshot and partition items into `order_items` with appropriate `seller_id`.
    - Clear ordered items from `cart_items` / session.
- [x] Create Checkout view: `resources/views/cart/checkout.blade.php` using design from `public/payment.html`.
- [x] Order confirmation / success view: `resources/views/cart/success.blade.php`.

### 3. Buyer Order History & Tracking
- [ ] Add buyer orders view (`resources/views/trading/orders.blade.php` and `resources/views/trading/order_details.blade.php` using design from `public/order-details.html`).
- [ ] Allow buyers to view item fulfillment status (`placed`, `contacted`, `confirmed`, `shipped`, `delivered`, `cancelled`).
- [ ] Display seller contact details so buyer can connect with seller directly.

---

## Medium Priority (Experience & Discovery)

### 4. Dynamic Trading Homepage (`/trading`)
- [ ] Replace static HTML placeholder cards in `resources/views/trading.blade.php`:
  - Dynamically load top Trading categories with product counts.
  - Dynamically display featured wholesale deals / commodity offers (`is_featured = 1`).
  - Dynamically display trending retail marketplace items.
  - Ensure all category and card links point to active route URLs rather than hash anchors (`#grains`, etc.).

### 5. Buyer Wishlist Functionality
- [ ] Create `WishlistController` with toggle action (`/wishlist/toggle/{product}`).
- [ ] Convert `public/wish-list.html` and `public/trading_wishlist.html` to `resources/views/trading/wishlist.blade.php`.
- [ ] Connect heart icons across product listing and product details to wishlist endpoint.

### 6. Product Ratings & Reviews
- [ ] Add review submission endpoint (`POST /products/{product}/review`) verifying buyer purchase.
- [ ] Display approved reviews and average star rating on `catalog/details.blade.php`.

---

## Low Priority / Administrative

### 7. Admin Product Moderation UI
- [ ] Create admin interface for reviewing pending products (`admin.products.index`).
- [ ] Implement Approve / Reject actions with rejection reason notes.

### 8. Bug Fixes & Code Cleanup
- [ ] Fix `@extends('admin.layouts.app')` in `resources/views/admin/catalog/index.blade.php` to `@extends('layouts.admin')`.
- [x] Clean up duplicate route registrations in `routes/web.php`.
- [ ] Add missing Trading inverse relationships on `App\Models\User` (`products()`, `cartItems()`, `orders()`, `orderItems()`, `wishlists()`).
- [ ] Fix typo in route URI `/trading/my_accout_details`.

---

## 9. Guest-to-User Cart Merging
- [x] Migration: 2026_11_30_000001_add_mode_to_cart_items_table.php (Executed, Batch 21) — adds mode column and updates unique index on cart_items.
- [x] Created App\Services\CartMergeService (mergeSessionToUser(User)): transactional merge, quantity combining, wholesale MOQ/stock limits, inactive product skipping.
- [x] App\Providers\AppServiceProvider — Login event listener (merge) + Logout event listener (clear session cart) for web guard.
- [x] CartController + CartItem — session keyed by {variantId}:{mode}, mode persisted in DB.
- [x] Tests: 	ests/Unit/GuestCartMergeTest.php — **3 passed, 24 assertions**.

---

## 10. Guest Email OTP Verification & Guest-to-Member Order Linking
- [x] Migration 2026_11_30_000002_make_buyer_id_nullable_on_orders_table.php (nullable uyer_id, [buyer_id, buyer_email] index).
- [x] GuestEmailOtpService + CheckoutController OTP endpoints & server-side enforcement.
- [x] OrderLinkingService + integration in RegisterController, ProfileVerifyController, MyAccountController, and AppServiceProvider.
- [x] Guest OTP modal & JS in esources/views/cart/checkout.blade.php.
- [x] Automated Pest tests (	ests/Unit/GuestCheckoutOtpAndOrderLinkingTest.php) — **4 passed** (7 total with GuestCartMergeTest, 61 assertions).

---

## 11. Admin Category Inline Attribute Creation & Searchable Dropdowns
- [x] Case-insensitive duplicate attribute name validation in CatalogController::saveAttribute().
- [x] + New Attribute button & #quickAttrModal in esources/views/admin/catalog/index.blade.php.
- [x] Global Select2 helper (initAdminSearchableSelect, efreshAdminSearchableSelect) in esources/views/layouts/admin.blade.php.
- [x] Searchable dropdowns applied across Catalog, Products, and Brands admin views (partials/brand-category-script.blade.php updated).
- [x] Automated Pest tests (	ests/Unit/AdminCatalogAttributeAndSearchableSelectTest.php) — **2 passed (22 assertions)**.

---

## 12. Admin Product Multi-Image & Colour-Grouped Variant Images
- [x] ProductImageService & ProductVariant primary-first resolution.
- [x] Admin\ProductController (create, store, edit, update) multi-image, colour-gallery, and individual removal support.
- [x] Reusable image-gallery-script.blade.php & ariant-color-galleries-script.blade.php integrated into dmin/products/create.blade.php and edit.blade.php.
- [x] Automated Pest test (	ests/Unit/AdminProductMultiImageAndVariantGalleryTest.php) — **1 passed (23 assertions)**.

---

## 13. Unified Admin Product Create & Edit
- [x] AdminProductFormService + categoryAttributes & quickColor endpoints.
- [x] pricing_mode (common vs ariant) across retail, wholesale, and both in create.blade.php & edit.blade.php.
- [x] Dynamic Category-Specific Attributes & Quick Add New Colour modal.
- [x] Automated Pest tests (AdminProductUnifiedFormTest + AdminProductMultiImageAndVariantGalleryTest) — **3 passed (49 assertions)**.
