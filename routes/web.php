<?php

use Illuminate\Support\Facades\Route;

Route::fallback('App\Http\Controllers\Ctrl@notfound');
Route::post('/heartbeat', function () {
    DB::table('user')
        ->where('userid', session('userid'))
        ->update(['last_seen' => now()]);

    return response()->json(['status' => 'ok']);
});


Route::get('/login', 'App\Http\Controllers\Ctrl@login');
Route::post('/loginact', 'App\Http\Controllers\Ctrl@loginact');

Route::get('/register', 'App\Http\Controllers\Ctrl@regis');
Route::post('/registerdata', 'App\Http\Controllers\Ctrl@registact');
Route::get('/activate-process', 'App\Http\Controllers\Ctrl@activateaccount');
Route::post('/resend-activation', 'App\Http\Controllers\Ctrl@resend');
Route::get('/activate/{token}', 'App\Http\Controllers\Ctrl@activate');

Route::get('/logout', 'App\Http\Controllers\Ctrl@logout');

Route::get('/setting', 'App\Http\Controllers\Ctrl@setting');
Route::post('/setting/update', 'App\Http\Controllers\Ctrl@websiteupdate');

Route::get('/home', 'App\Http\Controllers\Ctrl@home');

Route::get('/profile', 'App\Http\Controllers\Ctrl@profile');
Route::post('/profile/update', 'App\Http\Controllers\Ctrl@updateprofile');
Route::post('/changepassword', 'App\Http\Controllers\Ctrl@changepw');

Route::get('/events', 'App\Http\Controllers\Ctrl@events');
Route::post('/event/save/{id}', 'App\Http\Controllers\Ctrl@saveevent');
Route::post('/event/delete/{id}', 'App\Http\Controllers\Ctrl@deleteevent');
Route::get('/event/export', 'App\Http\Controllers\Ctrl@exportEvent');
Route::post('/event/import', 'App\Http\Controllers\Ctrl@importEvent');
Route::post('/event/apply/{id}', 'App\Http\Controllers\Ctrl@apply');

Route::get('/event/qr/{token}', 'App\Http\Controllers\Ctrl@showQr');
Route::get('/attendance/{token}', 'App\Http\Controllers\Ctrl@attendance');
Route::post('/event/cancel/{id}', 'App\Http\Controllers\Ctrl@cancelevent');

Route::get('/activity', 'App\Http\Controllers\Ctrl@activityLogs');
Route::get('/trash', 'App\Http\Controllers\Ctrl@trashPage');
Route::post('/trash/restore/{id}', 'App\Http\Controllers\Ctrl@restoreFromTrash');
Route::post('/trash/delete/{id}', 'App\Http\Controllers\Ctrl@deleteFromTrash');

Route::get('/manage/userdata', 'App\Http\Controllers\Ctrl@userdata');
Route::post('/userdata/save', 'App\Http\Controllers\Ctrl@saveuser');
Route::get('/userdata/delete/{id}', 'App\Http\Controllers\Ctrl@deleteuser');
Route::post('/userdata/reset/{id}', 'App\Http\Controllers\Ctrl@systemresetpassword');
Route::get('/userdata/export', 'App\Http\Controllers\Ctrl@exportUserdata');
Route::post('/userdata/import', 'App\Http\Controllers\Ctrl@importUserdata');

Route::get('/manage/place', 'App\Http\Controllers\Ctrl@managePlace');
Route::post('/place/save/{id}', 'App\Http\Controllers\Ctrl@saveplace');
Route::post('/place/delete/{id}', 'App\Http\Controllers\Ctrl@deleteplace');
Route::get('/place/export', 'App\Http\Controllers\Ctrl@exportPlace');
Route::post('/place/import', 'App\Http\Controllers\Ctrl@importPlace');

Route::get('/manage/role', 'App\Http\Controllers\Ctrl@manageRole');
Route::post('/role/save/{id}', 'App\Http\Controllers\Ctrl@saverole');
Route::post('/role/delete/{id}', 'App\Http\Controllers\Ctrl@deleterole');
Route::get('/role/export', 'App\Http\Controllers\Ctrl@exportRole');
Route::post('/role/import', 'App\Http\Controllers\Ctrl@importRole');

Route::get('/database', 'App\Http\Controllers\Ctrl@databasePage');
Route::get('/database/export', 'App\Http\Controllers\Ctrl@exportDatabase');
Route::post('/database/import', 'App\Http\Controllers\Ctrl@importDatabase');

Route::get('/permission', 'App\Http\Controllers\Ctrl@permissionPage');
Route::post('/permission/save', 'App\Http\Controllers\Ctrl@savePermission');

Route::get('/forgetpassword/email', 'App\Http\Controllers\Ctrl@forgetemail');
Route::post('/forgetpassword/email/sent', 'App\Http\Controllers\Ctrl@sendemail');
Route::get('/resetpassword/{token}', 'App\Http\Controllers\Ctrl@resetlink');

Route::get('/forgetpassword/phonenumber', 'App\Http\Controllers\Ctrl@forgetphonenumber');
Route::post('/forgetpassword/phonenumber/sent', 'App\Http\Controllers\Ctrl@sendphone');
Route::get('/forgetpassword/otp', 'App\Http\Controllers\Ctrl@formOtp');
Route::post('/verify-otp', 'App\Http\Controllers\Ctrl@verifyOtp');

Route::get('/forgetpassword/reset', 'App\Http\Controllers\Ctrl@resetpw');
Route::post('/forgetpassword/save', 'App\Http\Controllers\Ctrl@savepw');

Route::get('/bloodstock','App\Http\Controllers\Ctrl@bloodstock');
Route::post('/bloodstock/request', 'App\Http\Controllers\Ctrl@requestBlood');
Route::get('/history/receive', 'App\Http\Controllers\Ctrl@receiveHistory');
Route::get('/history/donate', 'App\Http\Controllers\Ctrl@donateHistory');

Route::get('/sponsorship', 'App\Http\Controllers\Ctrl@sponsorshipPage');
Route::post('/sponsorship/donate', 'App\Http\Controllers\Ctrl@sponsorshipDonate');

Route::get('/staff/blood', 'App\Http\Controllers\Ctrl@bloodverify');

Route::get('/staff/scan', 'App\Http\Controllers\Ctrl@scanPage');
Route::post('/staff/verify', 'App\Http\Controllers\Ctrl@verifyScan');

Route::post('/staff/blood/{id}/approve', 'App\Http\Controllers\Ctrl@approveBloodRequest');
Route::post('/staff/blood/{id}/reject', 'App\Http\Controllers\Ctrl@rejectBloodRequest');

Route::get('/reports', 'App\Http\Controllers\Ctrl@report');
Route::get('/reports/print', 'App\Http\Controllers\Ctrl@reportPrint');
Route::get('/reports/pdf', 'App\Http\Controllers\Ctrl@reportPdf');
Route::get('/reports/excel', 'App\Http\Controllers\Ctrl@reportExcel');
