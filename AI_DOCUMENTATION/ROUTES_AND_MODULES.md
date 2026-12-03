# Routes & Modules Reference

All route names and URIs below are verified against `routes/web.php` and `php artisan route:list`.

## 1. Admin Brand Management Routes
**Middleware:** `['auth:admin', 'role:admin']`, Prefix: `/admin`, Name prefix: `admin.`

| Method | URI | Route Name | Controller Action |
| :--- | :--- | :--- | :--- |
| `GET` | `/admin/brands` | `admin.brands.index` | `Admin\BrandController@index` |
| `POST` | `/admin/brands` | `admin.brands.store` | `Admin\BrandController@store` |
| `PUT` | `/admin/brands/{brand}` | `admin.brands.update` | `Admin\BrandController@update` |
| `PATCH` | `/admin/brands/{brand}/toggle` | `admin.brands.toggle` | `Admin\BrandController@toggleStatus` |
| `DELETE` | `/admin/brands/{brand}` | `admin.brands.destroy` | `Admin\BrandController@destroy` |
| `GET` | `/admin/brands/by-category/{category}` | `admin.brands.by-category` | `Admin\BrandController@byCategory` |

## 2. Admin Brand Request Routes
**Middleware:** `['auth:admin', 'role:admin']`, Prefix: `/admin`, Name prefix: `admin.`

| Method | URI | Route Name | Controller Action |
| :--- | :--- | :--- | :--- |
| `GET` | `/admin/brand-requests` | `admin.brand-requests.index` | `Admin\BrandRequestController@index` |
| `POST` | `/admin/brand-requests/{brandRequest}/approve` | `admin.brand-requests.approve` | `Admin\BrandRequestController@approve` |
| `POST` | `/admin/brand-requests/{brandRequest}/reject` | `admin.brand-requests.reject` | `Admin\BrandRequestController@reject` |

## 3. Seller Hub Brand & Brand Request Routes
**Middleware:** `['auth', 'role:member,admin']`, Prefix: `/seller`, Name prefix: `seller.`

| Method | URI | Route Name | Controller Action |
| :--- | :--- | :--- | :--- |
| `GET` | `/seller/categories/{category}/brands` | `seller.categories.brands` | `Seller\SellerCatalogController@brands` |
| `GET` | `/seller/brand-requests` | `seller.brand-requests.index` | `Seller\SellerBrandRequestController@index` |
| `POST` | `/seller/brand-requests` | `seller.brand-requests.store` | `Seller\SellerBrandRequestController@store` |
| `POST` | `/seller/products` | `seller.products.store` | `Seller\SellerProductController@store` |
| `PUT` | `/seller/products/{uuid}` | `seller.products.update` | `Seller\SellerProductController@update` |

## 4. Customer Catalog Listing Routes
**Public web routes:**

| Method | URI | Route Name | Controller Action |
| :--- | :--- | :--- | :--- |
| `GET` | `/products` | `catalog.retail` (if named) | `ProductListingController@retail` |
| `GET` | `/products/{slug}` | `catalog.retail.show` (if named) | `ProductListingController@showRetail` |
| `GET` | `/trading/products` | `catalog.trading` (if named) | `ProductListingController@trading` |
| `GET` | `/trading/products/{slug}` | `catalog.trading.show` (if named) | `ProductListingController@showTrading` |
