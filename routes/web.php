<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ControllerName;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminBillingController;
use App\Http\Controllers\AdminProductController;
use App\Http\Controllers\AnadminController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\WineProductController;
use App\Http\Controllers\HogProductController;
use App\Http\Controllers\CartNavController;
use App\Http\Controllers\IncubationAdminController;
use App\Http\Controllers\FeedingHistoryController;
use App\Http\Controllers\AdminPublicController;
use App\Http\Controllers\ProfileController;
use App\Models\DuckProducts;
use App\Models\WineProduct;

Route::get('/', function () {
    // Public landing page: show the same real products as customer home (no auth required)
    $duckProducts = DuckProducts::orderBy('created_at', 'desc')->get();
    $wineProducts = WineProduct::orderBy('created_at', 'desc')->get();

    $products = collect();

    foreach ($duckProducts as $p) {
        $name = $p->product_name ?? '';
        $type = 'duck';
        if (stripos($name, 'egg') !== false) {
            $type = 'egg';
        } elseif (stripos($name, 'wine') !== false) {
            $type = 'wine';
        }
        $products->push((object) [
            'type' => $type,
            'product' => $p,
        ]);
    }

    foreach ($wineProducts as $p) {
        $products->push((object) [
            'type' => 'wine',
            'product' => $p,
        ]);
    }

    $products = $products->sortByDesc(function ($item) {
        $createdAt = $item->product->created_at ?? null;
        return $createdAt ? $createdAt->getTimestamp() : 0;
    })->values();

    return view('welcome', [
        'products' => $products,
    ]);
});

