<?php

namespace App\Http\Controllers\Operator;

use App\Models\Complaint;
use App\Services\ComplaintService;
use Illuminate\Http\Request;

class ComplaintController
{
    public function __construct(private ComplaintService $service)
    {
    }

    public function index(Request $request)
    {
        $query = Complaint::query();

        // 🔍 поиск по ID
        if ($request->filled('id')) {
            $query->where('id', $request->id);
        }

        // 📊 фильтр по статусу
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $complaints = $query
            ->orderByRaw('last_message_at DESC NULLS LAST')
            ->limit(50)
            ->get();

        // 🎯 выбранная заявка
        $selected = null;

        if ($request->filled('selected')) {
            $selected = $complaints->firstWhere('id', $request->selected)
                ?? Complaint::find($request->selected);
        }

        // fallback
        if (!$selected) {
            $selected = $complaints->first();
        }

        // 💬 загружаем сообщения
        if ($selected) {
            $selected->load([
                'messages' => fn($q) => $q->with('attachments')->orderBy('created_at')
            ]);
        }

        return view('operator.complaints.index', compact('complaints', 'selected'));
    }

    public function show($id)
    {
        $complaint = Complaint::with([
            'messages' => function ($q) {
                $q->orderBy('created_at');
            }
        ])->findOrFail($id);

        return view('operator.show', compact('complaint'));
    }

    public function reply(Request $request, $id)
    {
        $request->validate([
            'text' => 'required|string|max:1000',
        ]);

        $this->service->reply(
            $id,
            $request->input('text'),
            auth()->id()
        );

        return back();
    }

    public function take($id)
    {
        $this->service->take($id, auth()->id());

        return back();
    }

    public function reject($id)
    {
        $this->service->reject($id, auth()->id());

        return back();
    }

    public function close($id)
    {
        $this->service->close($id, auth()->id());

        return back();
    }
}
