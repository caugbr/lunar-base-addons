@extends('admin.layout')

@section('header_title', 'Tracking de acessos ao Site')
@section('header_subtitle', "Métricas de tráfego e visualizações (Últimos {$days} dias)")

@push('styles')
    <link rel="stylesheet" href="{{ asset('tracker/css/tracker.css') }}">
@endpush

@section('content')
<link rel="stylesheet" href="{{ asset('tracker/css/tracker.css') }}">

{{-- Cards de Destaque --}}
<div class="tracker-stats-grid">
    <div class="admin-card tracker-stat-card">
        <h4 class="tracker-stat-title">Visualizações Totais</h4>
        <span class="tracker-stat-value">
            {{ number_format($totalViews, 0, ',', '.') }}
        </span>
        <div class="tracker-stat-sub">Últimos {{ $days }} dias</div>
    </div>
    <div class="admin-card tracker-stat-card">
        <h4 class="tracker-stat-title">Visitantes Únicos</h4>
        <span class="tracker-stat-value primary">
            {{ number_format($uniqueVisitors, 0, ',', '.') }}
        </span>
        <div class="tracker-stat-sub">Últimos {{ $days }} dias</div>
    </div>
</div>

{{-- Área de Gráficos 1: Visualizações Diárias + Dispositivos --}}
<div class="tracker-graphics-main">
    <div class="admin-card tracker-card-padded">
        <div class="tracker-card-header">
            <div>
                <h3 class="tracker-card-title">Visualizações Diárias</h3>
                <span class="tracker-card-subtitle">Últimos {{ $days }} dias</span>
            </div>
        </div>
        <x-chart
            id="chart-daily-views"
            type="bar"
            label="Pageviews"
            :labels="array_keys($dailyViews->toArray())"
            :data="array_values($dailyViews->toArray())"
            :height="280"
        />
    </div>

    <div class="admin-card tracker-card-padded">
        <div class="tracker-card-header">
            <div>
                <h3 class="tracker-card-title">Dispositivos</h3>
                <span class="tracker-card-subtitle">Proporção de acesso</span>
            </div>
        </div>
        <x-chart
            id="chart-devices"
            type="doughnut"
            label="Dispositivos"
            :labels="array_keys($devices->toArray())"
            :data="array_values($devices->toArray())"
            :colors="['#3b82f6', '#10b981', '#f59e0b']"
            :height="280"
        />
    </div>
</div>

{{-- Área de Gráfico 2: Picos de Acesso por Horário --}}
<div class="admin-card tracker-card-padded tracker-mb-25">
    <div class="tracker-card-header">
        <div>
            <h3 class="tracker-card-title">Picos de Acesso por Horário</h3>
            <span class="tracker-card-subtitle">Distribuição das 00h às 23h (Acumulado de {{ $days }} dias)</span>
        </div>
        <a href="{{ route('admin.tracker.hourly') }}" class="tracker-box-link">
            Ver detalhes <x-lucide-arrow-right class="lucid-icon tracker-icon-sm" />
        </a>
    </div>
    <x-chart
        id="chart-hourly-views"
        type="line"
        label="Acessos por Horário"
        :labels="array_keys($hourlyViews)"
        :data="array_values($hourlyViews)"
        :height="240"
    />
</div>

