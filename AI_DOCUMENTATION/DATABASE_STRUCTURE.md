# Database Structure & Schema Reference

The database `ibncc` is managed by Laravel migrations (including the 2026-11-26 and 2026-11-27 additions). All migrations have been executed.

**Live-to-Local Data Synchronization (Executed — 2026-12-03):**
- **Backup created before sync:** `storage/backups/ibncc_local_backup_20261203.sql` (12.45 MB, all 55 local tables).
- **Method:** Live SQL dump (`resources/views/AI_REFERENCE/ibncc_ibncc.sql`) imported into temporary database `ibncc_live_tmp`, compared table-by-table, synchronized into `ibncc` in FK topological order inside a transaction (`INSERT IGNORE` + collision-safe user/profile/address remapping), and `ibncc_live_tmp` dropped after verification.
- **Synced Highlights:** `dioceses` (14 → 48), `foranes` (14 → 328), `parishes` (40 → 1,756), `users` (10 → 15; live users `#8` & `#9` cleanly remapped to `#237` & `#238` along with their profiles/addresses to preserve local test users `#8`/`#9`), `profiles` (3 → 4), `addresses` (3 → 5), `wishlists` (0 → 1). All synced live members set to `approval_status = 'approved'`, `is_active = 1`. Zero orphaned FKs across all hierarchy & user tables. Local Trading/Catalog/Orders/Approval Staff data 100% preserved.

**Recent Parish-Based Member Approval & Password Reset Migrations (Executed — Batch 23–24):**
- `2026_12_03_000001_add_approval_fields_to_users_table.php` — Adds `approval_status` (`enum: pending/approved/rejected`, default `approved`), `is_active` (`boolean`, default `true`), `approved_by`, `approved_at`, `rejected_by`, `rejected_at`, `rejection_reason` to `users`, and ensures the `approver` role exists in `roles`.
- `2026_12_03_000002_create_approver_parish_table.php` — Creates `approver_parish` many-to-many pivot (`approver_id` -> `users.id`, `parish_id` -> `parishes.id`, unique `[approver_id, parish_id]`).
- `2026_12_03_000003_create_member_approval_logs_table.php` — Creates `member_approval_logs` audit log (`user_id`, `actor_id`, `previous_status`, `new_status`, `reason`).
- `2026_12_03_000004_create_password_reset_tokens_table.php` — Creates standard Laravel `password_reset_tokens` (`email` primary, `token`, `created_at`) required by Laravel's built-in password reset broker.

**Recent Category-Wise Brand Management Migrations (Executed — Batch 20):**
- `2026_11_27_000001_add_description_to_brands_and_create_brand_category_table.php` â€” Adds `description` (`text`, nullable) to `brands`, creates `brand_category` pivot table, and backfills existing `products.brand_id` â†’ `products.category_id` pairs.
- `2026_11_27_000002_create_brand_requests_table.php` â€” Creates `brand_requests` table for seller brand submissions and admin moderation.

---

## 1. Core & User Tables
| Table | Description | Primary Key | Key Foreign Keys |
| :--- | :--- | :--- | :--- |
| `users` | User accounts (admin, members, guests). | `id` (bigint) | `role_id` -> `roles.id`<br>`parish_id` -> `parishes.id` |
| `roles` | Access roles (`admin`, `member`, `guest`). | `id` (bigint) | None |
| `addresses` | User addresses (permanent, present). | `id` (bigint) | `user_id` -> `users.id`<br>`country_id`, `state_id`, `district_id` |
| `profiles` | User profile details, occupation, etc. | `id` (bigint) | `user_id` -> `users.id`<br>`job_id` -> `jobs.id` |

---

