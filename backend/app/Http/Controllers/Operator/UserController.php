<?php

namespace App\Http\Controllers\Operator;

use App\Models\UserProfile;

class UserController
{
    public function index()
    {
        $users = UserProfile::query()
            ->withCount('complaints')
            ->latest()
            ->paginate(20);

        return view('operator.users.index', compact('users'));
    }

    public function show($id)
    {
        $user = UserProfile::with([
            'complaints.messages' // сразу подгружаем чат
        ])
            ->withCount('complaints')
            ->findOrFail($id);

        return view('operator.users.show', compact('user'));
    }
}
