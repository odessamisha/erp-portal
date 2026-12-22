<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Личный кабинет — {{ $client->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50/80 text-slate-800 antialiased min-h-screen flex flex-col">

<!-- Верхняя шапка с логотипом -->
<header class="bg-white/90 backdrop-blur-md border-b border-slate-200/80 sticky top-0 z-30">
    <div class="max-w-3xl mx-auto px-4 h-14 flex items-center justify-between">
        <!-- Логотип и название сервиса -->
        <a href="{{ route('client.portal', $client->access_token) }}" class="flex items-center gap-2.5 group">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-indigo-600 to-blue-500 flex items-center justify-center text-white shadow-sm group-hover:shadow transition">
                <!-- Замените на ваш <img src="/logo.svg" ...> при необходимости -->
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
            </div>
            <span class="font-bold text-slate-900 tracking-tight text-base">
                {{ config('app.name', 'ClientPortal') }}
            </span>
        </a>

        <!-- Правая часть шапки: Кнопка техподдержки -->
        <div class="flex items-center gap-3">
            <x-support-dropdown :client="$client" />
        </div>
    </div>
</header>

<!-- Основной компактный контейнер -->
<main class="max-w-3xl w-full mx-auto px-4 py-6 flex-1">

    @if(session('success'))
        <div class="mb-4 px-3.5 py-2.5 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-700 text-xs font-medium flex items-center gap-2">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
            {{ session('success') }}
        </div>
    @endif

    <!-- Карточка клиента и баланса -->
    <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 p-5 mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <!-- Аватар с инициалами клиента -->
            <div class="w-11 h-11 rounded-full bg-slate-100 border border-slate-200/80 flex items-center justify-center text-slate-600 font-bold text-sm shrink-0">
                {{ mb_strtoupper(mb_substr($client->name, 0, 2)) }}
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-base font-bold text-slate-900 leading-tight">{{ $client->name }}</h1>
                    <span class="text-[11px] font-medium px-2 py-0.5 rounded-full bg-slate-100 text-slate-500">
                        ID {{ $client->id }}
                    </span>
                </div>
                <p class="text-xs text-slate-400 mt-0.5">{{ $client->email ?? 'Персональный кабинет' }}</p>
            </div>
        </div>

        <!-- Блок баланса и кнопка оплаты -->
        <div class="flex items-center justify-between sm:justify-end gap-4 pt-3 sm:pt-0 border-t sm:border-t-0 border-slate-100">
            <div class="text-left sm:text-right">
                <span class="text-[11px] font-medium text-slate-400 uppercase tracking-wider block">Баланс</span>
                <span class="text-xl font-bold tabular-nums tracking-tight {{ $client->balance < 0 ? 'text-rose-600' : 'text-slate-900' }}">
                    {{ number_format($client->balance, 0, ',', ' ') }} ₽
                </span>
            </div>

           
        </div>
    </div>

    <!-- Две компактные таблицы в ряд -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">

        <!-- Карточка заказов -->
        <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700">Заказы</h2>
                </div>
                <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-slate-200/70 text-slate-600">
                    {{ $client->incomings->count() }}
                </span>
            </div>

            @if($client->incomings->isEmpty())
                <div class="p-6 text-center text-xs text-slate-400">
                    Заказов пока нет
                </div>
            @else
                <div class="overflow-x-auto max-h-72 overflow-y-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="sticky top-0 bg-white/95 backdrop-blur-xs border-b border-slate-100">
                        <tr class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider">
                            <th class="py-2 pl-4 pr-2">№</th>
                            <th class="py-2 px-2">Дата</th>
                            <th class="py-2 px-2">Статус</th>
                            <th class="py-2 pl-2 pr-4 text-right">Сумма</th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                        @foreach($client->incomings as $order)
                            <tr class="hover:bg-slate-50/90 transition-colors">
                                <td class="py-2 pl-4 pr-2 font-semibold text-slate-800 whitespace-nowrap tabular-nums">
                                    #{{ $order->id }}
                                </td>
                                <td class="py-2 px-2 text-slate-400 whitespace-nowrap tabular-nums">
                                    {{ $order->created_at->format('d.m.y') }}
                                </td>
                                <td class="py-2 px-2 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-medium bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/15">
                                        {{ $order->status }}
                                    </span>
                                </td>
                                <td class="py-2 pl-2 pr-4 text-right font-semibold text-slate-900 whitespace-nowrap tabular-nums">
                                    {{ number_format($order->total, 0, ',', ' ') }} ₽
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Карточка платежей -->
        <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                    </svg>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700">Платежи</h2>
                </div>
                <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-slate-200/70 text-slate-600">
                    {{ $client->payrolls->count() }}
                </span>
            </div>

            @if($client->payrolls->isEmpty())
                <div class="p-6 text-center text-xs text-slate-400">
                    Платежей пока нет
                </div>
            @else
                <div class="overflow-x-auto max-h-72 overflow-y-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="sticky top-0 bg-white/95 backdrop-blur-xs border-b border-slate-100">
                        <tr class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider">
                            <th class="py-2 pl-4 pr-2">Дата</th>
                            <th class="py-2 px-2">Способ</th>
                            <th class="py-2 pl-2 pr-4 text-right">Сумма</th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                        @foreach($client->payrolls as $payment)
                            <tr class="hover:bg-slate-50/90 transition-colors">
                                <td class="py-2 pl-4 pr-2 text-slate-400 whitespace-nowrap tabular-nums">
                                    {{ $payment->created_at->format('d.m.y H:i') }}
                                </td>
                                <td class="py-2 px-2 text-slate-600 truncate max-w-[100px]">
                                    {{ $payment->method ?? 'Онлайн' }}
                                </td>
                                <td class="py-2 pl-2 pr-4 text-right font-semibold text-emerald-600 whitespace-nowrap tabular-nums">
                                    +{{ number_format($payment->amount, 0, ',', ' ') }} ₽
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

    </div>
</main>

<!-- Ненавязчивый футер -->
<footer class="max-w-3xl w-full mx-auto px-4 py-4 text-center text-[11px] text-slate-400">
    Доступ по персональной ссылке • {{ config('app.name', 'ClientPortal') }}
</footer>

@stack('scripts')
</body>
</html>
