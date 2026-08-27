<?php

use App\Http\Controllers\Admin\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get(
    '/admin/dashboard',
    [DashboardController::class, 'index']
)->name('admin.dashboard');

Route::view(
    '/admin/documents',
    'admin.documents.index'
)->name('admin.documents.index');

Route::view(
    '/admin/documents/{document}',
    'admin.documents.show'
)
    ->whereNumber('document')
    ->name('admin.documents.show');

Route::view(
    '/admin/websites',
    'admin.websites.index'
)->name('admin.websites.index');

Route::view(
    '/admin/chat',
    'admin.chat.index'
)->name('admin.chat.index');