## 2. Trading Catalog & Taxonomy Tables
| Table | Description | Columns & Constraints |
| :--- | :--- | :--- |
| `categories` | 3-level hierarchical category tree (385 rows). | `id`, `parent_id` (FK -> categories), `name`, `slug` (unique), `path` (indexed, e.g. "1/5/12/"), `depth` (0=root, 1=group, 2=item), `description`, `image`, `meta_title`, `meta_description`, `sort_order`, `is_active`. |
| `brands` | Product brands (28+ rows). | `id`, `name` (unique), `slug` (unique), `logo`, `description` (text, nullable), `is_active`. |
| `brand_category` | Many-to-many pivot between `brands` and `categories`. | `id`, `brand_id` (FK -> `brands.id`, cascade delete), `category_id` (FK -> `categories.id`, cascade delete), `timestamps`. Unique: `[brand_id, category_id]`. Index: `[category_id, brand_id]`. |
| `brand_requests` | Seller requests for new brands per category. | `id`, `seller_id` (FK -> `users.id`, cascade delete), `brand_name` (varchar 120), `category_id` (FK -> `categories.id`, cascade delete), `logo` (nullable), `description` (text, nullable), `status` (enum: `pending`, `approved`, `rejected`, default `pending`), `admin_notes` (text, nullable), `approved_brand_id` (nullable FK -> `brands.id`, nullOnDelete), `reviewed_by` (nullable FK -> `users.id`, nullOnDelete), `reviewed_at` (timestamp, nullable), `timestamps`. Indexes: `[status, created_at]`, `[seller_id, status]`. |
| `units` | Measurement units with conversion factors (11 rows). | `id`, `name` (unique), `short_name`, `type` (`count`, `weight`, `length`, `area`, `volume`, `pack`), `base_unit_id` (FK -> units), `conversion_factor`, `allow_decimal`. |
| `attribute_groups` | Grouping for attributes (4 rows). | `id`, `name`, `slug` (unique), `sort_order`. |
| `attributes` | Specification and variant axis definitions (14 rows). | `id`, `attribute_group_id` (FK -> attribute_groups), `unit_id` (FK -> units), `name`, `slug` (unique), `input_type` (`text`, `textarea`, `number`, `select`, `multiselect`, `boolean`, `color`, `date`), `is_filterable`, `is_searchable`, `is_comparable`, `is_variant_axis`, `is_visible`, `sort_order`. |
| `attribute_options` | Selectable values for attributes (33 rows). | `id`, `attribute_id` (FK -> attributes), `label`, `value`, `color_hex` (for color swatches), `image`, `sort_order`. Unique: `[attribute_id, value]`. |
| `category_attributes` | Attribute inheritance mappings per category (3,232 rows). | `id`, `category_id` (FK -> categories), `attribute_id` (FK -> attributes), `is_required`, `is_filterable`, `is_variant_axis`, `applies_to` (`retail`, `wholesale`, `both`), `sort_order`. Unique: `[category_id, attribute_id]`. |

---

## 3. Product & Inventory Tables
| Table | Description | Columns & Relationships |
| :--- | :--- | :--- |
| `products` | Core product listing. | `id`, `uuid` (unique), `user_id` (FK -> users, the seller), `category_id` (FK -> categories), `brand_id` (FK -> brands), `unit_id` (FK -> units), `stock_unit_id` (FK -> units), `title`, `slug` (unique), `model_no`, `short_description`, `description` (longText), `sale_type` (`retail`, `wholesale`, `both`), `pack_qty`, `min_order_qty`, `max_order_qty`, `track_stock`, `hsn_code`, `tax_rate`, `price_includes_tax`, `offer_text`, `is_featured`, `is_assured`, `rating_avg`, `rating_count`, `status` (`draft`, `pending`, `active`, `rejected`, `inactive`), `rejection_reason`, `published_at`, `meta_title`, `meta_description`, `deleted_at`. |
| `product_variants` | Product SKU variations. | `id`, `product_id` (FK -> products), `sku` (unique), `barcode`, `options` (JSON display cache), `mrp`, `price` (base retail), `cost_price`, `stock`, `reserved_stock`, `low_stock_alert`, `weight`, `length`, `width`, `height`, `is_default`, `is_active`. |
| `product_price_tiers` | Quantity-based wholesale pricing. | `id`, `product_id` (FK -> products), `variant_id` (nullable FK -> product_variants), `price_type` (`retail`, `wholesale`), `min_qty`, `max_qty`, `price`, `variant_key` (Virtual Generated: `IFNULL(variant_id, 0)`). Unique: `[product_id, variant_key, price_type, min_qty]`. |
| `product_images` | Gallery images. | `id`, `product_id` (FK -> products), `variant_id` (nullable FK -> product_variants), `attribute_option_id` (nullable FK -> attribute_options for color gallery sync), `path`, `alt`, `sort_order`, `is_primary`. |
| `product_attribute_values` | Non-variant product specifications. | `id`, `product_id` (FK -> products), `attribute_id` (FK -> attributes), `attribute_option_id` (FK -> attribute_options), `value_text`, `value_number`, `value_bool`, `value_date`. |
| `variant_attribute_values` | Axis choices for each variant. | `id`, `variant_id` (FK -> product_variants), `attribute_id` (FK -> attributes), `attribute_option_id` (FK -> attribute_options). Unique: `[variant_id, attribute_id]`. |
| `product_videos` | Embedded / uploaded videos. | `id`, `product_id` (FK -> products), `url`, `provider` (`youtube`, `vimeo`, `upload`), `sort_order`. |
| `product_documents` | Spec sheets, manuals, certificates. | `id`, `product_id` (FK -> products), `title`, `path`, `sort_order`. |
| `stock_movements` | Stock transaction audit log. | `id`, `variant_id` (FK -> product_variants), `user_id` (FK -> users), `type` (`initial`, `adjustment`, `sale`, `cancel`, `return`), `qty_change`, `qty_after`, `note`, `reference_type`, `reference_id` (morphs). |
| `tags`, `product_tag` | Product tags and pivot. | `tags`: `id`, `name`, `slug`. `product_tag`: `[product_id, tag_id]`. |

