<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\MessageService;

class MessageController extends Controller
{
    public function __construct(private MessageService $service) {}

    public function store(Request $request)
    {
        return response()->json(
            $this->service->handle(
                $request->all(),
                $request->file('attachments')
            )
        );
    }
}
