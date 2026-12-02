# Asset Management Module Update

## What changed
- Removed Asset Type feature and `asset_type_id` dependency.
- Removed employee assignment. Assets are assigned to vehicles only.
- Added per-asset public tracking token.
- Barcode and QR Code now encode `https://support.madinameritime.com/asset-tracking/{token}`.
- Added public tracking API: `GET /api/asset-tracking/{token}`.
- Added asset history timeline data for purchase, assignment and return.
- Added protected frontend scanner route: `/asset-management/qr-code-barcode`.
- Added public frontend route: `/asset-tracking/:token`.

## Backend setup
1. Copy this module into `Modules/AssetManagement` (or merge files into the existing module).
2. Merge the `asset_tracking` entry from `config/services.php.example` into the application's `config/services.php`.
3. Add to backend `.env`:
   `ASSET_TRACKING_FRONTEND_URL=https://support.madinameritime.com`
4. Run:
   `php artisan migrate`
   `php artisan optimize:clear`
5. Ensure the `AssetManagement` module routes are loaded and public API route is not inside auth middleware.

## Frontend setup
1. Merge the `asset-management` directory into the existing frontend module location.
2. Add to frontend `.env`:
   `VITE_PUBLIC_ASSET_URL=https://support.madinameritime.com`
3. Register/export `assetManagementRoutes` in the app router if it is not already registered.
4. Run `npm run build` and deploy to `support.madinameritime.com`.

## Scanner
The scanner uses the browser's native `BarcodeDetector` API and `getUserMedia`, so it needs HTTPS and browser support. Latest Chrome on Android is recommended. Manual URL entry is available if camera scanning is unsupported.

## Existing database
The included upgrade migration removes `assets.asset_type_id` and `asset_assignments.employee_id` when present. Back up the database before migrating. It does not delete the `asset_types` table/data; the module no longer uses it.

## Sidebar menu integration
The supplied frontend module archive does not include the application's global `side-nav` component/menu configuration. Add a menu item labelled **QR Code / Barcode** with route:
`/asset-management/qr-code-barcode`
and register `assetManagementRoutes` in the app router.
