@extends('layouts.operator')

@section('header')

@endsection

@section('content')

    <div style="display:flex; height:calc(100vh - 60px);">

        <!-- 🔥 SIDEBAR -->
        <div style="
        width:320px;
        border-right:1px solid #e2e8f0;
        background:white;
        overflow-y:auto;
    " id="complaintsList"></div>

        <!-- 🔥 CHAT -->
        <div style="flex:1; display:flex; flex-direction:column;">

            <!-- HEADER -->
            <div id="chatHeader" style="
            padding:15px;
            border-bottom:1px solid #e2e8f0;
            background:white;
        ">
                Выберите заявку
            </div>

            <!-- MESSAGES -->
            <div id="chat" style="
            flex:1;
            padding:20px;
            overflow-y:auto;
            background:#f8fafc;
            display:flex;
            flex-direction:column;
            gap:10px;
        "></div>

            <!-- INPUT -->
            <div id="chatInput" style="
            padding:15px;
            border-top:1px solid #e2e8f0;
            background:white;
        "></div>

        </div>
        <div class="space-y-2">

            {{-- TAKE --}}
            <form method="POST" action="{{ route('operator.complaints.take', $complaint) }}">
                @csrf
                <button
                    class="w-full p-2 text-white
            {{ $complaint->status === 'new' ? 'bg-green-500 hover:bg-green-600' : 'bg-gray-300 cursor-not-allowed' }}"
                    {{ $complaint->status !== 'new' ? 'disabled' : '' }}>
                    Взять в работу
                </button>
            </form>

            {{-- REJECT --}}
            <form method="POST" action="{{ route('operator.complaints.reject', $complaint) }}">
                @csrf
                <button
                    class="w-full p-2 text-white
            {{ in_array($complaint->status, ['new','taken']) ? 'bg-red-500 hover:bg-red-600' : 'bg-gray-300 cursor-not-allowed' }}"
                    {{ !in_array($complaint->status, ['new','taken']) ? 'disabled' : '' }}>
                    Отклонить
                </button>
            </form>

            {{-- CLOSE --}}
            <form method="POST" action="{{ route('operator.complaints.close', $complaint) }}">
                @csrf
                <button
                    class="w-full p-2 text-white
            {{ $complaint->status === 'taken' ? 'bg-gray-700 hover:bg-gray-800' : 'bg-gray-300 cursor-not-allowed' }}"
                    {{ $complaint->status !== 'taken' ? 'disabled' : '' }}>
                    Закрыть
                </button>
            </form>

        </div>
    </div>

    <script>
        const chatEl = document.getElementById('chat');
        const listEl = document.getElementById('complaintsList');
        const headerEl = document.getElementById('chatHeader');
        const inputEl = document.getElementById('chatInput');

        let currentComplaint = null;

        // ========================
        // LOAD COMPLAINTS
        // ========================
        async function loadComplaints() {
            const res = await fetch('/api/complaints');
            const data = await res.json();

            listEl.innerHTML = data.map(c => `
        <div onclick="openComplaint(${c.id})"
             style="
                padding:15px;
                border-bottom:1px solid #e2e8f0;
                cursor:pointer;
             "
             onmouseover="this.style.background='#f1f5f9'"
             onmouseout="this.style.background='white'"
        >
            <div><b>#${c.id}</b></div>
            <div style="font-size:12px; color:#64748b;">
                ${c.status}
            </div>
        </div>
    `).join('');
        }

        // ========================
        // OPEN COMPLAINT
        // ========================
        async function openComplaint(id) {
            currentComplaint = id;

            loadMessages();
            loadHeader();
        }

        // ========================
        // HEADER
        // ========================
        async function loadHeader() {
            const res = await fetch('/api/complaints');
            const list = await res.json();
            const c = list.find(i => i.id === currentComplaint);

            headerEl.innerHTML = `
        <b>#${c.id}</b> — ${c.status}
    `;
        }

        // ========================
        // MESSAGES
        // ========================
        async function loadMessages() {
            if (!currentComplaint) return;

            const res = await fetch(`/api/complaints/${currentComplaint}/messages`);
            const messages = await res.json();

            chatEl.innerHTML = messages.map(m => `
        <div style="
            display:flex;
            flex-direction:column;
            align-items:${m.sender_type === 'operator' ? 'flex-end' : 'flex-start'};
        ">
            <div style="
                max-width:60%;
                padding:12px;
                border-radius:12px;
                background:${m.sender_type === 'operator' ? '#3b82f6' : 'white'};
                color:${m.sender_type === 'operator' ? 'white' : 'black'};
                border:1px solid #e2e8f0;
            ">
                ${m.text ?? ''}

                ${m.file_path ? `
                    <div style="margin-top:5px;">
                        <a href="/storage/${m.file_path}" target="_blank">📎 файл</a>
                    </div>
                ` : ''}
            </div>

            <div style="font-size:10px; color:#64748b;">
                ${new Date(m.created_at).toLocaleTimeString()}
            </div>
        </div>
    `).join('');

            chatEl.scrollTop = chatEl.scrollHeight;

            renderInput();
        }

        // ========================
        // INPUT
        // ========================
        function renderInput() {
            if (!currentComplaint) return;

            inputEl.innerHTML = `
        <form onsubmit="sendMessage(event)" style="display:flex; gap:10px;">
            <input id="messageInput"
                   placeholder="Введите сообщение..."
                   style="
                        flex:1;
                        padding:12px;
                        border:1px solid #e2e8f0;
                        border-radius:8px;
                   ">

            <button style="
                padding:12px 16px;
                background:#3b82f6;
                color:white;
                border:none;
                border-radius:8px;
            ">
                ➤
            </button>
        </form>
    `;
        }

        // ========================
        // SEND
        // ========================
        async function sendMessage(e) {
            e.preventDefault();

            const text = document.getElementById('messageInput').value;

            await fetch(`/operator/complaints/${currentComplaint}/reply`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ text })
            });

            document.getElementById('messageInput').value = '';
            loadMessages();
        }

        // ========================
        // INIT
        // ========================
        setInterval(loadComplaints, 3000);
        setInterval(loadMessages, 2000);

        loadComplaints();
    </script>

@endsection
