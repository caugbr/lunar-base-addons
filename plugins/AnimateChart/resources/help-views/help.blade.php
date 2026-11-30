<div class="plugin-help-content">
    <header>
        <h3>
            <x-lucide-orbit class="lucid-icon" /> Animação de Mapas (AnimateChart)
        </h3>
        <p>
            Extensão para o plugin <strong>Astrology</strong> que adiciona uma linha do tempo interativa abaixo da mandala SVG na calculadora pública, permitindo simular o avanço e o recuo dos planetas e aspectos em tempo real.
        </p>
    </header>

    <h4>Onde e Como Funciona</h4>
    <p>
        O player de animação é exibido automaticamente abaixo da mandala pública (via hook <code>astrology.public_after_mandala</code>) nos modos:
    </p>
    <ul>
        <li><strong>Céu Agora (Relógio Astrológico):</strong> anima todos os planetas e aspectos do momento em relação ao instante exibido.</li>
        <li><strong>Trânsitos (Bi-Wheel):</strong> mantém o mapa natal fixo no anel interno e anima os planetas em trânsito na coroa externa junto aos aspectos cruzados.</li>
    </ul>

    <h4>Controles Disponíveis</h4>
    <ul>
        <li><strong>Slider (Linha do tempo):</strong> arraste para avançar ou retroceder a partir da data/hora original (marcada no centro).</li>
        <li><strong>Animar / Pausar:</strong> reproduz a movimentação planetária de forma contínua em 60fps no navegador.</li>
        <li><strong>Janela:</strong> define o alcance em torno do instante base (<code>± 12 horas</code>, <code>± 7 dias</code>, <code>± 15 dias</code>, <code>± 3 meses</code> ou <code>± 6 meses</code>).</li>
        <li><strong>Velocidade e Reset:</strong> ajusta o ritmo da reprodução (<code>0.5x</code> a <code>4x</code>) ou restaura exatamente o cálculo original.</li>
    </ul>

    <h4>Arquitetura e Pré-requisitos</h4>
    <p>
        As posições de todo o período escolhido são buscadas sob demanda em uma única requisição em lote (<code>POST /animate-chart/keyframes</code>) e mantidas em cache por 30 minutos. No navegador, o script realiza interpolação cúbica com a velocidade diária de cada astro (preservando estacionamentos e retrogradações), recalcula colisões entre planetas e redesenha as linhas de aspectos conforme o tema ativo.
    </p>
    <p>
        Requer o plugin <strong>Astrology</strong> ativo e o serviço de efemérides (<code>/remote-swetest/index.php</code> ou <code>Swetest</code> local) com suporte ao modo <code>batch</code>.
    </p>

    <h4>Assets Públicos</h4>
    <p>
        Certifique-se de que os arquivos CSS e JS estejam acessíveis via link simbólico em:
    </p>
    <div class="code">
        public/plugins/animate-chart → plugins/AnimateChart/resources/assets
    </div>

    <x-configurable-plugin-values plugin="AnimateChart" />
</div>
