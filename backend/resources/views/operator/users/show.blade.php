@extends('layouts.operator')

@section('header')
    <h2>Пользователь</h2>
@endsection

@section('content')

    <div style="padding:20px;">

        <div style="margin-bottom:20px;">
            <h3>{{ $user->full_name ?? 'Без имени' }}</h3>
            <div>Телефон: {{ $user->phone ?? '-' }}</div>
            <div>Дата рождения: {{ $user->birth_date ?? '-' }}</div>
            <div>Заявок: {{ $user->complaints_count }}</div>
        </div>

        <h3>Заявки</h3>

        @foreach($user->complaints as $complaint)
            <div style="
            padding:10px;
            border-bottom:1px solid #1e293b;
        ">
                <a href="{{ route('operator.complaints.show', $complaint->id) }}"
                   style="color:white; text-decoration:none;">

                    #{{ $complaint->id }}
                    <span style="margin-left:10px;">
                    {{ $complaint->status->label() }}
                </span>

                </a>
            </div>
        @endforeach

    </div>

@endsection
