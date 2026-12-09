@extends('layouts.app')
@section('title', 'Panel')
@section('heading', 'Panel')
@section('actions')<a href="{{ route('queries.create') }}" class="btn btn-primary btn-sm">Nueva consulta</a>@endsection

@section('content')
    @if ($sources === 0)
        <div class="mb-6 rounded-lg border border-signal-300 bg-signal-400/10 px-4 py-3 text-sm text-signal-600">
            Aún no tiene fuentes de datos asignadas. Pida a un administrador que le dé acceso.
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @php
            $cards = [
                ['Consultas', number_format($kpis['total']), 'text-ink-900', '#2f6bf0', 'M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z'],
                ['Tasa de éxito', $kpis['success_rate'].' %', 'text-brand-600', '#16a34a', 'M5 13l4 4L19 7'],
                ['Rechazadas por validación', number_format($kpis['rejected']), 'text-signal-600', '#f59e0b', 'M12 9v4m0 4h.01M10.3 3.9L2.4 18a2 2 0 001.7 3h15.8a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z'],
                ['Tiempo medio de IA', number_format($kpis['avg_ai_ms']).' ms', 'text-ink-900', '#22a6c8', 'M12 8v4l3 3M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['Costo estimado', 'US$ '.number_format($kpis['cost'], 3), 'text-ink-900', '#7c5cf0', 'M12 2v20M17 6H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6'],
            ];
        @endphp
        @foreach ($cards as [$label, $value, $color, $accent, $icon])
            <div class="card card-pad kpi" style="--kpi: {{ $accent }}">
                <div class="flex items-center gap-3">
                    <span class="kpi-icon"><svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg></span>
                    <div class="text-[13px] font-semibold leading-tight text-ink-500">{{ $label }}</div>
                </div>
                <div class="mt-4 text-3xl font-extrabold tracking-tight tabular-nums {{ $color }}">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="card card-pad lg:col-span-2">
            <h2 class="mb-4 text-sm font-bold text-ink-900">Consultas de los últimos 14 días</h2>
            <div class="h-64"><canvas id="chartDays"></canvas></div>
        </div>
        <div class="card card-pad">
            <h2 class="mb-4 text-sm font-bold text-ink-900">Resultado de las consultas</h2>
            <div class="h-64"><canvas id="chartStatus"></canvas></div>
        </div>
    </div>

    <div class="card mt-6 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4">
            <h2 class="text-sm font-semibold text-ink-900">Consultas recientes</h2>
            <a href="{{ route('queries.index') }}" class="text-sm font-semibold text-brand-600 hover:underline">Ver historial</a>
        </div>
        <div class="scroll-x">
            <table class="tbl">
                <thead><tr><th>Pregunta</th><th>Fuente</th>@if(auth()->user()->isAdmin())<th>Usuario</th>@endif<th>Estado</th><th class="num">Filas</th><th>Fecha</th></tr></thead>
                <tbody>
                @forelse ($recent as $q)
                    <tr>
                        <td class="max-w-md"><a class="font-medium text-ink-900 hover:text-brand-600" href="{{ route('queries.show', $q) }}">{{ \Illuminate\Support\Str::limit($q->question, 90) }}</a></td>
                        <td>{{ $q->dataSource?->name }}</td>
                        @if(auth()->user()->isAdmin())<td>{{ $q->user?->name }}</td>@endif
                        <td>@include('partials.status', ['status' => $q->status, 'label' => $q->statusLabel()])</td>
                        <td class="num">{{ $q->row_count }}</td>
                        <td class="whitespace-nowrap text-ink-500">{{ $q->created_at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-10 text-center text-ink-500">Todavía no hay consultas. <a class="font-semibold text-brand-600" href="{{ route('queries.create') }}">Haga la primera</a>.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const days = @json($days);
    new Chart(document.getElementById('chartDays'), {
        type: 'bar',
        data: { labels: days.map(d => d.date.slice(5)), datasets: [
            { label: 'Exitosas', data: days.map(d => d.ok), backgroundColor: '#2f6bf0', borderRadius: 6, stack: 's' },
            { label: 'Con problemas', data: days.map(d => d.total - d.ok), backgroundColor: '#f59e0b', borderRadius: 4, stack: 's' },
        ] },
        options: { responsive: true, maintainAspectRatio: false, scales: { x: { stacked: true, grid: { display: false } }, y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, border: { display: false } } }, plugins: { legend: { position: 'bottom' } } }
    });
    const status = @json($byStatus);
    const labels = { success: 'Exitosa', rejected: 'Rechazada', exec_error: 'Error de ejecución', ai_error: 'Error de IA', no_sql: 'Sin SQL', pending: 'Pendiente' };
    const colors = { success: '#2f6bf0', rejected: '#f59e0b', exec_error: '#dc2626', ai_error: '#7c3aed', no_sql: '#7f8ca5', pending: '#d3dae7' };
    const keys = Object.keys(status);
    new Chart(document.getElementById('chartStatus'), {
        type: 'doughnut',
        data: { labels: keys.map(k => labels[k] || k), datasets: [{ data: keys.map(k => status[k]), backgroundColor: keys.map(k => colors[k] || '#999'), borderWidth: 0 }] },
        options: { responsive: true, maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' } } }
    });
</script>
@endpush
