<?php
/**
 * RERA Registration Desk routes (extracted lane file, loaded after
 * routes/web.php + employee.php — see public/index.php).
 *
 * Full registration journey tracking per colony: application, document
 * checklist, authority queries, fees, CA/CS assignment, registration
 * sync and compliance filings. Complements rera_projects registry.
 */

// ============================================================
// RERA REGISTRATION DESK
// ============================================================
$router->get('/admin/rera-registrations', 'App\Http\Controllers\Admin\ReraRegistrationController@index');
$router->get('/admin/rera-registrations/create', 'App\Http\Controllers\Admin\ReraRegistrationController@create');
$router->post('/admin/rera-registrations/store', 'App\Http\Controllers\Admin\ReraRegistrationController@store');
$router->get('/admin/rera-registrations/guide', 'App\Http\Controllers\Admin\ReraRegistrationController@guide');
$router->get('/admin/rera-registrations/export', 'App\Http\Controllers\Admin\ReraRegistrationController@export');
$router->get('/admin/rera-registrations/filings', 'App\Http\Controllers\Admin\ReraRegistrationController@filings');
$router->post('/admin/rera-registrations/filings/store', 'App\Http\Controllers\Admin\ReraRegistrationController@storeFiling');
$router->post('/admin/rera-registrations/filings/{id}/filed', 'App\Http\Controllers\Admin\ReraRegistrationController@markFiling');
$router->post('/admin/rera-registrations/filings/{id}/delete', 'App\Http\Controllers\Admin\ReraRegistrationController@deleteFiling');
$router->get('/admin/rera-registrations/{id}', 'App\Http\Controllers\Admin\ReraRegistrationController@show');
$router->post('/admin/rera-registrations/{id}/update', 'App\Http\Controllers\Admin\ReraRegistrationController@updateApplication');
$router->post('/admin/rera-registrations/{id}/register', 'App\Http\Controllers\Admin\ReraRegistrationController@markRegistered');
$router->post('/admin/rera-registrations/{id}/documents/add', 'App\Http\Controllers\Admin\ReraRegistrationController@addDocument');
$router->post('/admin/rera-registrations/{id}/queries/add', 'App\Http\Controllers\Admin\ReraRegistrationController@addQuery');
$router->post('/admin/rera-registrations/documents/{id}/update', 'App\Http\Controllers\Admin\ReraRegistrationController@updateDocument');
$router->post('/admin/rera-registrations/documents/{id}/delete', 'App\Http\Controllers\Admin\ReraRegistrationController@deleteDocument');
$router->get('/admin/rera-registrations/documents/{id}/download', 'App\Http\Controllers\Admin\ReraRegistrationController@downloadDocument');
$router->post('/admin/rera-registrations/queries/{id}/update', 'App\Http\Controllers\Admin\ReraRegistrationController@updateQuery');
$router->post('/admin/rera-registrations/queries/{id}/delete', 'App\Http\Controllers\Admin\ReraRegistrationController@deleteQuery');
