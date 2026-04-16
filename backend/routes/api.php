<?php

use App\Models\Complaint;
use App\Models\Message;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\ProfileController;

Route::post('/messages', [MessageController::class, 'store']);

Route::post('/profile', [ProfileController::class, 'store']);
Route::get('/profile/{telegram_id}', [ProfileController::class, 'show']);

Route::get('/complaints/{complaint}/messages', function (Complaint $complaint) {
    return $complaint->messages()
        ->with('attachments')
        ->orderBy('created_at')
        ->get();
});

Route::get('/complaints', function () {
    return Complaint::query()
        ->orderByRaw('last_message_at DESC NULLS LAST')
        ->limit(50)
        ->get()
        ->map(fn($c) => [
            'id' => $c->id,
            'text' => $c->text,
            'status' => $c->status->value,
            'status_label' => $c->status->label(),
            'status_color' => $c->status->tailwind(),
        ]);
});
