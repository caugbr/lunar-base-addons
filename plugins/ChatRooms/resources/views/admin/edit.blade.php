@extends('admin.layout')
@section('header_title', 'Editar Sala de Chat')
@section('header_subtitle', 'Ajuste nome, bloqueio e participantes da sala')

@section('content')
<div class="admin-card">
    <div class="admin-card-header">
        <h2><x-lucide-messages-square class="lucid-icon" /> Editar: {{ $room->name }}</h2>
        <a href="{{ route('admin.chat-rooms.index') }}" class="admin-btn admin-btn-secondary">
            <x-lucide-arrow-left class="lucid-icon" /> Voltar
        </a>
    </div>

    @include('chat-rooms::admin._form', ['action' => route('admin.chat-rooms.update', $room->id)])
</div>
@endsection
