# Asset Management Module

## Updated architecture

This module now supports category-based assets and one common assignment workflow.

### Features
- Asset register with category, purchase, supplier, warranty and status information.
- Asset Categories configuration.
- Vehicle List configuration.
- Assignment Types & Fields configuration.
- Dynamic asset assignment to:
  - Employee (employee ID and name are entered in the assignment form)
  - Vehicle
  - Another Asset (supports parent-child relationships such as Dump Truck → Tyre)
  - Department
  - Location
- Dynamic fields are configured per assignment type and stored in `asset_assignment_types`.
- Field values are stored as JSON in `asset_assignments.field_values`.
- Common return workflow for every assignment target.
- Assignment history, QR code, barcode and public asset tracking.
- Asset cannot be assigned again while it has an active assignment.

## Backend installation

1. Copy/merge `AssetManagement` into `Modules/AssetManagement`.
2. Merge `config/services.php.example` as needed.
3. Run:
   ```bash
   php artisan migrate
   php artisan optimize:clear
   ```
4. Ensure the AssetManagement module API routes are loaded.
5. Import the module navigation configuration from `NAVIGATION.php` into the application's module/menu seed configuration.

The new migration creates `asset_categories` and `asset_assignment_types`, adds `category_id` to assets, and adds generic assignment target and field-value columns to `asset_assignments`.

For an existing installation, take a database backup before running migrations. Existing vehicle assignments remain supported because the legacy `vehicle_id` column is retained and new vehicle assignments also populate it.

## Frontend installation

1. Merge the `asset-management` directory into the existing frontend module location.
2. Register `assetManagementRoutes` in the app router.
3. Ensure the global API client path and layout imports match the host application.
4. Add `VITE_PUBLIC_ASSET_URL` to `.env`:
   ```env
   VITE_PUBLIC_ASSET_URL=https://support.madinamaritime.com
   ```
5. Install the scanner dependency if not already installed:
   ```bash
   npm install @zxing/browser
   ```
6. Run the frontend build and deploy.

## API endpoints

- `GET|POST /api/asset-management/asset-categories`
- `PUT|DELETE /api/asset-management/asset-categories/{id}`
- `GET /api/asset-management/assignment-types`
- `PUT /api/asset-management/assignment-types/{id}`
- `GET|POST /api/asset-management/asset-assignments`
- `GET /api/asset-management/asset-returns`
- `POST /api/asset-management/asset-returns`

Existing asset and vehicle-list endpoints are retained.

## Employee integration note

The uploaded source module did not contain the HRM employee API contract or employee model. To avoid guessing an endpoint or database table, the assignment form currently accepts Employee ID and Employee Name directly. The assignment record keeps the employee ID and name, and can later be connected to the actual HRM employee selector once its API contract is supplied.

## Navigation

`NAVIGATION.php` contains the updated complete Asset Management navigation structure and routes for all pages.
