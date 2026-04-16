<?php

namespace App\Http\Controllers\Api;

use App\Models\UserProfile;
use Illuminate\Http\Request;

class ProfileController
{
    public function show($telegram_id)
    {
        $profile = UserProfile::where('telegram_id', $telegram_id)->first();

        return response()->json([
            'exists' => $profile ? true : false,
            'profile' => $profile
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'telegram_id' => 'required|integer',
            'full_name' => 'nullable|string',
            'phone' => 'nullable|string',
        ]);

        $profile = UserProfile::updateOrCreate(
            ['telegram_id' => $data['telegram_id']],
            [
                'full_name' => $data['full_name'] ?? null,
                'phone' => $data['phone'] ?? null,
            ]
        );

        return response()->json([
            'success' => true,
            'profile_id' => $profile->id,
        ]);
    }
}
