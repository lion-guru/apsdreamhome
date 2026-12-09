<?php
/**
 * Land-lane routes (Session 258, extracted S291 to de-tangle routes/web.php).
 *
 * Plot–Gata–Kisan Link Desk: joins plots.gata_number <-> land_parcels.khasra_no
 * <-> farmer_land_holdings <-> land_deals. Zero new tables. Loaded AFTER
 * routes/web.php (see public/index.php); paths are unique so order is free.
 *
 * Idempotent by construction: pure additive registrations, no overrides.
 */

// ============================================================
// PLOT-GATA-KISAN LINK DESK (reuses land stack, no new tables)
// ============================================================
$router->get('/admin/land-plot-link', 'App\\Http\\Controllers\\Admin\\FarmerAcquisitionController@plotGataLink');
$router->post('/admin/land-plot-link/owner', 'App\\Http\\Controllers\\Admin\\FarmerAcquisitionController@updateParcelOwner');
$router->post('/admin/land-plot-link/link-plot', 'App\\Http\\Controllers\\Admin\\FarmerAcquisitionController@linkPlotParcel');

// ============================================================
// BHULEKH FETCH DESK (2026-12-05) — gata cache + fetch queue on the
// same FarmerAcquisition desk lane. Candidates = sequence neighbours,
// NOT mapped neighbours; nothing here is verified until operator checks.
// ============================================================
$router->get('/admin/bhulekh', 'App\\Http\\Controllers\\Admin\\FarmerAcquisitionController@bhulekhDesk');
$router->post('/admin/bhulekh/seed', 'App\\Http\\Controllers\\Admin\\FarmerAcquisitionController@bhulekhSeed');
$router->post('/admin/bhulekh/queue', 'App\\Http\\Controllers\\Admin\\FarmerAcquisitionController@bhulekhQueue');
$router->post('/admin/bhulekh/update', 'App\\Http\\Controllers\\Admin\\FarmerAcquisitionController@bhulekhUpdate');
$router->post('/admin/bhulekh/verify', 'App\\Http\\Controllers\\Admin\\FarmerAcquisitionController@bhulekhVerify');
$router->post('/admin/bhulekh/link', 'App\\Http\\Controllers\\Admin\\FarmerAcquisitionController@bhulekhLink');
$router->post('/admin/bhulekh/upload', 'App\\Http\\Controllers\\Admin\\FarmerAcquisitionController@bhulekhUpload');

// ============================================================
// LAND DOCUMENT INTAKE DESK (Phase 1, 2026-12-09) — upload ->
// draft JSON -> cross-check -> Approve & Apply (pending/parsed only).
// ============================================================
$router->get('/admin/land-intake', 'App\\Http\\Controllers\\Admin\\LandIntakeController@desk');
$router->post('/admin/land-intake/upload', 'App\\Http\\Controllers\\Admin\\LandIntakeController@upload');
$router->get('/admin/land-intake/{id}', 'App\\Http\\Controllers\\Admin\\LandIntakeController@show');
$router->post('/admin/land-intake/{id}/draft', 'App\\Http\\Controllers\\Admin\\LandIntakeController@saveDraft');
$router->post('/admin/land-intake/{id}/apply', 'App\\Http\\Controllers\\Admin\\LandIntakeController@apply');
