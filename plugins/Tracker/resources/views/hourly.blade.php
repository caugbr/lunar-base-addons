@extends('admin.layout')

@section('header_title', 'Tracker: Acessos por Horário')
@section('header_subtitle', "Distribuição de acessos das 00h às 23h (Últimos {$days} dias)")

@push('styles')
    <link rel="stylesheet" href="{{ asset('tracker/css/tracker.css') }}">
@endpush

@section('content')
<link rel="stylesheet" href="{{ asset('tracker/css/tracker.css') }}">

<div class="admin-card">
    <div class="admin-card-header">
        <h2><x-lucide-clock class="lucid-icon" /> Picos de Visitação por Horário</h2>
        <a href="{{ route('admin.tracker.index') }}" class="admin-btn admin-btn-secondary">
            <x-lucide-arrow-left class="lucid-icon" /> <span>Voltar</span>
        </a>
    </div>

    <form method="GET" action="{{ route('admin.tracker.hourly') }}" class="admin-filters">
        <div class="admin-filters-row">
            <div class="admin-filter-group">
                <div class="tracker-filter-days-group">
                    <span class="tracker-filter-days-label">Últimos</span>
                    <input type="number" name="days" value="{{ $days }}" min="1" max="365" class="admin-filter-input tracker-input-days">
                    <span class="tracker-filter-days-label">dias</span>
                </div>
            </div>
            <div class="admin-filter-actions">
                <button type="submit" class="admin-btn admin-btn-primary">
                    <x-lucide-filter class="lucid-icon" /> Filtrar
                </button>
            </div>
        </div>
    </form>

    {{-- Cards Resumo do Horário --}}
    <div class="tracker-hourly-summary-grid">
        <div class="tracker-hourly-summary-box">
            <span class="tracker-hourly-box-label">Total de Visitas no Período</span>
            <div class="tracker-hourly-box-value">
                {{ number_format($totalPeriodViews, 0, ',', '.') }}
            </div>
        </div>
        <div class="tracker-hourly-summary-box peak">
            <span class="tracker-hourly-box-label peak">Horário de Maior Pico</span>
            <div class="tracker-hourly-box-value peak">
                {{ $peakHour }} ({{ number_format($hourlyData[$peakHour] ?? 0, 0, ',', '.') }} acessos)
            </div>
        </div>
    </div>

    {{-- Gráfico em Linha --}}
    <div class="tracker-mb-30">
        <x-chart
            id="chart-hourly-detail"
            type="line"
            label="Acessos por Horário"
            :labels="array_keys($hourlyData)"
            :data="array_values($hourlyData)"
            :height="320"
        />
    </div>

    {{-- Tabela Detalhada das 24h --}}
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Faixa de Horário</th>
                    <th class="tracker-text-right">Total de Acessos</th>
                    <th class="tracker-text-right">% do Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($hourlyData as $hour => $total)
                @php
                    $percentage = $totalPeriodViews > 0 ? ($total / $totalPeriodViews) * 100 : 0;
                    $isPeak = ($hour === $peakHour && $total > 0);
                @endphp
                <tr class="{{ $isPeak ? 'tracker-row-peak' : '' }}">
                    <td>
                        <strong>{{ $hour }} até {{ sprintf('%02dh59', (int)$hour) }}</strong>
                        @if($isPeak)
                            <span class="tracker-peak-badge">Pico</span>
                        @endif
                    </td>
                    <td class="tracker-text-right tracker-font-semibold {{ $isPeak ? 'tracker-text-peak' : 'tracker-text-dark' }}">
                        {{ number_format($total, 0, ',', '.') }}
                    </td>
                    <td class="tracker-text-right tracker-text-muted">
                        {{ number_format($percentage, 1, ',', '.') }}%
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
