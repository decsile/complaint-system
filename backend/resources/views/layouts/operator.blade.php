<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Панель оператора</title>
    @vite('resources/css/app.css')
</head>
<body class="bg-gray-100">

<div class="flex h-screen">

    <!-- SIDEBAR -->
    <aside class="w-64 bg-gray-900 text-white flex flex-col">

        <div class="text-lg font-bold p-4 border-b border-gray-700">
            🛠 Панель оператора
        </div>

        <nav class="flex-1 p-3 space-y-2">

            <a href="{{ route('operator.dashboard') }}"
               class="flex items-center gap-2 px-4 py-2 rounded-lg transition font-medium
       {{ request()->routeIs('operator.dashboard')
            ? 'bg-blue-600 text-white shadow'
            : 'text-gray-300 hover:bg-gray-800 hover:text-white' }}">
                📊 <span>Главная</span>
            </a>

            <a href="{{ route('operator.complaints.index') }}"
               class="flex items-center gap-2 px-4 py-2 rounded-lg transition font-medium
       {{ request()->routeIs('operator.complaints.*')
            ? 'bg-blue-600 text-white shadow'
            : 'text-gray-300 hover:bg-gray-800 hover:text-white' }}">
                💬 <span>Обращения</span>
            </a>

            <a href="{{ route('operator.users.index') }}"
               class="flex items-center gap-2 px-4 py-2 rounded-lg transition font-medium
       {{ request()->routeIs('operator.users.*')
            ? 'bg-blue-600 text-white shadow'
            : 'text-gray-300 hover:bg-gray-800 hover:text-white' }}">
                👤 <span>Пользователи</span>
            </a>

        </nav>

        <div class="p-4 border-t border-gray-700 text-sm text-gray-400">
            Онлайн: {{ auth()->user()->name ?? 'Оператор' }}
        </div>

    </aside>

    <!-- CONTENT -->
    <div class="flex-1 flex flex-col">

        <div class="h-14 bg-white border-b flex items-center px-4">
            @yield('title', 'Панель')
        </div>

        <div class="flex-1 flex overflow-hidden">
            @yield('content')
        </div>

    </div>

</div>

</body>
</html>
