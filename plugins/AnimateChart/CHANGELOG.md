# Changelog

## [1.0.0] 2026-11-29

### Added
- Versão inicial do plugin AnimateChart integrado aos hooks `astrology_public_payload` e `astrology.public_after_mandala`.
- Endpoint `/animate-chart/keyframes` em lote usando a API remota (`mode=batch`) ou `Swetest` local com cache de 30 minutos.
- Player interativo com slider, Play/Pause, velocidades (0.5x a 4x), janelas de ±12h a ±6 meses, interpolação cúbica de Hermite e atualização em tempo real de ticks, guias, glifos, graus/minutos, indicador retrógrado e linhas de aspectos.
