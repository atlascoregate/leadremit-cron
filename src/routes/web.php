<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaymentController;

Auth::routes(['verify' => true]);

Route::group(['as' => 'frontend.', 'namespace' => 'App\Http\Controllers\Frontend'], function (){
    Route::get('/', 'HomeController@index')->name('home.index');
    Route::get('/about', 'AboutController@index')->name('about.index');
    Route::get('/products', 'ProductController@index')->name('products.index');
    Route::get('/store/{store}/product/{product}/', 'ProductController@show')->name('products.show');
    Route::get('/store/{store}', 'ProductController@storeProducts')->name('store-products');

    // Product order
    Route::resource('checkout', 'CheckoutController')->only('index', 'create', 'store');
    Route::post('/checkout/make-payment/{gateway}', 'CheckoutController@makePayment')->name('checkout.make-payment');
    Route::get('/checkout/payment/success', 'CheckoutController@success')->name('checkout.payment.success');
    Route::get('/checkout/payment/failed', 'CheckoutController@failed')->name('checkout.payment.failed');
    Route::get('/order/placed/{id}', 'CheckoutController@orderSuccess')->name('order.placed');

    Route::get('/blog', 'BlogController@index')->name('blog.index');
    Route::get('/blog/{post:slug}', 'BlogController@show')->name('blog.show');
    Route::get('/contact', 'ContactController@index')->name('contact.index');
    Route::post('/contact/send', 'ContactController@send')->name('contact.send');

    Route::resource('cart', 'CartController');

    Route::get('page/{page:slug}', 'PageController@index')->name('page.index');

    Route::get('locale/{locale}', 'LocaleController@setLanguage')->name('set-language');
    Route::post('newsletter-subscribe', '\App\Http\Controllers\CommonController@subscribeToNewsLetter')->name('subscribe-to-news-letter');

    Route::get('single-charge/{single_charge:uuid}', 'SingleChargeController@index')->name('single-charge.index');
    Route::post('single-charge/{single_charge:uuid}', 'SingleChargeController@gateway')->name('single-charge.gateway');
    Route::post('single-charge/{single_charge:uuid}/payment', 'SingleChargeController@processPayment')->name('single-charge.processPayment');
    Route::post('single-charge/{single_charge:uuid}/complete-payment', 'SingleChargeController@completePayment')->name('single-charge.completePayment');
    Route::post('single-charge/{single_charge:uuid}/confirm-ussd', 'SingleChargeController@confirmUssd')->name('single-charge.confirmUssd');
    Route::post('single-charge/{single_charge:uuid}/generate-bank-code', 'SingleChargeController@generateBankCode')->name('single-charge.generateBankCode');
    Route::post('single-charge/{single_charge:uuid}/generate-account-no', 'SingleChargeController@generateAccountNo')->name('single-charge.generateAccountNo');
    Route::post('single-charge/{single_charge:uuid}/confirm-account-payment', 'SingleChargeController@confirmAccountPayment')->name('single-charge.confirmAccountPayment');
    Route::post('single-charge/{single_charge:uuid}/{gateway}/payment', 'SingleChargeController@payment')->name('single-charge.payment');
 

    // Donation Payment
    Route::get('donation/{donation:uuid}', 'DonationController@index')->name('donation.index');
    Route::post('donation/{donation:uuid}', 'DonationController@gateway')->name('donation.gateway');
    Route::post('donation/{donation:uuid}/{gateway}/payment', 'DonationController@payment')->name('donation.payment');

    // External Merchant Payment
    // Merchant Payment
    Route::get('merchant/{website}/{uuid}', 'MerchantController@index')->name('merchant.index');
    Route::post('merchant/{website}/{uuid}', 'MerchantController@gateway')->name('merchant.gateway');
    Route::post('merchant/{website}/{uuid}/{gateway}/payment', 'MerchantController@payment')->name('merchant.payment');

    // Invoice Payment
    Route::get('invoice/{invoice:uuid}', 'InvoiceController@index')->name('invoice.index');
    Route::post('invoice/{invoice:uuid}', 'InvoiceController@gateway')->name('invoice.gateway');
    Route::post('invoice/{invoice:uuid}/{gateway}/payment', 'InvoiceController@payment')->name('invoice.payment');

    // Plan Payment
    Route::get('plan/{plan:uuid}', 'PlanController@index')->name('plan.index');
    Route::post('plan/{plan:uuid}/payment', 'PlanController@payment')->name('plan.payment');

    // QR Code Payment
    Route::get('qr/{user:qr}', 'QRPaymentController@index')->name('qr.index');
    Route::post('qr/{user:qr}', 'QRPaymentController@gateway')->name('qr.gateway');
    Route::post('qr/{user:qr}/{gateway}/payment', 'QRPaymentController@payment')->name('qr.payment');

    Route::group(['prefix' => 'payment', 'as' => 'payment.'], function (){
        Route::get('success', [PaymentController::class, 'success'])->name('success');
        Route::get('failed', [PaymentController::class, 'failed'])->name('failed');
        Route::post('test/{website}/{order:uuid}/{gateway}', [PaymentController::class, 'test'])->name('test');
    });

    Route::post('/verify-account', 'CheckoutController@verifyAccount')->name('verify-account');
  
});

Route::group([
    'namespace' => 'App\Lib'
], function (){
    Route::get('/payment/paypal', 'Paypal@status');
    Route::post('/stripe/payment', 'Stripe@status')->name('stripe.payment');
    Route::get('/stripe', 'Stripe@view')->name('stripe.view');
    Route::get('/payment/mollie', 'Mollie@status');
    Route::post('/payment/paystack', 'Paystack@status')->name('paystack.status');
    Route::get('/paystack', 'Paystack@view')->name('paystack.view');
    Route::get('/mercadopago/pay', 'Mercado@status')->name('mercadopago.status');
    Route::get('/razorpay/payment', 'Razorpay@view')->name('razorpay.view');
    Route::post('/razorpay/status', 'Razorpay@status');
    Route::get('/payment/flutterwave', 'Flutterwave@status');
    Route::get('/payment/thawani', 'Thawani@status');
    Route::get('/payment/instamojo', 'Instamojo@status');
    Route::get('/payment/toyyibpay', 'Toyyibpay@status');
    Route::get('/manual/payment', 'CustomGateway@status')->name('manual.payment');
    Route::get('payu/payment', 'Payu@view')->name('payu.view');
    Route::post('/payu/status', 'Payu@status')->name('payu.status');
});

Route::group(['prefix' => 'cron', 'as' => 'cron.'], function (){
    Route::get('run/temporary-files', [\App\Http\Controllers\CronController::class, 'deleteTemporaryFiles'])->name('run.temporary-files');

    Route::get('run/delete-unpaid-external-orders', [\App\Http\Controllers\CronController::class, 'deleteUnpaidExternalOrders'])->name('run.delete-unpaid-external-orders');

    Route::get('run/transfer-refund', [\App\Http\Controllers\CronController::class, 'moneyRefund'])->name('run.money-refund');

    Route::get('run/pre-renewal-notification', [\App\Http\Controllers\CronController::class, 'preRenewalNotification'])->name('run.pre-renewal-notification');

    Route::get('run/auto-renew', [\App\Http\Controllers\CronController::class, 'autoRenew'])->name('run.auto-renew');
});





