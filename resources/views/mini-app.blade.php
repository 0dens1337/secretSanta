<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Тайный Санта — праздничная жеребьёвка</title>
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f8f5ef] text-[#24382d] antialiased">
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
        <div class="absolute -top-32 -left-28 h-96 w-96 rounded-full bg-[#ecd6b5]/35 blur-3xl"></div>
        <div class="absolute -right-32 bottom-0 h-96 w-96 rounded-full bg-[#a3bfa4]/25 blur-3xl"></div>
    </div>
    <main class="relative mx-auto flex max-w-5xl flex-col gap-9 px-5 pt-9 pb-20 sm:px-10 sm:pt-14">
        <header class="flex items-center justify-between gap-4">
            <a href="/" class="flex items-center gap-3 text-sm font-bold tracking-[0.18em] uppercase"><span class="grid h-11 w-11 place-items-center rounded-2xl bg-[#234735] text-2xl text-white shadow-lg">✳</span> Тайный Санта</a>
            <span class="rounded-full border border-[#d9dfd2] bg-white/75 px-4 py-2 text-xs font-medium text-[#688273]">Праздник начинается здесь</span>
        </header>
        <section class="relative overflow-hidden rounded-[2rem] bg-[#234735] px-7 py-12 text-white shadow-2xl shadow-[#234735]/15 sm:px-14 sm:py-16">
            <div class="absolute -top-16 -right-14 h-64 w-64 rounded-full border-[35px] border-white/5"></div>
            <div class="absolute right-10 -bottom-28 h-64 w-64 rounded-full bg-[#e1ad6f]/15 blur-2xl"></div>
            <div class="relative max-w-xl">
                <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-2 text-xs font-semibold tracking-[0.16em] uppercase">✦ Время дарить чудеса</span>
                <h1 class="mt-7 font-serif text-5xl leading-[1.05] tracking-tight sm:text-7xl">Немного тайны.<br><em class="text-[#f5c796]">Много тепла.</em></h1>
                <p class="mt-6 max-w-md text-base leading-relaxed text-[#d2e2d6]">Присоединяйтесь к жеребьёвке, оставьте пожелание и узнайте, для кого вы станете Тайным Сантой.</p>
            </div>
            <span class="absolute right-12 bottom-9 hidden rotate-12 text-8xl sm:block" aria-hidden="true">🎁</span>
        </section>
        <section class="flex flex-col gap-6">
            <div class="flex flex-wrap items-end justify-between gap-3"><div><p class="text-xs font-bold tracking-[0.2em] text-[#a37c5c] uppercase">Ваши события</p><h2 class="mt-2 font-serif text-3xl sm:text-4xl">Розыгрыши</h2></div><span class="text-sm text-[#7b8c80]">Выберите праздник по душе</span></div>
            <p id="message" class="hidden rounded-2xl bg-[#f6e6d9] px-5 py-4 text-sm text-[#7d4436]" role="alert"></p>
            <div id="draws" class="grid gap-5 sm:grid-cols-2"><div class="rounded-3xl border border-[#e8e4d9] bg-white p-8 text-[#708577]">Загружаем праздники…</div></div>
        </section>
        <footer class="border-t border-[#e2e3d9] pt-6 text-center text-xs text-[#89948a]">Сделано с теплом ✳ Тайный Санта</footer>
    </main>
</body>
</html>
