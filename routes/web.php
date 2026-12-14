<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminFarmController;
use App\Http\Controllers\AdminEventController;
use App\Http\Controllers\AdminExpenceController;
use App\Http\Controllers\AdminNoteController;
use App\Http\Controllers\AdminPaymentController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
 */

Route::get('/', function () {
    return response()
        ->view('auth.login')
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
        ->header('Pragma', 'no-cache')
        ->header('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
})->name('admin.login');

Route::get('/csrf-token', function () {
    return response()
        ->json(['token' => csrf_token()])
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
        ->header('Pragma', 'no-cache')
        ->header('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
})->name('csrf.token');

//  for admin registration below comment uncomment karvi and above auth.login ne comment karvi
// Route::get('/', function () {
//     return view('welcome');
// });
// Auth::routes();


// Route::get('/logout', 'Auth\LoginController@logout');
Route::post('/login', [AdminController::class, 'login'])->name('login');
Route::get('/logout', [AdminController::class, 'logout'])->name('logout');

Route::get('storage/expences/{filename}', function ($filename) {
    abort_unless(Storage::disk('public')->exists('expences/' . $filename), 404);

    return response()->file(Storage::disk('public')->path('expences/' . $filename));
});

Route::group(['middleware' => ['auth', 'usersession']], function () {

    // Route::get('/admin/dashboard', [AdminController::class, 'dashboard'])->name('admin');
    Route::get('/admin/dashboard', [AdminEventController::class, 'index'])->name('admin.dashboard');
    Route::get('admin/expences', [AdminExpenceController::class, 'index'])->name('admin.expences.index');
    Route::get('admin/expences/create', [AdminExpenceController::class, 'create'])->name('admin.expences.create');
    Route::post('admin/expences', [AdminExpenceController::class, 'store'])->name('admin.expences.store');
    Route::get('admin/expences/{expence}/edit', [AdminExpenceController::class, 'edit'])->name('admin.expences.edit');
    Route::put('admin/expences/{expence}', [AdminExpenceController::class, 'update'])->name('admin.expences.update');
    Route::delete('admin/expences/{expence}', [AdminExpenceController::class, 'destroy'])->name('admin.expences.destroy');
    Route::delete('admin/expence-images/{image}', [AdminExpenceController::class, 'destroyImage'])->name('admin.expences.images.destroy');

    Route::get('admin/payments', [AdminPaymentController::class, 'index'])->name('admin.payments.index');
    Route::get('admin/payments/{event}', [AdminPaymentController::class, 'show'])->name('admin.payments.show');
    Route::put('admin/payments/{event}/total', [AdminPaymentController::class, 'updateTotal'])->name('admin.payments.total.update');
    Route::put('admin/payments/{event}/status', [AdminPaymentController::class, 'updateStatus'])->name('admin.payments.status.update');
    Route::post('admin/payments/{event}', [AdminPaymentController::class, 'store'])->name('admin.payments.store');
    Route::put('admin/payments/{event}/{payment}', [AdminPaymentController::class, 'update'])->name('admin.payments.update');
    Route::delete('admin/payments/{event}/{payment}', [AdminPaymentController::class, 'destroy'])->name('admin.payments.destroy');

    Route::get('admin/notes', [AdminNoteController::class, 'index'])->name('admin.notes.index');
    Route::post('admin/notes', [AdminNoteController::class, 'store'])->name('admin.notes.store');
    Route::put('admin/notes/{note}', [AdminNoteController::class, 'update'])->name('admin.notes.update');
    Route::delete('admin/notes/{note}', [AdminNoteController::class, 'destroy'])->name('admin.notes.destroy');

    Route::get('/profile/{id}', [AdminController::class, 'profiledit'])->name('profile.edit');
    Route::post('/profile/update', [AdminController::class, 'profileUpdate'])->name('profile.update');

    Route::post('admin/event/store', [AdminEventController::class, 'store'])->name('event.store');
    Route::match(['POST', 'PUT'], 'admin/event/update/{event}', [AdminEventController::class, 'update'])->name('event.update');
    Route::match(['POST', 'DELETE'], 'admin/event/delete/{event}', [AdminEventController::class, 'destroy'])->name('event.destroy');
    Route::get("admin/booked", [AdminEventController::class, 'bookedIndex'])->name('admin.booked.index');
    Route::post("admin/event/booked", [AdminEventController::class, 'bookedEvent'])->name('admin.booked.event');
    Route::get('admin/event/delete/{event}', [AdminEventController::class, 'destroyEvent'])->name('admin.event.destroy');

    Route::get('/admin/event/{id}/edit', [AdminEventController::class, 'editEvent'])->name('admin.event.edit');
    Route::match(['POST', 'PUT'], '/admin/event/{id}', [AdminEventController::class, 'updateEvent'])->name('admin.event.update');
});

//Clear Cache facade value:
Route::get('/admin/clear-cache', function () {
    Artisan::call('cache:clear');
    return '<h1>Cache facade value cleared</h1>';
});

//Reoptimized class loader:
Route::get('/admin/optimize', function () {
    Artisan::call('optimize');
    return '<h1>Reoptimized class loader</h1>';
});

//Route cache:
Route::get('/admin/route-cache', function () {
    Artisan::call('route:cache');
    return '<h1>Routes cached</h1>';
});

//Clear Route cache:
Route::get('/admin/route-clear', function () {
    Artisan::call('route:clear');
    return '<h1>Route cache cleared</h1>';
});

//Clear View cache:
Route::get('/admin/view-clear', function () {
    Artisan::call('view:clear');
    return '<h1>View cache cleared</h1>';
});

//Clear Config cache:
Route::get('/admin/config-cache', function () {
    Artisan::call('config:cache');
    return '<h1>Clear Config cleared</h1>';
});
