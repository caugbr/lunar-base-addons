@extends('admin.layout')

@section('header_title', 'Tracker: Localização dos Visitantes')
@section('header_subtitle', "Relatório completo de acessos por Cidade e País (Últimos {$days} dias)")

@push('styles')
    <link rel="stylesheet" href="{{ asset('tracker/css/tracker.css') }}">
@endpush

@section('content')
<link rel="stylesheet" href="{{ asset('tracker/css/tracker.css') }}">

<div class="admin-card">
    <div class="admin-card-header">
        <h2><x-lucide-map-pin class="lucid-icon" /> Localização dos Visitantes</h2>
        <a href="{{ route('admin.tracker.index') }}" class="admin-btn admin-btn-secondary">
            <x-lucide-arrow-left class="lucid-icon" /> <span>Voltar</span>
        </a>
    </div>

    <!-- Filtros -->
    <form method="GET" action="{{ route('admin.tracker.locations') }}" class="admin-filters">
        <div class="admin-filters-row">
            <div class="admin-filter-group tracker-filter-flex-2">
                <input type="text" name="search" value="{{ $search }}" class="admin-filter-input" placeholder="Buscar por Cidade, Estado ou País (ex: São Paulo, Campinas, BR)...">
            </div>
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
                <a href="{{ route('admin.tracker.locations') }}" class="admin-btn admin-btn-secondary">
                    <x-lucide-brush-cleaning class="lucid-icon" /> Limpar
                </a>
            </div>
        </div>
    </form>

    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th class="tracker-col-index">#</th>
                    <th>Cidade</th>
                    <th>Estado / Região</th>
                    <th>País</th>
                    <th class="tracker-text-right tracker-col-w160">Total de Acessos</th>
                    <th class="tracker-text-right tracker-col-w160">Visitantes Únicos</th>
                </tr>
            </thead>
            <tbody>
                @forelse($locations as $index => $item)
                <tr>
                    <td class="tracker-col-index">
                        {{ $locations->firstItem() + $index }}
                    </td>
                    <td>
                        <strong class="tracker-text-dark">{{ $item->city_name }}</strong>
                    </td>
                    <td>
                        {{ $item->region_name ?: '-' }}
                    </td>
                    <td>
                        @if($item->country_code)
                            <span class="tracker-badge-pill">{{ $item->country_code }}</span>
                        @endif
                        {{ $item->country_name ?: '-' }}
                    </td>
                    <td class="tracker-text-right tracker-metric-highlight">
                        {{ number_format($item->total, 0, ',', '.') }}
                    </td>
                    <td class="tracker-text-right tracker-metric-dark">
                        {{ number_format($item->unique_visitors, 0, ',', '.') }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6">
                        <div class="admin-empty-list">
                            <div>
                                <x-lucide-circle-off class="lucid-icon" />
                            </div>
                            <h3>Nenhum registro de localização encontrado no período</h3>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="admin-pagination">
        {{ $locations->links() }}
    </div>
</div>
@endsection
