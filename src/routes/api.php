<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\User\WebhookController;
use App\Http\Controllers\Api\V1\MerchantController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application.  These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/
Route::get('process_webhook',[WebhookController::class , 'processWebhook']);


Route::group(['as' => 'api.', 'namespace' => 'App\Http\Controllers\Api'], function () {
    Route::get('hook-logs', 'HooksController@getLogs');
    Route::post('hook-notification/{chanel}', 'HooksController@reRoute');
    Route::post('service-switch','SwitchController@switchChanel');
    Route::get('service-switch','SwitchController@getSwitchChanel');

    Route::group([
        'middleware' => [
            'portal:api'
        ]
    ], function () {
        Route::any('collection/{any}', 'ProxyController@collection')->where('any', '.*');
        Route::any('disbursement/{any}', 'ProxyController@disbursement')->where('any', '.*');
    });
});

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::group(['middleware' => ['throttle:api']], function () {
    Route::post('payment/create', [MerchantController::class, 'storeSecondMethod'])->name('merchant.store-second-method');
    Route::post('payment/merchant/create', [MerchantController::class, 'store'])->name('merchant.store');
    Route::get('payment/merchant/verify/{referenceCode}/{secretKey}', [MerchantController::class, 'verifyPayment'])->name('merchant.verify-payment');
});
