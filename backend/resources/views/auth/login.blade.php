<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
</head>

<body style="
    margin:0;
    height:100vh;
    display:flex;
    align-items:center;
    justify-content:center;
    background:#f8fafc;
    font-family:sans-serif;
">

<div style="
    width:360px;
    padding:30px;
    background:white;
    border:1px solid #e2e8f0;
    border-radius:12px;
">

    <h2 style="margin-bottom:10px;">Чат-бот Министерства Здравоохранения РБ</h2>
    <h3 style="margin-bottom:20px;">Вход</h3>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- LOGIN -->
        <div style="margin-bottom:15px;">
            <label>Логин</label>
            <input name="login"
                   value="{{ old('login') }}"
                   required autofocus
                   style="
                        width:100%;
                        padding:10px;
                        border:1px solid #e2e8f0;
                        border-radius:6px;
                        margin-top:5px;
                   ">
            @error('login')
            <div style="color:red; font-size:12px;">{{ $message }}</div>
            @enderror
        </div>

        <!-- PASSWORD -->
        <div style="margin-bottom:15px;">
            <label>Пароль</label>
            <input type="password"
                   name="password"
                   required
                   style="
                        width:100%;
                        padding:10px;
                        border:1px solid #e2e8f0;
                        border-radius:6px;
                        margin-top:5px;
                   ">
            @error('password')
            <div style="color:red; font-size:12px;">{{ $message }}</div>
            @enderror
        </div>

        <!-- BUTTON -->
        <button style="
            width:100%;
            padding:12px;
            background:#3b82f6;
            color:white;
            border:none;
            border-radius:6px;
            cursor:pointer;
        ">
            Войти
        </button>

    </form>

</div>

</body>
</html>
