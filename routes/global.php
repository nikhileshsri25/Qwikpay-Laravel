<?php


use App\Http\Controllers\GlobalController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FileController;
use App\Http\Controllers\User\AddMoneyController;
use App\Http\Middleware\Admin\AppModeGuardApi;
use Illuminate\Support\Facades\File;

Route::controller(GlobalController::class)->prefix('global')->name('global.')->group(function(){
    Route::post('get-states','getStates')->name('country.states');
    Route::post('get-cities','getCities')->name('country.cities');
    Route::post('get-countries','getCountries')->name('countries');
    Route::post('get-countries-agent','getCountriesAgent')->name('countries.agent');
    Route::post('get-countries-merchant','getCountriesMerchant')->name('countries.merchant');
    Route::post('get-timezones','getTimezones')->name('timezones');
    Route::post('set-cookie','setCookie')->name('set.cookie');
    Route::get('user/wallet/balance','userWalletBalance')->name('user.wallet.balance');
    Route::get('receiver/wallet/currency','receiverWallet')->name('receiver.wallet.currency');
    Route::post('get/total/transactions','getTotalTransactions')->name('get.total.transactions');
    //webhook(Airtime(Reloadly))
    Route::post('mobile-topup/webhook', 'webhookInfo')->name('mobile.topup.webhook')->withoutMiddleware(['web','auth','verification.guard','user.google.two.factor']);
});
//zai gateway
// Route::post('zai/webhook/response', 'zaiWebhookResponse')->name('zai.webhook.response')->withoutMiddleware(['web','auth','verification.guard','user.google.two.factor']);
// Route::post('/zai/webhook/response',[AddMoneyController::class,'zaiWebhookResponse'])->name('zai.webhook.response')->withoutMiddleware(['web']);

// FileHolder Routes
Route::post('/fileholder-upload',[FileController::class,'storeFile'])->name('fileholder.upload');
Route::post('/fileholder-remove',[FileController::class,'removeFile'])->name('fileholder.remove');

Route::get("file/download/{path_source}/{name}",function($path_source,$file_name) {
    $file_link = get_files_path($path_source) . "/" . $file_name;
    if(File::exists($file_link)) return response()->download($file_link);
    return back()->with(['error' => ['File doesn\'t exists']]);
})->name('file.download');

//Flutterwave withdraw callback url
Route::controller(GlobalController::class)->group(function(){
    Route::post('flutterwave/withdraw_webhooks','webHookResponse')->name('webhook.response')->withoutMiddleware(['web']);
    Route::post('idenfy/kyc_webhooks', 'kycWebhookResponse')->name('idenfy.webhook.response')->withoutMiddleware(['web']);
    Route::get('web/idenfy/success/response/{uid}','webSuccessIdenfy')->name('web.idenfy.success')->withoutMiddleware(['web']);
    Route::get('web/idenfy/failed/response','webFailedIdenfy')->name('web.idenfy.failed')->withoutMiddleware(['web']);
    Route::get("web/idenfy/cancel/response",'webCancelIdenfy')->name('web.idenfy.cancel')->withoutMiddleware(['web']);
    Route::get('api/idenfy/success/response/{uid}','apiSuccessIdenfy')->name('api.idenfy.success')->withoutMiddleware(['web']);
    Route::get('api/idenfy/failed/response','apiFailedIdenfy')->name('api.idenfy.failed')->withoutMiddleware(['web']);
    Route::get("api/idenfy/cancel/response",'apiCancelIdenfy')->name('api.idenfy.cancel')->withoutMiddleware(['web']);
});
