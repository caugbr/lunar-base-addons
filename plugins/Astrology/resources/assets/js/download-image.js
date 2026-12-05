(function () {
    'use strict';

    function findTargetSvg(triggerEl) {
        if (triggerEl instanceof SVGElement) {
            return triggerEl;
        }

        if (triggerEl?.dataset?.target) {
            const explicit = document.querySelector(triggerEl.dataset.target);
            if (explicit) {
                return explicit.tagName.toLowerCase() === 'svg'
                    ? explicit
                    : explicit.querySelector('svg');
            }
        }

        const scope = triggerEl?.closest?.('.astro-calc-result, .admin-card, .natal-chart-embed-wrapper')
            || document;

        return scope.querySelector(
            '.astro-calc-mandala-box svg, #mandala-viewport svg, .mandala-svg-box svg, .natal-chart-viewport svg, svg.natal-chart-svg'
        );
    }

    function resolveFilename(triggerEl, ext) {
        if (triggerEl?.dataset?.filename) {
            return triggerEl.dataset.filename.replace(/\.(png|jpe?g)$/i, '') + '.' + ext;
        }

        const scope = triggerEl?.closest?.('.astro-calc-result, .admin-card, .natal-chart-embed-wrapper')
            || document;
        const heading = scope.querySelector(
            '.astro-calc-result-title, .admin-card-header h2, .natal-chart-embed-title'
        );

        const raw = heading?.textContent?.trim() || 'mapa-astral';
        const slug = raw
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '') || 'mapa-astral';

        return `${slug}.${ext}`;
    }

    function loadImage(src) {
        return new Promise((resolve, reject) => {
            const img = new Image();
            img.onload = async () => {
                if (typeof img.decode === 'function') {
                    try {
                        await img.decode();
                    } catch (e) {}
                }
                resolve(img);
            };
            img.onerror = () => reject(new Error('Falha ao converter o SVG para imagem.'));
            img.src = src;
        });
    }

    function canvasToBlob(canvas, mimeType, quality) {
        return new Promise((resolve, reject) => {
            canvas.toBlob(
                (blob) => (blob ? resolve(blob) : reject(new Error('Falha ao gerar o arquivo de imagem.'))),
                mimeType,
                quality
            );
        });
    }

    async function downloadAstrologyChartImage(targetOrBtn = null, options = {}) {
        const formatRaw = (options.format || targetOrBtn?.dataset?.downloadFormat || 'png').toLowerCase();
        const isJpeg = formatRaw === 'jpg' || formatRaw === 'jpeg';
        const mimeType = isJpeg ? 'image/jpeg' : 'image/png';
        const ext = isJpeg ? 'jpg' : 'png';

        const scale = Number(options.scale || targetOrBtn?.dataset?.scale || 2);
        const quality = Number(options.quality ?? 0.92);
        const filename = options.filename || resolveFilename(targetOrBtn, ext);

        const svgEl = findTargetSvg(targetOrBtn);
        if (!svgEl) {
            throw new Error('SVG do mapa não encontrado.');
        }

        const vb = svgEl.viewBox?.baseVal;
        const vbWidth = vb && vb.width > 0 ? vb.width : (svgEl.clientWidth || 1000);
        const vbHeight = vb && vb.height > 0 ? vb.height : (svgEl.clientHeight || 1414);

        const exportWidth = Math.round(vbWidth * scale);
        const exportHeight = Math.round(vbHeight * scale);

        const clone = svgEl.cloneNode(true);
        clone.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
        clone.setAttribute('width', String(exportWidth));
        clone.setAttribute('height', String(exportHeight));

        const svgMarkup = new XMLSerializer().serializeToString(clone);
        const svgBlob = new Blob([svgMarkup], { type: 'image/svg+xml;charset=utf-8' });
        const svgUrl = URL.createObjectURL(svgBlob);

        try {
            const img = await loadImage(svgUrl);

            const canvas = document.createElement('canvas');
            canvas.width = exportWidth;
            canvas.height = exportHeight;

            const ctx = canvas.getContext('2d');
            if (!ctx) {
                throw new Error('Canvas 2D indisponível neste navegador.');
            }

            // JPEG não suporta transparência: preenche fundo branco antes de desenhar
            if (isJpeg) {
                ctx.fillStyle = options.background || '#ffffff';
                ctx.fillRect(0, 0, exportWidth, exportHeight);
            }

            ctx.drawImage(img, 0, 0, exportWidth, exportHeight);

            const outBlob = await canvasToBlob(canvas, mimeType, quality);
            const downloadUrl = URL.createObjectURL(outBlob);

            const link = document.createElement('a');
            link.href = downloadUrl;
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            link.remove();

            setTimeout(() => URL.revokeObjectURL(downloadUrl), 1000);
        } finally {
            URL.revokeObjectURL(svgUrl);
        }
    }

    window.downloadAstrologyChartImage = downloadAstrologyChartImage;

    document.addEventListener('click', async function (e) {
        const btn = e.target.closest('a.download-png, button.download-png, a.download-jpeg, button.download-jpeg, a.download-jpg, button.download-jpg, [data-download-format]');
        if (!btn) return;

        e.preventDefault();
        if (btn.dataset.exporting === '1') return;

        const format = btn.dataset.downloadFormat
            || (btn.classList.contains('download-jpeg') || btn.classList.contains('download-jpg') ? 'jpeg' : 'png');

        btn.dataset.exporting = '1';
        try {
            await downloadAstrologyChartImage(btn, { format });
        } catch (err) {
            console.error(err);
        } finally {
            delete btn.dataset.exporting;
        }
    });
})();
