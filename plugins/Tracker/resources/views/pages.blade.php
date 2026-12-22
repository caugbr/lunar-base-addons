@extends('admin.layout')

@section('header_title', 'Tracker: Páginas Mais Visitadas')
@section('header_subtitle', "Relatório completo de visualizações por URL (Últimos {$days} dias)")

@push('styles')
    <link rel="stylesheet" href="{{ asset('tracker/css/tracker.css') }}">
@endpush

@section('content')
<link rel="stylesheet" href="{{ asset('tracker/css/tracker.css') }}">

<div class="admin-card">
    <div class="admin-card-header">
        <h2><x-lucide-file-text class="lucid-icon" /> Páginas Mais Visitadas</h2>
        <a href="{{ route('admin.tracker.index') }}" class="admin-btn admin-btn-secondary">
            <x-lucide-arrow-left class="lucid-icon" /> <span>Voltar</span>
        </a>
    </div>

    <form method="GET" action="{{ route('admin.tracker.pages') }}" class="admin-filters">
        <div class="admin-filters-row">
            <div class="admin-filter-group tracker-filter-flex-2">
                <input type="text" name="search" value="{{ $search }}" class="admin-filter-input" placeholder="Buscar por URL ou caminho...">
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
                <a href="{{ route('admin.tracker.pages') }}" class="admin-btn admin-btn-secondary">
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
                    <th>Caminho da Página (URL)</th>
                    <th class="tracker-text-right tracker-col-w160">Visualizações Totais</th>
                    <th class="tracker-text-right tracker-col-w160">Visitantes Únicos</th>
                    <th class="tracker-text-center tracker-col-w80">Ação</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pages as $index => $page)
                <tr>
                    <td class="tracker-col-index">
                        {{ $pages->firstItem() + $index }}
                    </td>
                    <td>
                        <code class="tracker-path-code">{{ $page->path }}</code>
                    </td>
                    <td class="tracker-text-right tracker-metric-highlight">
                        {{ number_format($page->total, 0, ',', '.') }}
                    </td>
                    <td class="tracker-text-right tracker-metric-dark">
                        {{ number_format($page->unique_visitors, 0, ',', '.') }}
                    </td>
                    <td class="tracker-text-center">
                        <a href="{{ url($page->path) }}" class="admin-btn admin-btn-secondary" target="_blank" title="Abrir página">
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
                            <h3>Nenhum registro de visualização encontrado</h3>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="admin-pagination">
        {{ $pages->links() }}
    </div>
</div>
@endsection
