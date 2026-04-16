@extends('layouts.operator')
@php
    use App\Enums\ComplaintStatus;
@endphp
@section('title', 'Обращения')

@section('content')
    <div class="flex w-full h-full">

        <!-- 1. СПИСОК -->
        <div class="w-80 border-r bg-white flex flex-col">

            <!-- 🔍 ФИЛЬТРЫ -->
            <form method="GET" class="p-3 border-b flex flex-col gap-2">

                <input name="id"
                       value="{{ request('id') }}"
                       placeholder="ID"
                       class="border p-2 rounded text-sm">

                <select name="status" class="border p-2 rounded text-sm">
                    <option value="">Все статусы</option>
                    <option value="NEW" @selected(request('status') === 'NEW')>Новые</option>
                    <option value="IN_PROGRESS" @selected(request('status') === 'IN_PROGRESS')>В работе</option>
                    <option value="CLOSED" @selected(request('status') === 'CLOSED')>Закрытые</option>
                    <option value="REJECTED" @selected(request('status') === 'REJECTED')>Отклонённые</option>
                </select>

                <button class="bg-blue-500 text-white rounded p-2 text-sm">
                    Найти
                </button>
            </form>

            <!-- 📋 СПИСОК -->
            <div id="complaints-list" class="flex-1 overflow-y-auto">

                @foreach($complaints as $complaint)

                    <a href="{{ route('operator.complaints.index', array_merge(request()->query(), ['selected' => $complaint->id])) }}"
                       class="block p-3 border-b transition
                   {{ $selected && $selected->id === $complaint->id
                        ? 'bg-blue-50 border-l-4 border-blue-500'
                        : 'hover:bg-gray-100' }}">

                        <div class="flex justify-between items-center">

                            <div class="font-semibold">
                                #{{ $complaint->id }}
                            </div>

                            <!-- статус -->
                            @php
                                $status = $complaint->status;
                            @endphp

                            <div class="text-xs px-2 py-0.5 rounded
    @if($status->color() === 'red') bg-red-100 text-red-700
    @elseif($status->color() === 'orange') bg-orange-100 text-orange-700
    @elseif($status->color() === 'green') bg-green-100 text-green-700
    @elseif($status->color() === 'gray') bg-gray-200 text-gray-700
    @endif
