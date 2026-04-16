@extends('layouts.operator')

@section('header')
    <h2 style="margin:0;">Пользователи</h2>
@endsection

@section('content')

    <div style="display:flex; height:calc(100vh - 60px);">

        <!-- 🔥 USERS LIST -->
        <div style="
        width:300px;
        border-right:1px solid #e2e8f0;
        background:white;
        overflow-y:auto;
    ">
            @foreach($users as $user)
                <div onclick="location.href='{{ route('operator.users.show', $user->id) }}'"
                     style="
                    padding:15px;
                    border-bottom:1px solid #e2e8f0;
                    cursor:pointer;
                 "
                     onmouseover="this.style.background='#f1f5f9'"
                     onmouseout="this.style.background='white'"
                >
                    <div><b>{{ $user->full_name ?? 'Без имени' }}</b></div>

                    <div style="font-size:12px; color:#64748b;">
                        {{ $user->phone ?? '-' }}
                    </div>

                    <div style="font-size:12px;">
                        Заявок: {{ $user->complaints_count }}
                    </div>
                </div>
            @endforeach
        </div>

        <!-- 🔥 USER PROFILE -->
        <div style="flex:1; padding:20px;">

            <div style="
            background:white;
            border:1px solid #e2e8f0;
            border-radius:12px;
            padding:20px;
        ">
                <h3>{{ $user->full_name }}</h3>
                <div class="muted">Телефон: {{ $user->phone }}</div>
                <div class="muted">Дата рождения: {{ $user->birth_date }}</div>
            </div>

            <!-- 🔥 COMPLAINTS -->
            <div style="margin-top:20px;">
                <h3>Заявки</h3>

                @foreach($user->complaints as $c)
                    <div onclick="location.href='{{ route('operator.complaints.show', $c->id) }}'"
                         style="
                        padding:12px;
                        border-bottom:1px solid #e2e8f0;
                        cursor:pointer;
                        background:white;
                     "
                         onmouseover="this.style.background='#f1f5f9'"
                         onmouseout="this.style.background='white'"
                    >
                        <b>#{{ $c->id }}</b>
                        <span style="margin-left:10px;">
                        {{ $c->status->label() }}
                    </span>
                    </div>
                @endforeach

            </div>

        </div>

    </div>

@endsection
