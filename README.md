Lunar Base — Addons
Repositório oficial de addons (plugins e temas) para o [Lunar Base](https://github.com/caugbr/lunar-base), um starter kit / CMS baseado em Laravel.

> **Nota:** No momento este repositório contém apenas plugins. O diretório de temas existe, mas ainda não possui um tema público disponível — o que há lá é apenas um tema de teste/scaffold para desenvolvimento.

## Plugins

| #  | Plugin            | Descrição                                                                                                                                           |
|----|-------------------|-----------------------------------------------------------------------------------------------------------------------------------------------------|
| 1  | Animate Chart     | Linha do tempo interativa para animar planetas e aspectos em mapas de Trânsitos e Céu de Agora do plugin Astrology.                                 |
| 2  | Archive Vault     | Conteúdo excluído: intercepta exclusões definitivas de posts e páginas preservando o conteúdo para auditoria futura.                                |
| 3  | Article Reader    | Adiciona um player de narração em áudio (Text-to-Speech) para os visitantes ouvirem o conteúdo da página ou post.                                   |
| 4  | Asaas             | Plugin para pagamentos com o banco Asaas.                                                                                                           |
| 5  | Astrology         | Gerenciamento e renderização de mapas astrológicos (mapas simples e sobreposição de mapas), com suporte a temas personalizados.                     |
| 6  | Avatars           | Permite ao usuário criar uma imagem de perfil (avatar).                                                                                             |
| 7  | Backup            | Gerenciador completo de backups e restauração do sistema.                                                                                           |
| 8  | Banners           | Sistema de gerenciamento de banners com estatísticas de cliques, hooks dinâmicos e shortcodes.                                                      |
| 9  | BeforeAfter       | Bloco comparador de imagens Antes / Depois com slider interativo.                                                                                   |
| 10 | Cities            | Base mundial de cidades com importador em streaming, API de busca normalizada e componente Blade de autocomplete.                                   |
| 11 | Comments          | Insere a funcionalidade de comentários em posts, páginas e outros conteúdos.                                                                        |
| 12 | Countdown         | Adiciona um bloco de contador regressivo dinâmico para prazos, promoções e lançamentos de eventos no editor.                                        |
| 13 | Discord Notifier  | Dispara notificações e alertas do site diretamente para canais do Discord via Webhook.                                                              |
| 14 | FAQ               | Crie blocos de perguntas e respostas de forma organizada.                                                                                           |
| 15 | File Download     | Bloco para download de arquivos (PDF, documentos, planilhas, ZIP) com card estilizado.                                                              |
| 16 | Forms             | Formulários dinâmicos via shortcode.                                                                                                                |
| 17 | Frontend Login    | Formulário de login para o site público via shortcode ou função helper.                                                                             |
| 18 | GTranslate        | Adiciona tradução instantânea com Google Tradutor para múltiplos idiomas.                                                                           |
| 19 | Galleries         | Exibe galerias de imagens vinculadas ao post via shortcode `[gallery]`.                                                                             |
| 20 | Heatmap           | Mapas de calor de cliques e rolagem totalmente integrados e hospedados localmente.                                                                  |
| 21 | Maintenance       | Bloqueia o site temporariamente para manutenção.                                                                                                    |
| 22 | Maps              | Crie mapas OpenStreetMap e defina pontos no mapa.                                                                                                   |
| 23 | Menus             | Gerencia e adiciona menus customizados ao site.                                                                                                     |
| 24 | Outreach          | Mini-CRM para prospecção, histórico de contatos e envio de e-mails personalizados em lote.                                                          |
| 25 | Populator         | Gera conteúdo de teste: usuários, posts e páginas com imagens placeholder.                                                                          |
| 26 | Prism Highlight   | Syntax highlight para códigos com Prism.js.                                                                                                         |
| 27 | Qr Code           | Gere QR Codes dinâmicos para posts, páginas e conteúdos avulsos.                                                                                    |
| 28 | Reactions         | Permite adicionar reações (like/dislike) em posts de forma dinâmica.                                                                                |
| 29 | Redirects         | Gerenciamento de regras de redirecionamento de URLs e monitoramento de erros 404.                                                                   |
| 30 | Role Switcher     | Permite alternar dinamicamente entre papéis de usuário (roles) de acordo com uma matriz de permissões.                                              |
| 31 | Roller Picker     | Componente Blade responsivo que exibe input nativo no desktop e abre um seletor modal de roletas 3D (data, hora e data/hora) no mobile.             |
| 32 | Share             | Adiciona botões de compartilhamento social dinâmicos em posts do blog.                                                                              |
| 33 | Sitemap           | Geração dinâmica de Sitemap XML para otimização de motores de busca (SEO).                                                                          |
| 34 | Social Login      | Permite autenticação rápida com contas externas (Google, Facebook, GitHub) via OAuth 2.0, com shortcode, componente Blade e retorno à página atual. |
| 35 | Sticky Cta        | Barra fixa no rodapé com efeito de vidro embaçado, texto opcional e botão de chamada para ação (CTA).                                               |
| 36 | Swetest           | Motor astronômico local baseado na Swiss Ephemeris (swetest) para cálculo de efemérides, casas e retorno solar.                                     |
| 37 | Table Of Contents | Varre todos os títulos (H1, H2, H3) do texto em tempo real e desenha uma caixa de índice navegável.                                                 |
| 38 | Taxonomy Colors   | Permite associar cada termo de taxonomia a uma cor.                                                                                                 |
| 39 | Telegram Notifier | Dispara notificações instantâneas do site para o Telegram via Bot API.                                                                              |
| 40 | Tracker           | Estatísticas de acesso para o Lunar Base.                                                                                                           |
| 41 | User Switcher     | Permite que administradores assumam a identidade de outros usuários para testes, validações e suporte.                                              |
| 42 | Visual Snippets   | Moldes visuais reutilizáveis e desacoplados para inserção via shortcode no editor.                                                                  |
| 43 | WhatsApp Button   | Botão flutuante de atendimento via WhatsApp com controle de horários e mensagens dinâmicas.                                                         |

## Temas

Nenhum tema público disponível ainda. O diretório `themes/` contém apenas um tema de teste utilizado durante o desenvolvimento do sistema de temas.

## Instalação

Os addons são instalados via painel administrativo do Lunar Base em **Plugins → Instalar plugin** e **Temas → Instalar tema**, ou manualmente colocando a pasta do addon em:

```
addons/plugins/NomeDoPlugin/
addons/themes/NomeDoTema/
```

---

Projeto desenvolvido por [Cau Guanabara](https://cauguanabara.com.br).

Licenciado sob a [MIT License](https://mit-license.org/).