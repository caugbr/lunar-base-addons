@extends('admin.layout')

@section('header_title', 'Tracker: Origens de Tráfego')
@section('header_subtitle', "Relatório detalhado de referrers e fontes de tráfego (Últimos {$days} dias)")

@push('styles')
    <link rel="stylesheet" href="{{ asset('tracker/css/tracker.css') }}">
@endpush

@section('content')
<link rel="stylesheet" href="{{ asset('tracker/css/tracker.css') }}">

<div class="admin-card">
    <div class="admin-card-header">
        <h2><x-lucide-globe class="lucid-icon" /> Origens de Tráfego (Referrers)</h2>
        <a href="{{ route('admin.tracker.index') }}" class="admin-btn admin-btn-secondary">
            <x-lucide-arrow-left class="lucid-icon" /> <span>Voltar</span>
        </a>
    </div>

    <form method="GET" action="{{ route('admin.tracker.referrers') }}" class="admin-filters">
        <div class="admin-filters-row">
            <div class="admin-filter-group tracker-filter-flex-2">
                <input type="text" name="search" value="{{ $search }}" class="admin-filter-input" placeholder="Buscar por domínio ou origem (ex: google.com, instagram)...">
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
                <a href="{{ route('admin.tracker.referrers') }}" class="admin-btn admin-btn-secondary">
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
                    <th>Domínio / Fonte de Origem</th>
                    <th class="tracker-text-right tracker-col-w160">Total de Cliques</th>
                    <th class="tracker-text-right tracker-col-w160">Visitantes Únicos</th>
                    <th class="tracker-text-center tracker-col-w80">Link</th>
                </tr>
            </thead>
            <tbody>
                @forelse($referrers as $index => $ref)
                <tr>
                    <td class="tracker-col-index">
                        {{ $referrers->firstItem() + $index }}
                    </td>
                    <td>
                        <span class="tracker-font-semibold tracker-text-dark">{{ $ref->referrer_host }}</span>
                    </td>
                    <td class="tracker-text-right tracker-metric-highlight">
                        {{ number_format($ref->total, 0, ',', '.') }}
                    </td>
                    <td class="tracker-text-right tracker-metric-dark">
                        {{ number_format($ref->unique_visitors, 0, ',', '.') }}
                    </td>
                    <td class="tracker-text-center">
                        <a href="https://{{ $ref->referrer_host }}" class="admin-btn admin-btn-secondary" target="_blank" rel="noopener noreferrer" title="Visitar domínio">
                            <x-lucide-external-link class="lucid-icon" />
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5">
                        <div class="admin-empty-list">
                            <div>
                                <x-lucide-circle-off class="lucid-icon" />
                            </div>
                            <h3>Nenhuma origem externa registrada ainda</h3>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="admin-pagination">
        {{ $referrers->links() }}
    </div>
</div>
@endsection
