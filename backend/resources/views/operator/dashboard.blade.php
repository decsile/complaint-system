@extends('layouts.operator')

@section('header')
    <h2 style="margin:0;">Dashboard</h2>
@endsection

@section('content')

    <div style="padding:30px;">

        <!-- 🔥 GRID -->
        <div style="
        display:grid;
        grid-template-columns: repeat(4, 1fr);
        gap:20px;
    ">

            <!-- TODAY -->
            <div style="
            background:white;
            border:1px solid #e2e8f0;
            border-radius:12px;
            padding:20px;
        ">
                <div style="color:#64748b; font-size:14px;">Сегодня</div>

                <div style="
                font-size:32px;
                font-weight:bold;
                margin-top:10px;
            ">
                    {{ $todayCount }}
                </div>
            </div>

            <!-- MONTH -->
            <div style="
            background:white;
            border:1px solid #e2e8f0;
            border-radius:12px;
            padding:20px;
        ">
                <div style="color:#64748b; font-size:14px;">За месяц</div>

                <div style="
                font-size:32px;
                font-weight:bold;
                margin-top:10px;
            ">
                    {{ $monthCount }}
                </div>
            </div>

            <!-- IN PROGRESS -->
            <div style="
            background:white;
            border:1px solid #e2e8f0;
            border-radius:12px;
            padding:20px;
        ">
                <div style="color:#64748b; font-size:14px;">В работе</div>

                <div style="
                font-size:32px;
                font-weight:bold;
                margin-top:10px;
                color:#f59e0b;
            ">
                    {{ $inProgressCount }}
                </div>
            </div>

            <!-- NEW -->
            <div style="
            background:white;
            border:1px solid #e2e8f0;
            border-radius:12px;
            padding:20px;
        ">
                <div style="color:#64748b; font-size:14px;">Новые</div>

                <div style="
                font-size:32px;
                font-weight:bold;
                margin-top:10px;
                color:#ef4444;
            ">
                    {{ $newCount }}
                </div>
            </div>

        </div>

        <!-- 🔥 ДОПОЛНИТЕЛЬНЫЙ БЛОК -->
        <div style="
        margin-top:30px;
        background:white;
        border:1px solid #e2e8f0;
        border-radius:12px;
        padding:20px;
    ">

            <h3 style="margin-bottom:10px;">Общая ситуация</h3>

            <div style="color:#64748b;">
                Сейчас в системе:
                <b>{{ $newCount }}</b> новых заявок и
                <b>{{ $inProgressCount }}</b> в работе.
            </div>

        </div>

    </div>

@endsection