---

## 4. Commerce & Order Tables
| Table | Description | Columns & Relationships |
| :--- | :--- | :--- |
| `cart_items` | Active shopping cart items. | `id`, `user_id` (FK -> users), `product_id` (FK -> products), `variant_id` (FK -> product_variants), `mode` (`retail`/`wholesale`, default `retail`), `qty` (decimal:3). Unique: `[user_id, variant_id, mode]`. |
| `orders` | Buyer master orders. | `id`, `order_no` (unique), `buyer_id` (nullable FK -> users; `NULL` for guest orders), `buyer_id + buyer_email` index, `buyer_name`, `buyer_phone`, `buyer_email`, `shipping_address` (JSON snapshot), `buyer_note`, `tax_total`, `total`, `status` (`placed`, `processing`, `completed`, `cancelled`). |
| `order_items` | Multi-seller partitioned order line items. | `id`, `order_id` (FK -> orders), `product_id` (FK -> products), `variant_id` (FK -> product_variants), `seller_id` (FK -> users), `seller_name`, `seller_phone`, `title`, `sku`, `options` (JSON snapshot), `unit_name`, `hsn_code`, `price_type` (`retail`, `wholesale`), `qty`, `unit_price`, `tax_rate`, `tax_amount`, `line_total`, `status` (`placed`, `contacted`, `confirmed`, `shipped`, `delivered`, `cancelled`), `seller_note`, `contacted_at`. |
| `wishlists` | Buyer saved products. | `id`, `user_id` (FK -> users), `product_id` (FK -> products). Unique: `[user_id, product_id]`. |
| `product_reviews` | Product ratings and reviews. | `id`, `product_id` (FK -> products), `user_id` (FK -> users), `rating` (tinyint), `title`, `comment`, `is_verified_purchase`, `status` (`pending`, `approved`, `rejected`). Unique: `[product_id, user_id]`. |

---

## 5. Seeders & Master Data
- `RoleSeeder`: Creates standard roles (`admin`, `member`, `guest`).
- `MarketplaceCatalogSeeder`: Seeds all 385 categories, units, brands, attribute groups, and category attributes.
- `MarketplaceDemoSeeder`: Seeds demo products, variants, price tiers, and stock movements.
- `LookupSeeder`, `WorldGeoSeeder`, `KeralachurchSeeder`: Seeds geographical and ecclesiastical directory data for the Networking module.


> **Product Images Note (2026-12-02):** Admin & Seller both store general gallery (ttribute_option_id = NULL, variant_id = NULL), colour-shared gallery (ttribute_option_id set, ariant_id = NULL), and per-variant (ariant_id set) images in product_images via GD ImageResizer under public/uploads/products/.