{{-- Tabelas: Top Páginas & Origens --}}
<div class="tracker-grid-2col">
    {{-- Top Páginas --}}
    <div class="admin-card tracker-card-padded">
        <div class="tracker-card-header">
            <div>
                <h3 class="tracker-card-title">Páginas Mais Visitadas</h3>
                <span class="tracker-card-subtitle">Top {{ $topPagesLimit }} mais acessadas</span>
            </div>
            <a href="{{ route('admin.tracker.pages') }}" class="tracker-box-link">
                Ver todas <x-lucide-arrow-right class="lucid-icon tracker-icon-sm" />
            </a>
        </div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Página / URL</th>
                    <th class="tracker-text-right tracker-col-w100">Visitas</th>
                </tr>
            </thead>
            <tbody>
                @forelse($topPages as $page)
                    <tr>
                        <td class="tracker-text-break">{{ $page->path }}</td>
                        <td class="tracker-text-right tracker-metric-highlight">
                            {{ number_format($page->total, 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2" class="tracker-empty-cell">
                            Nenhum dado registrado ainda.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Top Origens --}}
    <div class="admin-card tracker-card-padded">
        <div class="tracker-card-header">
            <div>
                <h3 class="tracker-card-title">Origens de Tráfego</h3>
                <span class="tracker-card-subtitle">Top {{ $topReferrersLimit }} fontes</span>
            </div>
            <a href="{{ route('admin.tracker.referrers') }}" class="tracker-box-link">
                Ver todas <x-lucide-arrow-right class="lucid-icon tracker-icon-sm" />
            </a>
        </div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Origem</th>
                    <th class="tracker-text-right tracker-col-w100">Visitas</th>
                </tr>
            </thead>
            <tbody>
                @forelse($topReferrers as $ref)
                    <tr>
                        <td>{{ $ref->referrer_host }}</td>
                        <td class="tracker-text-right tracker-metric-highlight">
                            {{ number_format($ref->total, 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2" class="tracker-empty-cell">
                            Acessos diretos ou sem referenciador.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Tabelas: Top Localidades & Eventos/Metas --}}
<div class="tracker-grid-2col tracker-mt-20">
    {{-- Top Localidades --}}
    <div class="admin-card tracker-card-padded">
        <div class="tracker-card-header">
            <div>
                <h3 class="tracker-card-title">Localização dos Visitantes</h3>
                <span class="tracker-card-subtitle">Top {{ $topLocationsLimit }} cidades mais frequentes</span>
            </div>
            <a href="{{ route('admin.tracker.locations') }}" class="tracker-box-link">
                Ver todas <x-lucide-arrow-right class="lucid-icon tracker-icon-sm" />
            </a>
        </div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Cidade / Região</th>
                    <th class="tracker-text-right tracker-col-w90">Total</th>
                    <th class="tracker-text-right tracker-col-w90">Únicos</th>
                </tr>
            </thead>
            <tbody>
                @forelse($topLocations as $loc)
                    <tr>
                        <td>
                            @if($loc->country_code)
                                <span class="tracker-badge-pill">{{ $loc->country_code }}</span>
                            @endif
                            <strong class="tracker-text-dark">{{ $loc->city_name }}</strong>
                            @if($loc->region_name)
                                <span class="tracker-text-muted">({{ $loc->region_name }})</span>
                            @endif
                        </td>
                        <td class="tracker-text-right tracker-metric-highlight">
                            {{ number_format($loc->total, 0, ',', '.') }}
                        </td>
                        <td class="tracker-text-right tracker-metric-muted">
                            {{ number_format($loc->unique_visitors, 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="tracker-empty-cell">
                            Nenhuma localidade registrada ainda.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Metas e Eventos de Conversão --}}
    <div class="admin-card tracker-card-padded">
        <div class="tracker-card-header">
            <div>
                <h3 class="tracker-card-title">Eventos & Conversões</h3>
                <span class="tracker-card-subtitle">Top {{ $topEventsLimit }} ações mais clicadas</span>
            </div>
            <a href="{{ route('admin.tracker.events') }}" class="tracker-box-link">
                Ver todos <x-lucide-arrow-right class="lucid-icon tracker-icon-sm" />
            </a>
        </div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Evento / Ação</th>
                    <th class="tracker-text-right tracker-col-w90">Total</th>
                    <th class="tracker-text-right tracker-col-w90">Únicos</th>
                </tr>
            </thead>
            <tbody>
                @forelse($topEvents as $event)
                    <tr>
                        <td>
                            <strong class="tracker-text-dark">{{ $event->event_name }}</strong>
                        </td>
                        <td class="tracker-text-right tracker-metric-highlight">
                            {{ number_format($event->total, 0, ',', '.') }}
                        </td>
                        <td class="tracker-text-right tracker-metric-muted">
                            {{ number_format($event->unique_users, 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="tracker-empty-cell">
                            Nenhum evento registrado ainda.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
