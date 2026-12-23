<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\UserController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\BlockedDateController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PRFController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PickupController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/
// Route::get('/', function () {
//     return view('login');
// })->name('login');

Auth::routes();

// Redirect root based on authentication and user department
Route::get('/', function () {
    if (auth()->check()) {
        $user = auth()->user();

        // Medical Affairs and Business Development users go to new order page
        if ($user->department === 'Medical Affairs' || $user->department === 'Business Development') {
            return redirect('/neworder');
        }

        // All other users go to calendar/dashboard
        return redirect('/calendar');
    }
    return redirect('/login');
});

// Protected routes that require authentication
Route::middleware(['auth'])->group(function () {
    // User management routes
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    // Additional explicit user routes for form handling
    Route::post('/users/{user}/update', [UserController::class, 'update'])->name('users.update.post');
    Route::post('/users/{user}/delete', [UserController::class, 'destroy'])->name('users.delete.post');

    // Customer routes
    // Open to every authenticated user: staff look up a customer to see what
    // orders have been sent to them, and add new customers the same way they
    // already can from the New Order form.
    // Exception: users (not admins) in a pickup-only department (Genomics)
    // have no Customer page. See User::canAccessCustomers().
    //
    // Delete stays admin-only. orders.customer_id is ON DELETE CASCADE, so
    // removing a customer also removes every order attached to them, with no
    // undo. That is not something to expose on a page everyone can reach.
    Route::middleware('department.permission:customers')->group(function () {
        Route::resource('customers', CustomerController::class)->except(['destroy']);
        Route::delete('customers/{customer}', [CustomerController::class, 'destroy'])
            ->name('customers.destroy')
            ->middleware('role:admin');
    });

    // Product routes. Gated at the route so the URL itself is closed, not just
    // the sidebar link — superadmin passes through 'role:admin' automatically.
    // Only the four actions the Product Management page uses. index(), store(),
    // update() and destroy() all have working views; create/show/edit did not,
    // so they were removed with the dead code cleanup.
    Route::resource('products', ProductController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->middleware('role:admin');

    // Order routes
    // Every order page and action sits in this group. Pickup-only departments
    // (Genomics) are refused here, whatever their role. See User::canAccessOrders().
    Route::middleware('department.permission:orders')->group(function () {
        // Order pages live on their own routes (/orderhistory, /orderdetails, /neworder).
        // Only the two resource actions still wired to a form are kept: store() for
        // the legacy Create Order modal in Order History, destroy() for Delete Order.
        // Paths avoid /orders and /orders/{id}: a GET to those returned a 405
        // "method not allowed" debug page instead of a plain 404.
        Route::post('/orders/store', [OrderController::class, 'store'])->name('orders.store');
        // Superadmin only. Hiding the button is not enough: without this check any
        // user with order access could delete an order by sending the request.
        Route::delete('/orders/{order}/delete', [OrderController::class, 'destroy'])->name('orders.destroy')->middleware('role:superadmin');
        Route::post('/orders/{order}/batch', [OrderController::class, 'updateBatch'])->name('orders.batch');
        Route::post('/orders/{order}/delivery', [OrderController::class, 'updateDelivery'])->name('orders.delivery')->middleware('department.permission:mark-delivered');
        Route::get('/orders/{order}/batch/edit', [OrderController::class, 'editBatchInfo'])->name('orders.batch.edit');
        Route::post('/orders/{order}/batch/update', [OrderController::class, 'updateBatchInfo'])->name('orders.batch.update');
        Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.update.status');

        // Additional route with middleware for marking orders as ready
        Route::patch('/orders/{order}/mark-ready', [OrderController::class, 'markReady'])->name('orders.mark.ready')->middleware('department.permission:mark-ready');

        // New route for updating individual product ready status
        Route::patch('/orders/{order}/products/{product}/ready', [OrderController::class, 'updateProductReadyStatus'])->name('orders.product.ready');

        // Legacy routes - keeping them for backward compatibility
        Route::get('/neworder', [OrderController::class, 'newOrder'])->name('neworder')->middleware('department.permission:view-new-order');
        Route::post('/neworder', [OrderController::class, 'storeNewOrder'])->name('neworder.store')->middleware('department.permission:view-new-order');

        // Customer API route for AJAX
        // Removed: /api/customers/{id} returned a full customer record as raw JSON
        // with no role check. No caller existed anywhere in the codebase, so it was
        // dead from an unfinished feature. Restore from git history if something
        // outside the repo turns out to need it.

        Route::get('/orderhistory', [OrderController::class, 'history'])->name('orderhistory');
        Route::get('/orderdetails/{order}', [OrderController::class, 'orderDetails'])->name('orderdetails');

        // PRF routes - for displaying and printing PRF forms
        Route::get('/orders/{order}/prf', [PRFController::class, 'show'])->name('orders.prf');
        Route::get('/orders/{order}/prf/print', [PRFController::class, 'print'])->name('orders.prf.print');

        // Bulk PRF - every delivered order in a period on one printable page.
        // Finance and superadmin only, checked in PRFController.
        Route::get('/orderhistory/prf-bulk', [PRFController::class, 'bulk'])->name('orders.prf.bulk');
        Route::get('/orderhistory/prf-bulk/summary', [PRFController::class, 'bulkSummary'])->name('orders.prf.bulk.summary');

        // COA routes. A COA belongs to an order LINE (order_product.id), not
        // to a product: the same product can be on one order more than once,
        // for different patients, and each line has its own certificate.
        Route::get('/orders/{order}/coa/line/{line}', [OrderController::class, 'showCOA'])->whereNumber('line')->name('orders.coa');
        Route::get('/orders/{order}/coa/line/{line}/edit', [OrderController::class, 'editCOA'])->whereNumber('line')->name('orders.coa.edit');
        // Save = Submit: fills in the COA and locks it.
        Route::post('/orders/{order}/coa/line/{line}/save', [OrderController::class, 'saveCOA'])->whereNumber('line')->name('orders.coa.save');

        // Template selection + morphology image upload
        Route::post('/orders/{order}/coa/line/{line}/template', [OrderController::class, 'chooseCoaTemplate'])->whereNumber('line')->name('orders.coa.template');
        Route::post('/orders/{order}/coa/line/{line}/morphology', [OrderController::class, 'uploadCoaMorphology'])->whereNumber('line')->name('orders.coa.morphology');

        // Submitted COAs are locked. QC asks to edit; the COA approver (QC HOD)
        // or a superadmin approves (unlocks the COA) or rejects.
        Route::post('/orders/{order}/coa/line/{line}/edit-request', [OrderController::class, 'requestCoaEdit'])->whereNumber('line')->name('orders.coa.edit-request');
        Route::post('/orders/{order}/coa/line/{line}/edit-request/{coaEditRequest}/approve', [OrderController::class, 'approveCoaEdit'])->whereNumber('line')->name('orders.coa.edit-request.approve');
        Route::post('/orders/{order}/coa/line/{line}/edit-request/{coaEditRequest}/reject', [OrderController::class, 'rejectCoaEdit'])->whereNumber('line')->name('orders.coa.edit-request.reject');

        // The COA approver (QC HOD) unlocks a submitted COA without a request:
        // Return to QC (the submitter is emailed) or Reopen (she corrects it).
        Route::post('/orders/{order}/coa/line/{line}/unlock', [OrderController::class, 'unlockCoa'])->whereNumber('line')->name('orders.coa.unlock');

        // COA supplied by QC as a file: products that have no generated
        // template, and lines the HOD switched to an uploaded COA.
        Route::post('/orders/{order}/coa/line/{line}/document', [OrderController::class, 'uploadCoaDocument'])->whereNumber('line')->name('orders.coa.document');
        Route::post('/orders/{order}/coa/line/{line}/document/return', [OrderController::class, 'returnCoaDocument'])->whereNumber('line')->name('orders.coa.document.return');
        Route::post('/orders/{order}/coa/line/{line}/upload-mode', [OrderController::class, 'setCoaUploadMode'])->whereNumber('line')->name('orders.coa.upload-mode');

        // Old product-based COA link (edit request emails sent before the
        // per-line change). Opens the product's first line on the order.
        Route::get('/orders/{order}/coa/{product}', [OrderController::class, 'legacyCoaLink'])->whereNumber('product')->name('orders.coa.legacy');

        Route::post('order-batch-update/{id}', [OrderController::class, 'updateBatch'])->name('orders.update.batch');

        Route::post('/orders/{order}/upload-photo', [OrderController::class, 'uploadOrderPhoto'])->name('orders.upload.photo');

        Route::delete('/orders/{order}/delete-photo', [OrderController::class, 'deleteOrderPhoto'])->name('orders.delete.photo');

        Route::delete('/orders/{order}/delete-photo/{filename}', [OrderController::class, 'deleteSpecificOrderPhoto'])->name('orders.delete.specific.photo');

        // Delivery Photo Routes
        Route::post('/orders/{order}/upload-delivery-photo', [OrderController::class, 'uploadDeliveryPhoto'])->name('orders.upload.delivery-photo');
        Route::delete('/orders/{order}/delete-delivery-photo/{filename}', [OrderController::class, 'deleteDeliveryPhoto'])->name('orders.delete.delivery-photo');

        Route::get('/orders/{order}/mark-ready-link', [OrderController::class, 'markReadyLink'])->name('orders.mark.ready.link');

        // Order delivery date/time update route
        Route::patch('/orders/{id}/delivery-datetime', [OrderController::class, 'updateDeliveryDateTime'])->name('orders.delivery.datetime.update');

        // Order signature route
        Route::post('/orders/{order}/signature', [OrderController::class, 'saveSignature'])->name('orders.signature');
    });

    // Pickup routes - any authenticated user can request a pickup.
    // History and details are scoped in PickupController (MA/BD see own only).
    Route::get('/newpickup', [PickupController::class, 'create'])->name('pickups.create');
    Route::post('/newpickup', [PickupController::class, 'store'])->name('pickups.store');
    Route::get('/pickuphistory', [PickupController::class, 'index'])->name('pickups.index');
    Route::get('/pickupdetails/{pickup}', [PickupController::class, 'show'])->name('pickups.show');
    Route::post('/pickupdetails/{pickup}/on-the-way', [PickupController::class, 'markOnTheWay'])->name('pickups.onTheWay');
    Route::post('/pickupdetails/{pickup}/picked-up', [PickupController::class, 'markPickedUp'])->name('pickups.pickedUp');
    Route::post('/pickupdetails/{pickup}/received', [PickupController::class, 'markReceived'])->name('pickups.received');
    Route::post('/pickupdetails/{pickup}/cancel', [PickupController::class, 'cancel'])->name('pickups.cancel');

    Route::get('/calendar', [HomeController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/verify-password', [HomeController::class, 'verifyPassword'])->name('dashboard.verify.password');
    Route::post('/dashboard/lock', [HomeController::class, 'lockDashboard'])->name('dashboard.lock');

    // Profile Routes
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Blocked Dates Management Routes
    // BlockedDateController also limits these to admin/superadmin. The route
    // middleware adds the pickup-only department rule (Genomics admins).
    Route::middleware('department.permission:blocked-dates')->group(function () {
        Route::get('/settings/blocked-dates', [BlockedDateController::class, 'index'])->name('blocked-dates.index');
        Route::post('/settings/blocked-dates', [BlockedDateController::class, 'store'])->name('blocked-dates.store');
        Route::put('/settings/blocked-dates/{blockedDate}', [BlockedDateController::class, 'update'])->name('blocked-dates.update');
        Route::patch('/settings/blocked-dates/{blockedDate}/toggle', [BlockedDateController::class, 'toggle'])->name('blocked-dates.toggle');
        Route::delete('/settings/blocked-dates/{blockedDate}', [BlockedDateController::class, 'destroy'])->name('blocked-dates.destroy');
    });

    // API route for getting blocked dates (accessible to all authenticated users)
    Route::get('/api/blocked-dates', [BlockedDateController::class, 'api'])->name('blocked-dates.api');

    // Activity Logs - Superadmin only
    Route::middleware('role:superadmin')->group(function () {
    Route::get('/settings/logs', [\App\Http\Controllers\ActivityLogController::class, 'index'])->name('logs.index');
    Route::get('/settings/logs/{activityLog}', [\App\Http\Controllers\ActivityLogController::class, 'show'])->name('logs.show');

    });
});