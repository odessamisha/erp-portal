<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Вход в личный кабинет</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 flex items-center justify-center min-h-screen p-4">

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 max-w-md w-full p-8">
    <h1 class="text-xl font-bold text-gray-900 mb-2">Вход в кабинет клиента</h1>
    <p class="text-sm text-gray-500 mb-6">Введите ваш персональный ключ доступа или перейдите по ссылке от менеджера.</p>

    <form action="{{ route('client.portal.auth') }}" method="POST">
        @csrf
        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Токен доступа</label>
            <input type="text" name="token" value="{{ old('token') }}" required placeholder="Например: a8f9d2..."
                   class="w-full border border-gray-300 rounded-xl px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500">
            @error('token')
                <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit"
                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2.5 rounded-xl transition">
            Войти
        </button>
    </form>
</div>

</body>
</html>
