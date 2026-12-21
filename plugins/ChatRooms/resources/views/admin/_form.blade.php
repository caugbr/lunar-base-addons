@php
    $isEdit = $room->exists;
@endphp

<x-form :action="$action" :method="$isEdit ? 'PUT' : 'POST'" :warn-changes="$isEdit">
    <div class="edit-page-inner">
        <div class="main-column">
            <div class="edit-box">
                <header>Participantes e Moderadores</header>
                <article x-data="{ search: '' }">
                    <div style="margin-bottom: 12px;">
                        <input type="text"
                               x-model="search"
                               placeholder="Filtrar usuários por nome ou e-mail..."
                               class="form-control"
                               style="width: 100%; padding: 8px 10px; border: 1px solid rgba(148,163,184,0.35); border-radius: 6px;">
                    </div>

                    <div class="table-wrap" style="max-height: 420px; overflow-y: auto;">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Usuário</th>
                                    <th style="width: 220px;">Papel na sala</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($users as $u)
                                    @php
                                        $current = $userRoles[$u->id] ?? 'none';
                                        $isBanned = in_array((int) $u->id, $bannedIds, true);
                                        $searchText = mb_strtolower($u->name . ' ' . $u->email);
                                    @endphp
                                    <tr x-show="!search || {{ json_encode($searchText) }}.includes(search.toLowerCase())">
                                        <td>
                                            <strong>{{ $u->name }}</strong>
                                            <br><small class="admin-text-muted">{{ $u->email }}</small>
                                            @if($isBanned)
                                                <span class="admin-badge admin-badge-inactive" style="margin-left: 6px;">Banido</span>
                                                <label style="display:inline-flex; align-items:center; gap:4px; margin-left:8px; font-size:12px;">
                                                    <input type="checkbox" name="unban_ids[]" value="{{ $u->id }}"> Desbanir
                                                </label>
                                            @endif
                                        </td>
                                        <td>
                                            <select name="participants[{{ $u->id }}]" class="form-control" style="padding: 5px 8px;">
                                                <option value="none" @selected($current === 'none')>Não participa</option>
                                                <option value="member" @selected($current === 'member')>Participante</option>
                                                <option value="moderator" @selected($current === 'moderator')>Moderador</option>
                                            </select>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </article>
            </div>
        </div>

        <div class="aside-column">
            <div class="edit-box">
                <header>Configurações da Sala</header>
                <article>
                    <x-form.text
                        name="name"
                        label="Nome da sala"
                        :value="old('name', $room->name)"
                        required
                    />

                    <x-form.textarea
                        name="description"
                        label="Descrição (opcional)"
                        rows="3"
                        :value="old('description', $room->description)"
                    />

                    <x-form.switch
                        name="is_locked"
                        label="Trancar sala (somente leitura)"
                        :checked="(bool) old('is_locked', $room->is_locked)"
                        active=""
                        inactive=""
                        help="Quando trancada, apenas moderadores podem enviar mensagens."
                    />

                    <div class="buttons" style="margin-top: 14px;">
                        <x-form.button type="submit" variant="primary" icon="save">
                            {{ $isEdit ? 'Atualizar Sala' : 'Criar Sala' }}
                        </x-form.button>
                    </div>
                </article>
            </div>
        </div>
    </div>
</x-form>