">
                                {{ $status->label() }}
                            </div>

                        </div>

                        <div class="text-sm text-gray-500 mt-1">
                            {{ Str::limit($complaint->text, 40) }}
                        </div>

                    </a>

                @endforeach

            </div>
        </div>

        <!-- 2. ЧАТ -->
        <div class="flex-1 flex flex-col">

            @if($selected)

                <div class="h-18 border-b bg-white flex flex-col items-center justify-center relative">

                    <!-- имя -->
                    <div class="text-lg font-semibold text-gray-800">
                        {{ $selected->user?->full_name ?? 'Пользователь' }}
                    </div>

                    <!-- подзаголовок -->
                    <div class="text-xs text-gray-500 mt-1">
                        Заявка #{{ $selected->id }}
                    </div>

                    <!-- статус справа -->
                    <div class="absolute right-4 top-1/2 -translate-y-1/2">
        <span class="text-xs px-2 py-1 rounded {{ $selected->status->tailwind() }}">
            {{ $selected->status->label() }}
        </span>
                    </div>

                </div>
                <!-- 💬 сообщения -->
                <div id="chat" class="flex-1 overflow-y-auto p-4 space-y-2">

                    @foreach($selected->messages as $msg)

                        @php
                            $isOperator = $msg->operator_id !== null;
                        @endphp

                        <div class="flex {{ $isOperator ? 'justify-end' : 'justify-start' }}">

                            <div class="max-w-xs px-3 py-2 rounded-lg text-sm
            {{ $isOperator
                ? 'bg-blue-500 text-white rounded-br-none'
                : 'bg-gray-200 text-gray-800 rounded-bl-none' }}">

                                {{-- 📷 ATTACHMENTS --}}
                                @if($msg->attachments->count())

                                    <div class="space-y-2 mb-1">
                                        @foreach($msg->attachments as $file)

                                            @if(Str::startsWith($file->mime_type, 'image/'))

                                                <img src="{{ Storage::url($file->path) }}"
                                                     class="rounded max-w-[200px] cursor-pointer hover:opacity-90">

                                            @else

                                                <a href="{{ Storage::url($file->path) }}"
                                                   target="_blank"
                                                   class="text-xs underline">
                                                    📎 {{ $file->original_name }}
                                                </a>

                                            @endif

                                        @endforeach
                                    </div>

                                @endif

                                {{-- 📝 TEXT --}}
                                @if($msg->text)
                                    <div>{{ $msg->text }}</div>
                                @endif

                                {{-- ⏱ TIME --}}
                                <div class="text-[10px] mt-1 opacity-70 text-right">
                                    {{ $msg->created_at->format('H:i') }}
                                </div>

                            </div>

                        </div>

                    @endforeach

                </div>

                <!-- ✏️ input -->
                <div class="p-4 border-t bg-white">
                    <form method="POST" action="{{ route('operator.complaints.reply', $selected) }}">
                        @csrf
                        <div class="flex gap-2">
                            <input name="text"
                                   class="flex-1 border rounded p-2"
                                   placeholder="Введите сообщение...">
                            <button class="bg-blue-500 text-white px-4 rounded">
                                Отправить
                            </button>
                        </div>
                    </form>
                </div>

            @else
                <div class="flex items-center justify-center h-full text-gray-400">
                    Выбери обращение
                </div>
            @endif

        </div>

        <!-- 3. ПРАВАЯ ПАНЕЛЬ -->
        <div class="w-72 border-l bg-gray-50 p-4">

            @if($selected)

                @php
                    $status = $selected->status;
                @endphp

                    <!-- 📌 ID -->
                <div class="mb-4">
                    <div class="text-sm text-gray-500">ID</div>
                    <div class="font-bold">#{{ $selected->id }}</div>
                </div>

                <!-- 📊 Статус -->
                <div class="mb-4">
                    <div class="text-sm text-gray-500">Статус</div>

                    <span class="text-xs px-2 py-1 rounded {{ $status->tailwind() }}">
                {{ $status->label() }}
            </span>

                </div>

                <!-- ⚙️ УПРАВЛЕНИЕ -->
                <div class="space-y-2">

                    {{-- TAKE --}}
                    <form method="POST" action="{{ route('operator.complaints.take', $selected) }}">
                        @csrf
                        <button
                            class="w-full p-2 text-white rounded
                    {{ $status === ComplaintStatus::NEW
                        ? 'bg-green-500 hover:bg-green-600'
                        : 'bg-gray-300 cursor-not-allowed' }}"
                            {{ $status !== ComplaintStatus::NEW ? 'disabled' : '' }}>
                            Взять
                        </button>
                    </form>

                    {{-- REJECT --}}
                    <form method="POST" action="{{ route('operator.complaints.reject', $selected) }}">
                        @csrf
                        <button
                            class="w-full p-2 text-white rounded
                    {{ in_array($status, [ComplaintStatus::NEW, ComplaintStatus::IN_PROGRESS])
                        ? 'bg-red-500 hover:bg-red-600'
                        : 'bg-gray-300 cursor-not-allowed' }}"
                            {{ !in_array($status, [ComplaintStatus::NEW, ComplaintStatus::IN_PROGRESS]) ? 'disabled' : '' }}>
                            Отклонить
                        </button>
                    </form>

                    {{-- CLOSE --}}
                    <form method="POST" action="{{ route('operator.complaints.close', $selected) }}">
                        @csrf
                        <button
                            class="w-full p-2 text-white rounded
                    {{ $status === ComplaintStatus::IN_PROGRESS
                        ? 'bg-gray-700 hover:bg-gray-800'
                        : 'bg-gray-300 cursor-not-allowed' }}"
                            {{ $status !== ComplaintStatus::IN_PROGRESS ? 'disabled' : '' }}>
                            Закрыть
                        </button>
                    </form>

                </div>

            @endif

        </div>

    </div>
    <script>
        async function fetchComplaints() {
            try {
                const res = await fetch('/api/complaints');

                if (!res.ok) {
                    console.error('HTTP ERROR', res.status);
                    return;
                }

                const complaints = await res.json();
                const container = document.getElementById('complaints-list');
                if (!container) return;

                const selectedId = new URLSearchParams(window.location.search).get('selected');

                let html = '';

                complaints.forEach(c => {

                    const isSelected = c.id == selectedId;

                    html += `
                <a href="?selected=${c.id}"
                   class="block p-3 border-b transition
                   ${isSelected ? 'bg-blue-50 border-l-4 border-blue-500' : 'hover:bg-gray-100'}">

                    <div class="flex justify-between items-center">

                        <div class="font-semibold">#${c.id}</div>

                        <div class="text-xs px-2 py-0.5 rounded ${c.status_color}">
                            ${c.status_label}
                        </div>

                    </div>

                    <div class="text-sm text-gray-500">
                        ${c.text ?? ''}
                    </div>

                </a>
            `;
                });

                container.innerHTML = html;

            } catch (e) {
                console.error('FETCH ERROR', e);
            }
        }

        setInterval(fetchComplaints, 3000);
    </script>
    <script>
        let lastMessageId = {{ $selected?->messages->last()?->id ?? 0 }};
        const complaintId = {{ $selected?->id ?? 0 }};

        async function fetchMessages() {
            if (!complaintId) return;

            const chat = document.getElementById('chat');
            if (!chat) return;

            try {
                const res = await fetch(`/api/complaints/${complaintId}/messages`);

                if (!res.ok) {
                    console.error('HTTP ERROR', res.status);
                    return;
                }

                const messages = await res.json();
                if (!messages.length) return;

                messages.forEach(msg => {

                    if (msg.id <= lastMessageId) return;

                    lastMessageId = msg.id;

                    const isOperator = msg.operator_id !== null;

                    let attachmentsHtml = '';

                    if (msg.attachments?.length) {
                        msg.attachments.forEach(file => {
                            if (file.mime_type.startsWith('image/')) {
                                attachmentsHtml += `<img src="/storage/${file.path}" class="rounded max-w-[200px] mb-1">`;
                            }
                        });
                    }

                    const html = `
                <div class="flex ${isOperator ? 'justify-end' : 'justify-start'}">
                    <div class="max-w-xs px-3 py-2 rounded-lg text-sm
                        ${isOperator
                        ? 'bg-blue-500 text-white rounded-br-none'
                        : 'bg-gray-200 text-gray-800 rounded-bl-none'}">

                        ${attachmentsHtml}
                        ${msg.text ?? ''}

                        <div class="text-[10px] mt-1 opacity-70 text-right">
                            ${new Date(msg.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}
                        </div>
                    </div>
                </div>
            `;

                    chat.insertAdjacentHTML('beforeend', html);
                });

                chat.scrollTop = chat.scrollHeight;

            } catch (e) {
                console.error('FETCH ERROR', e);
            }
        }

        setInterval(fetchMessages, 2000);
    </script>

@endsection

