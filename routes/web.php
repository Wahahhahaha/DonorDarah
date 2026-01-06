<?php

use Illuminate\Support\Facades\Route;

Route::get('/login', 'App\Http\Controllers\Ctrl@login');
Route::post('/loginact', 'App\Http\Controllers\Ctrl@loginact');
Route::get('/register', 'App\Http\Controllers\Ctrl@regis');
Route::post('/registerdata', 'App\Http\Controllers\Ctrl@registact');
Route::get('/logout', 'App\Http\Controllers\Ctrl@logout');

Route::get('/home', 'App\Http\Controllers\Ctrl@home');
Route::get('/pendonor', 'App\Http\Controllers\Ctrl@data');

Route::get('/profile', 'App\Http\Controllers\Ctrl@profile');
Route::get('/events', 'App\Http\Controllers\Ctrl@events');
Route::get('/messages', 'App\Http\Controllers\Ctrl@messages');