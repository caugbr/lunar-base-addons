<div class="help-content">
    <div class="help-header">
        <h3>
            <x-lucide-map-pin class="lucid-icon" />
            Localização Geográfica dos Visitantes
        </h3>
        <p>Distribuição geográfica das visitas por Cidade, Estado (Região) e País.</p>
    </div>

    <div class="help-body">
        <ul class="help-list">
            <li>
                <strong>Como funciona a geolocalização:</strong>
                O sistema consulta a localização do IP da conexão no momento da requisição através do pacote <code>stevebauman/location</code> e armazena os dados agregados na base de dados.
            </li>
            <li>
                <strong>Conformidade e Privacidade (LGPD):</strong>
                Apenas os dados de localidade (Cidade, Região e País) são persistidos. O endereço de IP real não fica salvo na tabela.
            </li>
            <li>
                <strong>Busca e Filtro:</strong>
                Você pode filtrar tanto pelo nome de uma cidade específica quanto por sigla de país (ex: <code>BR</code>, <code>US</code>, <code>PT</code>) ou estado.
            </li>
        </ul>
    </div>

    <div class="help-footer">
        <div>
            <x-lucide-info class="lucid-icon" />
            <div>
                Acessos locais em ambiente de desenvolvimento (IPs <code>127.0.0.1</code> ou <code>::1</code>) não possuem resolução de geolocalização.
            </div>
        </div>
    </div>
</div>
