<?php

use App\Http\Controllers\InvitationController;            // handles the "set your password" invitation page
use App\Livewire\PublicEnquiryForm;                       // NEW: the public online enquiry form
use Illuminate\Support\Facades\Route;                     // used to register addresses

// The home page goes straight to the GlobalOne login / dashboard
Route::redirect('/', '/admin');

// Invitation: show the "set your password" page, and save the new password (max 6 tries per minute)
Route::get('/invitation/{token}', [InvitationController::class, 'show'])->name('invitation.show');
Route::post('/invitation', [InvitationController::class, 'store'])->middleware('throttle:6,1')->name('invitation.store');

// NEW: the public online enquiry form (no login) — e.g. https://gtl-erp.test/enquiry
Route::get('/enquiry', PublicEnquiryForm::class)->name('public.enquiry');