<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · QueryBI AI</title>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: {
            fontFamily: { sans: ['"Manrope"', 'ui-sans-serif', 'system-ui'], mono: ['"JetBrains Mono"', 'ui-monospace'] },
            colors: {
                ink: { 50:'#f5f7fb', 100:'#e8ecf4', 200:'#d3dae7', 300:'#aab5c9', 400:'#7f8ca5', 500:'#5d6b85', 600:'#455169', 700:'#313c52', 800:'#1e2740', 900:'#121a2e', 950:'#0a1020' },
                brand: { 50:'#eef4ff', 100:'#dbe7ff', 200:'#bcd2ff', 300:'#8db3ff', 400:'#5b8cff', 500:'#2f6bf0', 600:'#2455d3', 700:'#1f45ab', 800:'#1c3a87', 900:'#1a336b' },
                signal: { 300:'#fcd34d', 400:'#fbbf24', 500:'#f59e0b', 600:'#b45309' },
            } } } };
    </script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="h-full bg-ink-950 font-sans antialiased">
<div class="grid min-h-full lg:grid-cols-[1.1fr_1fr]">
    <section class="relative hidden overflow-hidden bg-ink-900 p-12 text-ink-200 lg:flex lg:flex-col lg:justify-between">
        <div class="aurora aurora-a"></div>
        <div class="aurora aurora-b"></div>
        <div class="grid-bg absolute inset-0 opacity-60"></div>

        <div class="relative flex items-center gap-3">
            <span class="logo-mark grid h-10 w-10 place-items-center rounded-xl font-mono font-medium text-white">Q</span>
            <span class="text-lg font-bold text-white">QueryBI <span class="text-signal-400">AI</span></span>
        </div>

        <div class="relative max-w-xl">
            <h2 class="text-4xl font-extrabold leading-[1.1] tracking-tight text-white">Pregunte a sus datos como le preguntaría a un colega.</h2>
            <p class="mt-4 max-w-md text-[15px] leading-relaxed text-ink-300">Escriba la pregunta en español. La IA propone el SQL, el validador lo revisa y la base responde en solo lectura.</p>

            <div class="demo mt-9 p-5 font-mono text-[13px] leading-relaxed" aria-hidden="true">
                <div class="text-ink-300"><span class="text-brand-300">›</span> <span class="demo-q">¿Cuánto vendimos por ciudad?</span></div>
                <div class="mt-3 text-brand-300 demo-line" style="animation-delay:2.7s">SELECT <span class="text-white">c.ciudad</span>, SUM(<span class="text-white">v.total</span>)</div>
                <div class="text-brand-300 demo-line" style="animation-delay:3s">FROM <span class="text-white">ventas v</span> JOIN <span class="text-white">clientes c</span></div>
                <div class="text-brand-300 demo-line" style="animation-delay:3.3s">&nbsp;&nbsp;ON <span class="text-white">c.id_cliente = v.id_cliente</span></div>
                <div class="text-brand-300 demo-line" style="animation-delay:3.6s">GROUP BY <span class="text-white">c.ciudad</span></div>

                <div class="mt-4 flex flex-wrap gap-2 font-sans text-[11px] font-semibold">
                    <span class="demo-chip rounded-full bg-emerald-400/15 px-2.5 py-1 text-emerald-300" style="animation-delay:4.1s">Solo SELECT</span>
                    <span class="demo-chip rounded-full bg-emerald-400/15 px-2.5 py-1 text-emerald-300" style="animation-delay:4.3s">Tablas existentes</span>
                    <span class="demo-chip rounded-full bg-emerald-400/15 px-2.5 py-1 text-emerald-300" style="animation-delay:4.5s">Campos existentes</span>
                </div>

                <div class="mt-5 space-y-2 font-sans text-[11px] text-ink-300">
                    <div class="flex items-center gap-3"><span class="w-16 shrink-0">Chimbote</span><span class="demo-bar h-2.5 w-full max-w-[16rem] rounded-full bg-gradient-to-r from-brand-500 to-cyan-400" style="animation-delay:5s"></span></div>
                    <div class="flex items-center gap-3"><span class="w-16 shrink-0">Trujillo</span><span class="demo-bar h-2.5 w-[72%] max-w-[11.5rem] rounded-full bg-gradient-to-r from-brand-500 to-cyan-400" style="animation-delay:5.15s"></span></div>
                    <div class="flex items-center gap-3"><span class="w-16 shrink-0">Lima</span><span class="demo-bar h-2.5 w-[48%] max-w-[7.5rem] rounded-full bg-gradient-to-r from-brand-500 to-cyan-400" style="animation-delay:5.3s"></span></div>
                </div>
            </div>
        </div>

        <p class="relative text-xs text-ink-400">La IA propone, el validador decide, la base responde en solo lectura.</p>
    </section>

    <section class="flex items-center justify-center bg-ink-50 px-6 py-12">
        <div class="w-full max-w-sm">
            <div class="mb-10 flex items-center gap-3 lg:hidden">
                <span class="logo-mark grid h-10 w-10 place-items-center rounded-xl font-mono font-medium text-white">Q</span>
                <span class="text-lg font-bold text-ink-900">QueryBI <span class="text-signal-500">AI</span></span>
            </div>
            @yield('content')
        </div>
    </section>
</div>
</body>
</html>
