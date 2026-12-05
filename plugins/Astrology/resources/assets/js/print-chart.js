(function () {
    'use strict';

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function shouldUsePopupPrint() {
        const ua = navigator.userAgent || '';
        const isIOS = /iPad|iPhone|iPod/i.test(ua)
            || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        const isMobile = /Android|webOS|BlackBerry|IEMobile|Opera Mini/i.test(ua);

        return isIOS || isMobile;
    }

    function findTargetSvg(triggerBtn) {
        if (triggerBtn?.dataset?.target) {
            const explicit = document.querySelector(triggerBtn.dataset.target);
            if (explicit) {
                return explicit.tagName.toLowerCase() === 'svg'
                    ? explicit
                    : explicit.querySelector('svg');
            }
        }

        const scope = triggerBtn?.closest('.astro-calc-result, .admin-card, .natal-chart-embed-wrapper')
            || document;

        return scope.querySelector(
            '.astro-calc-mandala-box svg, #mandala-viewport svg, .mandala-svg-box svg, .natal-chart-viewport svg, svg.natal-chart-svg'
        );
    }

    function resolvePrintTitle(triggerBtn) {
        if (triggerBtn?.dataset?.title) {
            return triggerBtn.dataset.title;
        }

        const scope = triggerBtn?.closest('.astro-calc-result, .admin-card, .natal-chart-embed-wrapper')
            || document;

        const heading = scope.querySelector(
            '.astro-calc-result-title, .admin-card-header h2, .natal-chart-embed-title'
        );

        return heading?.textContent?.trim() || 'Mapa Astral';
    }

    function buildPrintDocument(svgEl, title) {
        const clone = svgEl.cloneNode(true);
        clone.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
        clone.setAttribute('preserveAspectRatio', 'xMidYMid meet');
        clone.removeAttribute('width');
        clone.removeAttribute('height');

        const vb = svgEl.viewBox?.baseVal;
        const isLandscape = vb && vb.width > vb.height;
        const pageSize = isLandscape ? 'A4 landscape' : 'A4 portrait';

        const svgMarkup = new XMLSerializer().serializeToString(clone);

        return `<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>${escapeHtml(title)}</title>
    <style>
        @page {
            size: ${pageSize};
            margin: 0;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            background: #ffffff;
            overflow: hidden;
        }
        svg {
            display: block;
            width: 100%;
            height: 100%;
        }
    </style>
</head>
<body>
    ${svgMarkup}
</body>
</html>`;
    }

    async function waitForPrintReady(win) {
        try {
            if (win.document.fonts && win.document.fonts.ready) {
                await Promise.race([
                    win.document.fonts.ready,
                    new Promise((resolve) => setTimeout(resolve, 1500)),
                ]);
            }
        } catch (e) {}

        // Curto atraso sem depender de requestAnimationFrame (que pode pausar em iframe oculto)
        await new Promise((resolve) => setTimeout(resolve, 80));
    }

    async function printViaPopup(html) {
        const win = window.open('', '_blank');
        if (!win) {
            return false;
        }

        win.document.open();
        win.document.write(html);
        win.document.close();

        await waitForPrintReady(win);

        win.focus();
        win.print();
        return true;
    }

    async function printViaIframe(html) {
        const existing = document.getElementById('astro-print-iframe');
        if (existing) {
            existing.remove();
        }

        const iframe = document.createElement('iframe');
        iframe.id = 'astro-print-iframe';
        iframe.setAttribute('aria-hidden', 'true');
        iframe.tabIndex = -1;
        iframe.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;visibility:hidden;pointer-events:none;';

        document.body.appendChild(iframe);

        const win = iframe.contentWindow;
        const doc = win?.document;
        if (!win || !doc) {
            iframe.remove();
            return false;
        }

        doc.open();
        doc.write(html);
        doc.close();

        await waitForPrintReady(win);

        const cleanup = () => {
            if (iframe.parentNode) {
                iframe.remove();
            }
        };

        win.addEventListener('afterprint', cleanup, { once: true });
        setTimeout(cleanup, 60000);

        win.focus();
        win.print();
        return true;
    }

    async function printAstrologyChart(triggerBtn) {
        if (triggerBtn?.dataset?.printing === '1') return;

        const svgEl = findTargetSvg(triggerBtn);
        if (!svgEl) return;

        if (triggerBtn) triggerBtn.dataset.printing = '1';

        try {
            const title = resolvePrintTitle(triggerBtn);
            const html = buildPrintDocument(svgEl, title);

            if (shouldUsePopupPrint()) {
                const opened = await printViaPopup(html);
                if (!opened) {
                    await printViaIframe(html);
                }
            } else {
                const printed = await printViaIframe(html);
                if (!printed) {
                    await printViaPopup(html);
                }
            }
        } finally {
            if (triggerBtn) {
                delete triggerBtn.dataset.printing;
            }
        }
    }

    window.printAstrologyChart = printAstrologyChart;

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('a.print-chart, button.print-chart');
        if (!btn) return;

        e.preventDefault();
        printAstrologyChart(btn);
    });
})();
