@extends('admin.layout')

@section('header_title', 'Tracker: Eventos de Conversão')
@section('header_subtitle', "Relatório de ações e cliques rastreados (Últimos {$days} dias)")

@push('styles')
    <link rel="stylesheet" href="{{ asset('tracker/css/tracker.css') }}">
@endpush

@section('content')
<link rel="stylesheet" href="{{ asset('tracker/css/tracker.css') }}">

<div class="admin-card">
    <div class="admin-card-header">
        <h2><x-lucide-mouse-pointer-click class="lucid-icon" /> Eventos & Ações Rastradas</h2>
        <a href="{{ route('admin.tracker.index') }}" class="admin-btn admin-btn-secondary">
            <x-lucide-arrow-left class="lucid-icon" /> <span>Voltar</span>
        </a>
    </div>

    <form method="GET" action="{{ route('admin.tracker.events') }}" class="admin-filters">
        <div class="admin-filters-row">
            <div class="admin-filter-group tracker-filter-flex-2">
                <input type="text" name="search" value="{{ $search }}" class="admin-filter-input" placeholder="Buscar por nome do evento...">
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
                <a href="{{ route('admin.tracker.events') }}" class="admin-btn admin-btn-secondary">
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
                    <th>Nome do Evento</th>
                    <th>Categoria</th>
                    <th class="tracker-text-right tracker-col-w160">Total de Cliques</th>
                    <th class="tracker-text-right tracker-col-w160">Usuários Únicos</th>
                </tr>
            </thead>
            <tbody>
                @forelse($events as $index => $item)
                <tr>
                    <td class="tracker-col-index">
                        {{ $events->firstItem() + $index }}
                    </td>
                    <td>
                        <strong class="tracker-text-dark">{{ $item->event_name }}</strong>
                    </td>
                    <td>
                        @if($item->event_category)
                            <span class="tracker-badge">
                                {{ $item->event_category }}
                            </span>
                        @else
                            <span class="tracker-empty-dash">-</span>
                        @endif
                    </td>
                    <td class="tracker-text-right tracker-metric-highlight">
                        {{ number_format($item->total, 0, ',', '.') }}
                    </td>
                    <td class="tracker-text-right tracker-metric-dark">
                        {{ number_format($item->unique_users, 0, ',', '.') }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5">
                        <div class="admin-empty-list">
                            <div>
                                <x-lucide-circle-off class="lucid-icon" />
                            </div>
                            <h3>Nenhum evento registrado no período</h3>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="admin-pagination">
        {{ $events->links() }}
    </div>
</div>
@endsection