Route::get("/login", [AuthController::class, "login"])->name('login');
Route::post("/login", [AuthController::class, "loginPost"])->name("login.post");
Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google.redirect');
Route::get('/auth/google-OAuth', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
Route::get('/auth/facebook', [AuthController::class, 'redirectToFacebook'])->name('auth.facebook.redirect');
Route::get('/auth/facebook-OAuth', [AuthController::class, 'handleFacebookCallback'])->name('auth.facebook.callback');

Route::get('/admin/login', [AdminController::class, 'tologin'])->name('admin.login');
Route::get('/admin/2fa/challenge', [AdminController::class, 'twoFactorChallenge'])->name('admin.2fa.challenge');
Route::post('/admin/2fa/challenge', [AdminController::class, 'verifyTwoFactorChallenge'])->name('admin.2fa.challenge.verify');

Route::get('/admin/register', [AdminController::class, 'toregister'])->name('admin.register');
Route::post('/admin/register', [AnadminController::class, 'registerPost'])->name('admin.register');

Route::get("/register", [AuthController::class, "register"])->name('register');
Route::post("/register", [AuthController::class, "registerPost"])->name("register.post");

//Page Not Found
Route::get("/PageNotFound", [PageController::class, "Page404"])->name("page404");

// Public pages (no login required)
Route::get("/contactUs", [ControllerName::class, "contactUs"])->name("contact");
Route::post("contactUs", [ControllerName::class, "contactPost"])->name("contact.post");
Route::get("aboutUs", [ControllerName::class, "aboutUs"])->name("about");
Route::get('/FAQs', [CartNavController::class, 'toFAQ'])->name('question.page');
Route::get('/Privacy-Policy', [CartNavController::class, 'toPrivacy'])->name('privacy-policy.page');
// Public cart add (keeps items in session even for guests)
Route::post('/add-to-cart', [CartController::class, 'addToCart'])->name('cart.add');
Route::post('/wine/add-to-cart', [WineProductController::class, 'addToCart'])->name('cart.add.wine');
// Cart view & session updates (guests see bag; checkout stays behind auth)
Route::get('/cart', [CartController::class, 'viewCart'])->name('cart.view');
Route::patch('/cart/update-quantity', [CartController::class, 'updateQuantity'])->name('cart.update-quantity');
Route::delete('/remove-from-cart', [CartController::class, 'removeFromCart'])->name('cart.remove');
Route::delete('/wine/remove-from-cart', [WineProductController::class, 'removeFromCart'])->name('cart.remove.wine');

//customer routes (login required)
Route::middleware("auth")->group(function(){
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    //product_formation_
    Route::get('/home', [ProductController::class,'index'])->name('home');
    Route::get('/home/incubator', [ProductController::class,'incubator'])->name('home.incubator');
    //new modify
    Route::get('/booking', [BookingController::class, 'index'])->name('booking.index');
    Route::post('/booking', [BookingController::class, 'store'])->name('booking.store');
    Route::get('/booking/confirmation/{reference}', [BookingController::class, 'confirmation'])->name('booking.confirmation');
    Route::get('/booking/status', [BookingController::class, 'status'])->name('booking.status');
    Route::get('/booking/status-json', [BookingController::class, 'statusJson'])->name('booking.status.json');

    Route::get('/home/productformat/{product}', [ProductController::class,'show'])->name('customer.productformat');
    Route::post('/home/productformat/{product}/reviews', [ProductController::class,'storeReview'])->name('customer.product.review.store');
    //Checkout
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
    Route::get('/checkout/track-item/status-json', [CheckoutController::class, 'trackOrdersStatusJson'])->name('checkout.track-status-json');
    Route::get('/checkout/track-item', [CheckoutController::class, 'trackItem'])->name('checkout.track-item');
    Route::get('/checkout/track-item/{billing}', function () {
        return redirect()->route('checkout.track-item');
    })->whereNumber('billing');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::post('/checkout/create-payment-intent', [CheckoutController::class, 'createPaymentIntent'])->name('checkout.create-payment-intent');
    Route::post('/checkout/save-billing', [CheckoutController::class, 'saveBillingToSession'])->name('checkout.save-billing');
    Route::get('/checkout/return', [CheckoutController::class, 'returnFromStripe'])->name('checkout.return');
    Route::get('/checkout/success', [CheckoutController::class, 'success'])->name('checkout.success');

    //new Products Wine
    Route::get('/wineproducts', [WineProductController::class, 'index'])->name('wine.home');
    Route::get('/home/wine/productformat/{product}', [WineProductController::class,'show'])->name('customer.wine.view');
    //new Products Hog
    Route::get('/hogproducts', [HogProductController::class, 'index'])->name('hog.home');

    //cart Navigation
    Route::get('/cart/options/list', [CartNavController::class, 'CartOption'])->name('cart.options.list');
    Route::get('/cart/option/wine', [CartNavController::class, 'toWineCart'])->name('cart.wine.view');
    Route::get('/cart/option/hog', [CartNavController::class, 'toHogCart'])->name('cart.hog.view');

});

//admin routes (session-based)
Route::middleware('admin.session')->group(function(){
    Route::get('/admin/dashboard', [AdminBillingController::class, 'dashboard'])->name('admin.dashboard');
    Route::post('/admin/logout', [AdminController::class, 'logout'])->name('admin.logout'); 
    Route::get('/admin/notifications/latest', [AdminBillingController::class, 'latestCompletedNotification'])->name('admin.notifications.latest');
    Route::get('/admin/profile', [AdminController::class, 'editProfile'])->name('admin.profile.edit');
    Route::put('/admin/profile', [AdminController::class, 'updateProfile'])->name('admin.profile.update');
    Route::post('/admin/profile/2fa/enable', [AdminController::class, 'enableTwoFactor'])->name('admin.profile.2fa.enable');
    Route::post('/admin/profile/2fa/verify', [AdminController::class, 'verifyTwoFactor'])->name('admin.profile.2fa.verify');
    Route::post('/admin/profile/2fa/disable', [AdminController::class, 'disableTwoFactor'])->name('admin.profile.2fa.disable');
    Route::get('/admin/public', [AdminPublicController::class, 'edit'])->name('admin.public.edit');
    Route::put('/admin/public', [AdminPublicController::class, 'update'])->name('admin.public.update');
    Route::get('/admin/public/others', [AdminPublicController::class, 'editOthers'])->name('admin.public.others.edit');
    Route::put('/admin/public/others', [AdminPublicController::class, 'updateOthers'])->name('admin.public.others.update');
    Route::get('/admin/public/incubation', [AdminPublicController::class, 'editIncubation'])->name('admin.public.incubation.edit');
    Route::put('/admin/public/incubation', [AdminPublicController::class, 'updateIncubation'])->name('admin.public.incubation.update');

    //contact table
    Route::get("contactforlist", [ControllerName::class, "index"])->name("contactforlist");
    Route::get("contactforlist/customers", [ControllerName::class, "customerAccounts"])->name("contactforlist.customers");
    Route::get("contactforlist/customers/trash", [ControllerName::class, "customerAccountsTrashed"])->name("contactforlist.customers.trash");
    Route::post("contactforlist/customers/{id}/ban", [ControllerName::class, "customerBan"])->name("contactforlist.customers.ban");
    Route::post("contactforlist/customers/{id}/unban", [ControllerName::class, "customerUnban"])->name("contactforlist.customers.unban");
    Route::delete("contactforlist/customers/{id}", [ControllerName::class, "customerSoftDelete"])->name("contactforlist.customers.delete");
    Route::post("contactforlist/customers/{id}/restore", [ControllerName::class, "customerRestore"])->name("contactforlist.customers.restore");
    Route::delete("contactforlist/customers/{id}/force-delete", [ControllerName::class, "customerForceDelete"])->name("contactforlist.customers.force-delete");
    Route::post("contactforlist/reply", [ControllerName::class, "sendReply"])->name("contactforlist.reply");

    //personal
    Route::get('/admin/personal', [AnadminController::class, 'index'])->name('admin.personal');
    Route::get('/admin/personal/create', [AnadminController::class, 'create'])->name('admin.personal.create');
    Route::post('/admin/personal/store', [AnadminController::class, 'store'])->name('admin.personal.store');
    Route::delete('/admin/personal/{id}', [AnadminController::class, 'destroy'])->name('admin.personal.destroy');
    Route::get('/admin/personal/export/stock', [AnadminController::class, 'exportStockReport'])->name('admin.personal.export.stock');
    //report-generation
    Route::get('/admin/expense/export', [ExpenseController::class, 'export'])->name('admin.expense.export');
    Route::prefix('expense')->name('expense.')->group(function () {
        Route::get('/', [ExpenseController::class, 'index'])->name('index');
        Route::get('/{id}', [ExpenseController::class, 'show'])->name('show');
        Route::get('/{id}/edit', [ExpenseController::class, 'edit'])->name('edit');
        Route::delete('/{id}', [ExpenseController::class, 'destroy'])->name('destroy');
        Route::get('/export/excel', [ExpenseController::class, 'export'])->name('export');
    });

    //hardware ESP32
    Route::get('/admin/hardware-esp32', [AdminController::class, 'toHardware'])->name('admin.hardware_esp32');
    Route::get('/admin/hardware-esp32/analytics', [AdminController::class, 'toHardwareAnalytics'])->name('admin.hardwareAnalytics');
    Route::get('/admin/hardware-esp32/history', [AdminController::class, 'toHardwareHistory'])->name('admin.hardwareHistory');
    Route::get('/admin/hardware-esp32/setting', [AdminController::class, 'toHardwareSetting'])->name('admin.hardwareSetting');
    Route::get('/admin/hardware-esp32/inventory', [AdminController::class, 'toHardwareInventory'])->name('admin.hardwareInventory');
    Route::get('/inventory/create', [AdminController::class, 'toCreateFeed'])->name('inventory.create');
    Route::post('/inventory/store', [AdminController::class, 'storeFeed'])->name('inventory.store');
    Route::put('/inventory/{id}', [AdminController::class, 'updateFeed'])->name('inventory.update');
    Route::delete('/inventory/{id}', [AdminController::class, 'destroyFeed'])->name('inventory.destroy');


    //biling
    Route::get('/admin/billing', [AdminBillingController::class, 'index'])->name('admin.billing.index');
    Route::get('/admin/billing/trash', [AdminBillingController::class, 'trash'])->name('admin.billing.trash');
    Route::get('/admin/billing/{id}', [AdminBillingController::class, 'show'])->name('admin.billing.show');
    Route::get('/admin/billing/{id}/edit', [AdminBillingController::class, 'edit'])->name('admin.billing.edit');
    Route::put('/admin/billing/{id}', [AdminBillingController::class, 'update'])->name('admin.billing.update');
    Route::delete('/admin/billing/{id}', [AdminBillingController::class, 'destroy'])->name('admin.billing.destroy');
    Route::post('/admin/billing/{id}/restore', [AdminBillingController::class, 'restore'])->name('admin.billing.restore');
    Route::delete('/admin/billing/{id}/force-delete', [AdminBillingController::class, 'forceDelete'])->name('admin.billing.forceDelete');
    Route::get('/export/income', [AdminBillingController::class, 'export'])->name('admin.billing.export');
    

    //product list
    Route::get('/admin/products', [AdminProductController::class, 'index'])->name('admin.product.index');
    Route::get('/admin/products/create', [AdminProductController::class, 'create'])->name('admin.products.create');
    Route::post('/admin/products', [AdminProductController::class, 'store'])->name('admin.products.store');
    Route::get('/admin/products/{id}', [AdminProductController::class, 'show'])->name('admin.products.show');
    Route::get('/admin/products/{id}/edit', [AdminProductController::class, 'edit'])->name('admin.products.edit');
    Route::put('/admin/products/{id}', [AdminProductController::class, 'update'])->name('admin.products.update');
    Route::delete('/admin/products/{id}', [AdminProductController::class, 'destroy'])->name('admin.products.destroy');

    //expenses table
    Route::get('/admin/expenses', [ExpenseController::class, 'index'])->name('admin.expense.index');
    Route::get('/admin/expenses/create', [ExpenseController::class, 'create'])->name('admin.expense.create');
    Route::get('/admin/expenses/show{id}', [ExpenseController::class, 'show'])->name('admin.expense.show');
    Route::get('/admin/expenses/{id}', [ExpenseController::class, 'edit'])->name('admin.expense.edit');
    Route::post('/admin/expenses/store', [ExpenseController::class, 'store'])->name('admin.expense.store');
    Route::put('/admin/expenses/update/{id}', [ExpenseController::class, 'update'])->name('admin.expense.update');
    Route::delete('/admin/expenses/{id}', [ExpenseController::class, 'destroy'])->name('admin.expense.destroy');

    //incubation table
    Route::get('/admin/incubation-list', [IncubationAdminController::class, 'index'])->name('admin.incubation.index');
    Route::get('/admin/bookings', [IncubationAdminController::class, 'index'])->name('admin.bookings.index');
    Route::get('/admin/incubation/show/{id}', [IncubationAdminController::class, 'show'])->name('admin.bookings.show'); 
    Route::get('/admin/incubation/{id}/edit', [IncubationAdminController::class, 'edit'])->name('admin.bookings.edit');
    Route::post('/admin/incubation/store', [IncubationAdminController::class, 'store'])->name('admin.bookings.store');
    Route::put('/admin/incubation/update/{id}', [IncubationAdminController::class, 'update'])->name('admin.bookings.update');
    
    
    //incubation
    Route::get('/admin/incubation/export/excel', [IncubationAdminController::class, 'export'])->name('admin.incubation.export');  
    Route::prefix('incubation')->name('incubation.')->group(function () {
            Route::get('/list', [IncubationAdminController::class, 'index'])->name('index');
            Route::get('/create', [IncubationAdminController::class, 'create'])->name('create');
            Route::post('/store', [IncubationAdminController::class, 'store'])->name('store');
            Route::get('/{id}', [IncubationAdminController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [IncubationAdminController::class, 'edit'])->name('edit');
            Route::put('/{id}', [IncubationAdminController::class, 'update'])->name('update');
            Route::patch('/{id}/status', [IncubationAdminController::class, 'updateStatus'])->name('update-status');
            Route::get('/export/excel', [IncubationAdminController::class, 'export'])->name('export');
        });
    
    Route::patch('/incubation/{id}/status', [IncubationAdminController::class, 'updateStatus'])->name('admin.bookings.update-status');
    Route::post('/incubation/{id}/candling', [IncubationAdminController::class, 'recordCandling'])->name('admin.bookings.record-candling');
    Route::post('/incubation/{id}/hatching', [IncubationAdminController::class, 'recordHatching'])->name('admin.bookings.record-hatching');
    Route::get('/incubation-export', [IncubationAdminController::class, 'export'])->name('admin.bookings.export');

    //history
    
    Route::post('/feed-now', [AdminController::class, 'feedNow'])->name('feed.now');
    // History page
    Route::post('/history/store', [AdminController::class, 'store'])->name('history.store');
    Route::delete('/history/{id}', [AdminController::class, 'destroy'])->name('history.destroy');
});
