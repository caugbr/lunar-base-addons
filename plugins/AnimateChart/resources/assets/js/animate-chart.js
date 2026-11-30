(function () {
    'use strict';

    const SVG_NS = 'http://www.w3.org/2000/svg';
    const SLIDER_MAX = 1000;
    const SLIDER_CENTER = 500;
    const FULL_PLAY_DURATION_MS = 16000;

    const RANGE_BOUNDS = {
        '12h': ['-12h', '+12h'],
        '7d': ['-7d', '+7d'],
        '15d': ['-15d', '+15d'],
        '90d': ['-3m', '+3m'],
        '180d': ['-6m', '+6m'],
        '1y': ['-1a', '+1a'],
        '2y': ['-2a', '+2a'],
    };

    const ASPECT_DEFS = [
        { type: 'conjunction', angle: 0, category: 'major' },
        { type: 'opposition', angle: 180, category: 'major' },
        { type: 'trine', angle: 120, category: 'major' },
        { type: 'square', angle: 90, category: 'major' },
        { type: 'sextile', angle: 60, category: 'major' },
        { type: 'quincunx', angle: 150, category: 'minor' },
        { type: 'semisquare', angle: 45, category: 'minor' },
        { type: 'sesquiquadrate', angle: 135, category: 'minor' },
        { type: 'semisextile', angle: 30, category: 'minor' },
    ];

    const LUMINARIES = new Set(['sun', 'moon']);
    const ANGLE_KEYS = new Set(['ascendant', 'mc', 'descendant', 'imum_coeli']);
    const NODE_KEYS = new Set(['north_node', 'south_node', 'true_node', 'mean_node']);
    const EXCLUDED_FROM_ASPECTS = new Set(['south_node']);

    function norm360(deg) {
        return ((deg % 360) + 360) % 360;
    }

    function angularDiffSigned(a, b) {
        return ((a - b + 540) % 360) - 180;
    }

    function angularDistance(lon1, lon2) {
        const diff = Math.abs((lon1 - lon2) % 360);
        return diff > 180 ? 360 - diff : diff;
    }

    function toDisplayAngle(eclipticLon, ascLon) {
        const ascSignIndex = Math.floor(ascLon / 30);
        const ascSignCenter = (ascSignIndex * 30) + 15;
        const diff = norm360(eclipticLon - ascSignCenter);
        return (180 + diff) % 360;
    }

    function polarToCartesian(angleDeg, radius, cx, cy) {
        const rad = (angleDeg * Math.PI) / 180;
        return {
            x: Math.round((cx + radius * Math.cos(rad)) * 100) / 100,
            y: Math.round((cy - radius * Math.sin(rad)) * 100) / 100,
        };
    }

    function resolveAngularCollisions(items, minSeparation, iterations = 40) {
        items.sort((a, b) => a.exactAngle - b.exactAngle);
        const count = items.length;
        if (count < 2) return items;

        const effectiveMinSep = Math.min(minSeparation, (360 / count) - 0.5);

        for (let iter = 0; iter < iterations; iter++) {
            let moved = false;
            for (let i = 0; i < count; i++) {
                const nextIdx = i === count - 1 ? 0 : i + 1;
                const diff = angularDiffSigned(items[nextIdx].renderAngle, items[i].renderAngle);

                if (diff < effectiveMinSep) {
                    const overlap = (effectiveMinSep - diff) / 2;
                    items[i].renderAngle = norm360(items[i].renderAngle - overlap);
                    items[nextIdx].renderAngle = norm360(items[nextIdx].renderAngle + overlap);
                    moved = true;
                }
            }
            if (!moved) break;
        }

        return items;
    }

    function formatDegreesInSign(lon) {
        const degInSign = norm360(lon) % 30;
        let d = Math.floor(degInSign);
        let m = Math.round((degInSign - d) * 60);
        if (m >= 60) {
            d++;
            m = 0;
        }
        return {
            degStr: `${d}°`,
            minStr: `${String(m).padStart(2, '0')}'`,
            d,
            m,
        };
    }

    function formatPositionLabel(lon, signs) {
        const signIdx = Math.floor(norm360(lon) / 30);
        const { d, m } = formatDegreesInSign(lon);
        const signName = signs[signIdx] || '';
        return `${String(d).padStart(2, '0')}° ${signName} ${String(m).padStart(2, '0')}'`;
    }

    function formatOrb(orb) {
        let deg = Math.floor(orb);
        let min = Math.round((orb - deg) * 60);
        if (min >= 60) {
            deg++;
            min = 0;
        }
        return `${deg}°${String(min).padStart(2, '0')}'`;
    }

    function formatOffsetLabel(deltaSec) {
        if (Math.abs(deltaSec) < 60) return 'Original';
        const sign = deltaSec > 0 ? '+' : '-';
        const abs = Math.abs(Math.round(deltaSec));
        const days = Math.floor(abs / 86400);
        const hours = Math.floor((abs % 86400) / 3600);
        const mins = Math.floor((abs % 3600) / 60);

        if (days >= 365) {
            const years = Math.floor(days / 365);
            const remDays = days % 365;
            return remDays > 0 ? `${sign}${years}a ${remDays}d` : `${sign}${years}a`;
        }
        if (days > 0) return `${sign}${days}d ${String(hours).padStart(2, '0')}h`;
        if (hours > 0) return `${sign}${hours}h ${String(mins).padStart(2, '0')}m`;
        return `${sign}${mins}m`;
    }

    function createSvgElement(tag, attrs = {}) {
        const el = document.createElementNS(SVG_NS, tag);
        for (const [k, v] of Object.entries(attrs)) {
            el.setAttribute(k, String(v));
        }
        return el;
    }

    function initPlayer(root) {
        let config;
        try {
            config = JSON.parse(root.dataset.animateChart || '{}');
        } catch (e) {
            return;
        }

        const svgCfg = config.svg || {};
        const mandalaBox = root.previousElementSibling?.classList.contains('astro-calc-mandala-box')
            ? root.previousElementSibling
            : document.querySelector('.astro-calc-mandala-box');

        const wheel = mandalaBox?.querySelector('svg #mandala-wheel');
        if (!wheel) return;

        const playBtn = root.querySelector('[data-role="play"]');
        const resetBtn = root.querySelector('[data-role="reset"]');
        const rangeSelect = root.querySelector('[data-role="range"]');
        const speedSelect = root.querySelector('[data-role="speed"]');
        const slider = root.querySelector('[data-role="slider"]');
        const dtLabel = root.querySelector('[data-role="datetime"]');
        const offsetLabel = root.querySelector('[data-role="offset"]');
        const minLabel = root.querySelector('[data-role="min-label"]');
        const maxLabel = root.querySelector('[data-role="max-label"]');
        const statusEl = root.querySelector('[data-role="status"]');
        const innerEl = root.querySelector('[data-role="inner"]');
        const gateEl = root.querySelector('[data-role="gate"]');
        const activateBtn = root.querySelector('[data-role="activate"]');
        const gateErrorEl = root.querySelector('[data-role="gate-error"]');

        const ringFilter = svgCfg.mode === 'biwheel' ? `[data-ring="${svgCfg.ring}"]` : '';
        const planetsContainer = svgCfg.mode === 'biwheel'
            ? wheel.querySelector('.chart-planets-outer')
            : wheel.querySelector('.chart-planets');
        const aspectsContainer = svgCfg.mode === 'biwheel'
            ? wheel.querySelector('.chart-cross-aspects')
            : wheel.querySelector('.chart-aspects');

        if (!planetsContainer) return;

        // Mapeia os elementos DOM ja marcados pelos builders
        const domMap = {};
        const glyphNodes = planetsContainer.querySelectorAll(`[data-role="glyph"]${ringFilter}`);
        glyphNodes.forEach((glyphEl) => {
            const pointSlug = glyphEl.dataset.point;
            if (!pointSlug) return;

            const escSlug = typeof CSS !== 'undefined' && CSS.escape ? CSS.escape(pointSlug) : pointSlug;
            const sel = `[data-point="${escSlug}"]${ringFilter}`;

            const tickEl = planetsContainer.querySelector(`[data-role="tick"]${sel}`);
            const guideEl = planetsContainer.querySelector(`[data-role="guide"]${sel}`);
            const degEl = planetsContainer.querySelector(`[data-role="deg"]${sel}`);
            const minEl = planetsContainer.querySelector(`[data-role="min"]${sel}`);

            domMap[pointSlug] = {
                tick: tickEl,
                tickTitle: tickEl?.querySelector('title') || null,
                guide: guideEl,
                glyph: glyphEl,
                glyphTitle: glyphEl.querySelector('title') || null,
                retro: glyphEl.querySelector('[data-role="retro"]') || null,
                deg: degEl,
                min: minEl,
            };
        });

        if (Object.keys(domMap).length === 0) return;

        const originalPlanetsHtml = planetsContainer.innerHTML;
        const originalAspectsHtml = aspectsContainer ? aspectsContainer.innerHTML : '';
        const originalDtText = dtLabel.textContent;

        const dtFormatter = new Intl.DateTimeFormat(config.intlLocale || 'pt-BR', {
            timeZone: config.timezone,
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            hour12: false,
        });

        const seriesCache = new Map();

        let activeSeries = null;
        let currentSliderVal = SLIDER_CENTER;
        let isPlaying = false;
        let isLoading = false;
        let rafId = null;
        let lastFrameTime = null;
        let pendingSliderVal = null;
        let pendingPlayAfterLoad = false;
        let currentLoadedRange = null;
        let resumePlayOnUnlock = false;

        function refreshDomMap() {
            for (const pointSlug of Object.keys(domMap)) {
                const escSlug = typeof CSS !== 'undefined' && CSS.escape ? CSS.escape(pointSlug) : pointSlug;
                const sel = `[data-point="${escSlug}"]${ringFilter}`;
                const tickEl = planetsContainer.querySelector(`[data-role="tick"]${sel}`);
                const glyphEl = planetsContainer.querySelector(`[data-role="glyph"]${sel}`);

                domMap[pointSlug] = {
                    tick: tickEl,
                    tickTitle: tickEl?.querySelector('title') || null,
                    guide: planetsContainer.querySelector(`[data-role="guide"]${sel}`),
                    glyph: glyphEl,
                    glyphTitle: glyphEl?.querySelector('title') || null,
                    retro: glyphEl?.querySelector('[data-role="retro"]') || null,
                    deg: planetsContainer.querySelector(`[data-role="deg"]${sel}`),
                    min: planetsContainer.querySelector(`[data-role="min"]${sel}`),
                };
            }
        }

        function lockGate(buttonText, disableButton = true) {
            root.classList.add('is-locked');
            if (innerEl) innerEl.setAttribute('inert', '');
            if (activateBtn) {
                activateBtn.disabled = disableButton;
                activateBtn.textContent = buttonText;
            }
            if (gateErrorEl) gateErrorEl.textContent = '';
        }

        function unlockGate() {
            root.classList.remove('is-locked');
            if (innerEl) innerEl.removeAttribute('inert');
            if (activateBtn) {
                activateBtn.disabled = false;
                activateBtn.textContent = '▶ Animar o mapa';
            }
            if (gateErrorEl) gateErrorEl.textContent = '';
        }

        function setStatus(text, isError = false) {
            statusEl.textContent = text;
            statusEl.classList.toggle('is-error', isError);
        }

        function updateBoundsLabels(rangeKey) {
            const bounds = RANGE_BOUNDS[rangeKey] || RANGE_BOUNDS['15d'];
            minLabel.textContent = bounds[0];
            maxLabel.textContent = bounds[1];
        }

        function buildUnwrappedSeries(data) {
            const frames = data.frames || [];
            if (frames.length < 2) return null;

            const pointSlugs = Object.keys(domMap).filter((slug) => Boolean(frames[0].p?.[slug]));
            const unwrapped = {};

            for (const slug of pointSlugs) {
                const u = new Array(frames.length);
                const speeds = new Array(frames.length);

                u[0] = frames[0].p[slug][0];
                speeds[0] = frames[0].p[slug][1];

                for (let i = 1; i < frames.length; i++) {
                    const prevLon = frames[i - 1].p[slug][0];
                    const currLon = frames[i].p[slug][0];
                    const prevSpd = frames[i - 1].p[slug][1];
                    const currSpd = frames[i].p[slug][1];
                    const dtDays = (frames[i].t - frames[i - 1].t) / 86400;

                    const expectedDelta = ((prevSpd + currSpd) / 2) * dtDays;
                    const wrappedDiff = angularDiffSigned(currLon, prevLon);
                    const turns = Math.round((expectedDelta - wrappedDiff) / 360);

                    u[i] = u[i - 1] + wrappedDiff + (turns * 360);
                    speeds[i] = currSpd;
                }

                unwrapped[slug] = { u, speeds };
            }

            return {
                baseTimestamp: data.base_timestamp,
                startTimestamp: data.start_timestamp,
                endTimestamp: data.end_timestamp,
                times: frames.map((f) => f.t),
                planets: unwrapped,
                pointSlugs,
            };
        }

        function interpolateAt(series, targetTime) {
            const times = series.times;
            const lastIdx = times.length - 1;
            const clamped = Math.max(times[0], Math.min(times[lastIdx], targetTime));

            let idx = 0;
            if (clamped >= times[lastIdx]) {
                idx = lastIdx - 1;
            } else {
                let lo = 0;
                let hi = lastIdx - 1;
                while (lo <= hi) {
                    const mid = (lo + hi) >> 1;
                    if (times[mid] <= clamped && clamped <= times[mid + 1]) {
                        idx = mid;
                        break;
                    }
                    if (times[mid] < clamped) lo = mid + 1;
                    else hi = mid - 1;
                }
            }

            const t0 = times[idx];
            const t1 = times[idx + 1];
            const dtDays = (t1 - t0) / 86400;
            const s = dtDays > 0 ? (clamped - t0) / (t1 - t0) : 0;
            const s2 = s * s;
            const s3 = s2 * s;

            const h00 = (2 * s3) - (3 * s2) + 1;
            const h10 = s3 - (2 * s2) + s;
            const h01 = (-2 * s3) + (3 * s2);
            const h11 = s3 - s2;

            const dh00 = (6 * s2) - (6 * s);
            const dh10 = (3 * s2) - (4 * s) + 1;
            const dh01 = (-6 * s2) + (6 * s);
            const dh11 = (3 * s2) - (2 * s);

            const result = {};

            for (const slug of series.pointSlugs) {
                const track = series.planets[slug];
                const u0 = track.u[idx];
                const u1 = track.u[idx + 1];
                const v0 = track.speeds[idx] * dtDays;
                const v1 = track.speeds[idx + 1] * dtDays;

                const uVal = (h00 * u0) + (h10 * v0) + (h01 * u1) + (h11 * v1);
                const spd = dtDays > 0
                    ? ((dh00 * u0) + (dh10 * v0) + (dh01 * u1) + (dh11 * v1)) / dtDays
                    : track.speeds[idx];

                result[slug] = {
                    lon: norm360(uVal),
                    speed: spd,
                    isRetro: spd < 0,
                };
            }

            return { timestamp: clamped, planets: result };
        }

        function ensureGuideElement(slug, refs) {
            if (refs.guide) return refs.guide;

            const guide = createSvgElement('line', {
                'data-point': slug,
                'data-role': 'guide',
                stroke: svgCfg.guideColor,
                'stroke-width': svgCfg.guideWidth,
                'stroke-dasharray': svgCfg.guideDash,
                'stroke-opacity': '0.6',
            });
            if (svgCfg.mode === 'biwheel') {
                guide.setAttribute('data-ring', svgCfg.ring);
            }

            planetsContainer.insertBefore(guide, refs.glyph);
            refs.guide = guide;
            return guide;
        }

        function ensureRetroElement(refs) {
            if (refs.retro) return refs.retro;

            const retro = createSvgElement('text', {
                'data-role': 'retro',
                x: svgCfg.rxRight,
                y: svgCfg.rxTop,
                'font-size': svgCfg.rxFontSize,
                'font-family': svgCfg.fontBody,
                'font-weight': 'bold',
                fill: '#ef4444',
            });
            retro.textContent = 'R';
            refs.glyph.appendChild(retro);
            refs.retro = retro;
            return retro;
        }

        function renderPlanetsFrame(planetsState) {
            const { cx, cy, ascLon } = svgCfg;
            const items = [];

            for (const [slug, p] of Object.entries(planetsState)) {
                if (!domMap[slug]) continue;
                const exactAngle = toDisplayAngle(p.lon, ascLon);
                items.push({
                    slug,
                    lon: p.lon,
                    isRetro: p.isRetro,
                    exactAngle,
                    renderAngle: exactAngle,
                });
            }

            resolveAngularCollisions(items, svgCfg.minSeparation);

            const planetLabels = config.translations?.planets || {};
            const signLabels = config.translations?.signs || [];
            const outerPrefix = config.translations?.outerPrefix || 'Externo';
            const exactSuffix = config.translations?.exactSuffix || 'Posição Exata';
            const ringPrefix = svgCfg.mode === 'biwheel' ? `${outerPrefix} — ` : '';

            for (const item of items) {
                const refs = domMap[item.slug];
                const ptName = planetLabels[item.slug] || item.slug;
                const posLabel = formatPositionLabel(item.lon, signLabels);

                const tickInner = polarToCartesian(item.exactAngle, svgCfg.ticksInnerR, cx, cy);
                const tickOuter = polarToCartesian(item.exactAngle, svgCfg.ticksOuterR, cx, cy);

                if (refs.tick) {
                    refs.tick.setAttribute('x1', tickInner.x);
                    refs.tick.setAttribute('y1', tickInner.y);
                    refs.tick.setAttribute('x2', tickOuter.x);
                    refs.tick.setAttribute('y2', tickOuter.y);
                    if (refs.tickTitle) {
                        refs.tickTitle.textContent = `${ringPrefix}${ptName}: ${posLabel} (${exactSuffix})`;
                    }
                }

                const angleDisplacement = Math.abs(angularDiffSigned(item.renderAngle, item.exactAngle));
                if (angleDisplacement > 0.8) {
                    const guide = ensureGuideElement(item.slug, refs);
                    let tickStart = tickInner;
                    let guideTargetRadius = svgCfg.planetsDistance + svgCfg.guideAnchorOffset;

                    if (svgCfg.mode === 'biwheel') {
                        const tickIsOutsidePlanet = svgCfg.ticksInnerR > svgCfg.planetsDistance;
                        tickStart = tickIsOutsidePlanet ? tickInner : tickOuter;
                        const isOutwardLabels = svgCfg.labelDirection === 'outward';
                        const labelsBetween = svgCfg.showDegrees
                            && ((tickIsOutsidePlanet && isOutwardLabels) || (!tickIsOutsidePlanet && !isOutwardLabels));

                        if (labelsBetween) {
                            guideTargetRadius = tickIsOutsidePlanet
                                ? (svgCfg.minRadius + 7.0)
                                : (svgCfg.minRadius - 7.0);
                        }
                    }

                    const symEdge = polarToCartesian(item.renderAngle, guideTargetRadius, cx, cy);
                    guide.style.display = '';
                    guide.setAttribute('x1', tickStart.x);
                    guide.setAttribute('y1', tickStart.y);
                    guide.setAttribute('x2', symEdge.x);
                    guide.setAttribute('y2', symEdge.y);
                } else if (refs.guide) {
                    refs.guide.style.display = 'none';
                }

                const pos = polarToCartesian(item.renderAngle, svgCfg.planetsDistance, cx, cy);
                if (refs.glyph) {
                    refs.glyph.setAttribute('transform', `translate(${pos.x}, ${pos.y})`);
                    if (refs.glyphTitle) {
                        const rxText = item.isRetro ? ' (R)' : '';
                        refs.glyphTitle.textContent = `${ringPrefix}${ptName}: ${posLabel}${rxText}`;
                    }
                }

                if (svgCfg.showRetrograde) {
                    if (item.isRetro) {
                        const retroEl = ensureRetroElement(refs);
                        retroEl.style.display = '';
                    } else if (refs.retro) {
                        refs.retro.style.display = 'none';
                    }
                }

                if (svgCfg.showDegrees) {
                    const { degStr, minStr } = formatDegreesInSign(item.lon);

                    if (refs.deg) {
                        const degPos = polarToCartesian(item.renderAngle, svgCfg.degRadius, cx, cy);
                        refs.deg.setAttribute('x', degPos.x);
                        refs.deg.setAttribute('y', degPos.y);
                        refs.deg.textContent = degStr;
                    }

                    if (refs.min) {
                        const minPos = polarToCartesian(item.renderAngle, svgCfg.minRadius, cx, cy);
                        refs.min.setAttribute('x', minPos.x);
                        refs.min.setAttribute('y', minPos.y);
                        refs.min.textContent = minStr;
                    }
                }
            }
        }

        function findBestAspect(slug1, lon1, slug2, lon2) {
            const actualAngle = angularDistance(lon1, lon2);
            const hasLuminary = LUMINARIES.has(slug1) || LUMINARIES.has(slug2);
            const majorMaxOrb = hasLuminary ? config.orbLuminaries : config.orbGeneral;
            const minorMaxOrb = Math.min(majorMaxOrb * 0.4, 2.0);

            let best = null;
            for (const def of ASPECT_DEFS) {
                if (def.category === 'minor' && !config.includeMinors) continue;

                const allowedOrb = def.category === 'minor' ? minorMaxOrb : majorMaxOrb;
                const orb = Math.abs(actualAngle - def.angle);

                if (orb <= allowedOrb && (!best || orb < best.orb)) {
                    best = {
                        type: def.type,
                        category: def.category,
                        orb,
                    };
                }
            }

            return best;
        }

        function renderAspectsFrame(planetsState) {
            const aspCfg = svgCfg.aspects;
            if (!aspectsContainer || !aspCfg?.showLines) return;

            const { cx, cy, ascLon } = svgCfg;
            const radius = aspCfg.radius;
            const colors = aspCfg.colors || {};
            const planetLabels = config.translations?.planets || {};
            const aspectLabels = config.translations?.aspects || {};
            const innerPrefix = config.translations?.innerPrefix || 'Interno';
            const outerPrefix = config.translations?.outerPrefix || 'Externo';

            const matches = [];

            if (svgCfg.mode === 'biwheel') {
                const innerPoints = svgCfg.innerPoints || {};
                for (const [slug1, lon1] of Object.entries(innerPoints)) {
                    if (EXCLUDED_FROM_ASPECTS.has(slug1)) continue;
                    if (!aspCfg.showAngleLines && ANGLE_KEYS.has(slug1)) continue;
                    if (!aspCfg.showNodeLines && NODE_KEYS.has(slug1)) continue;

                    for (const [slug2, p2] of Object.entries(planetsState)) {
                        if (EXCLUDED_FROM_ASPECTS.has(slug2)) continue;
                        if (!aspCfg.showAngleLines && ANGLE_KEYS.has(slug2)) continue;
                        if (!aspCfg.showNodeLines && NODE_KEYS.has(slug2)) continue;

                        const match = findBestAspect(slug1, lon1, slug2, p2.lon);
                        if (match) {
                            matches.push({
                                ...match,
                                lon1,
                                lon2: p2.lon,
                                title: `${innerPrefix} ${planetLabels[slug1] || slug1} ${aspectLabels[match.type] || match.type} ${outerPrefix} ${planetLabels[slug2] || slug2} (${formatOrb(match.orb)})`,
                            });
                        }
                    }
                }
            } else {
                const slugs = Object.keys(planetsState).filter((s) => !EXCLUDED_FROM_ASPECTS.has(s));
                for (let i = 0; i < slugs.length; i++) {
                    const slug1 = slugs[i];
                    if (!aspCfg.showNodeLines && NODE_KEYS.has(slug1)) continue;

                    for (let j = i + 1; j < slugs.length; j++) {
                        const slug2 = slugs[j];
                        if (!aspCfg.showNodeLines && NODE_KEYS.has(slug2)) continue;

                        const lon1 = planetsState[slug1].lon;
                        const lon2 = planetsState[slug2].lon;
                        const match = findBestAspect(slug1, lon1, slug2, lon2);
                        if (match) {
                            matches.push({
                                ...match,
                                lon1,
                                lon2,
                                title: `${planetLabels[slug1] || slug1} ${aspectLabels[match.type] || match.type} ${planetLabels[slug2] || slug2} (${formatOrb(match.orb)})`,
                            });
                        }
                    }
                }
            }

            matches.sort((a, b) => a.orb - b.orb);

            const fragment = document.createDocumentFragment();
            const baseOpacity = svgCfg.mode === 'biwheel' ? '0.80' : '0.85';

            for (const asp of matches) {
                const ang1 = toDisplayAngle(asp.lon1, ascLon);
                const ang2 = toDisplayAngle(asp.lon2, ascLon);
                const pt1 = polarToCartesian(ang1, radius, cx, cy);
                const pt2 = polarToCartesian(ang2, radius, cx, cy);
                const isMinor = asp.category === 'minor';

                const line = createSvgElement('line', {
                    x1: pt1.x,
                    y1: pt1.y,
                    x2: pt2.x,
                    y2: pt2.y,
                    stroke: colors[asp.type] || '#94a3b8',
                    'stroke-width': aspCfg.strokeWidth,
                    'stroke-opacity': isMinor ? '0.45' : baseOpacity,
                });
                if (isMinor) {
                    line.setAttribute('stroke-dasharray', '3,3');
                }

                const titleEl = createSvgElement('title');
                titleEl.textContent = asp.title;
                line.appendChild(titleEl);
                fragment.appendChild(line);
            }

            aspectsContainer.replaceChildren(fragment);
        }

        function applySliderValue(val) {
            currentSliderVal = Math.max(0, Math.min(SLIDER_MAX, val));
            slider.value = String(Math.round(currentSliderVal));
            resetBtn.disabled = Math.abs(currentSliderVal - SLIDER_CENTER) < 1;

            if (!activeSeries) return;

            const ratio = currentSliderVal / SLIDER_MAX;
            const targetTime = activeSeries.startTimestamp + ratio * (activeSeries.endTimestamp - activeSeries.startTimestamp);
            const state = interpolateAt(activeSeries, targetTime);

            dtLabel.textContent = dtFormatter.format(new Date(state.timestamp * 1000)).replace(',', '');
            offsetLabel.textContent = formatOffsetLabel(state.timestamp - activeSeries.baseTimestamp);

            renderPlanetsFrame(state.planets);
            renderAspectsFrame(state.planets);
        }

        async function loadRange(rangeKey) {
            updateBoundsLabels(rangeKey);

            if (seriesCache.has(rangeKey)) {
                activeSeries = seriesCache.get(rangeKey);
                setStatus('');
                return true;
            }

            if (isLoading) return false;
            isLoading = true;
            setStatus('Calculando efemérides...');

            try {
                const res = await fetch(config.endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                    },
                    body: JSON.stringify({
                        base_datetime: config.baseDatetime,
                        timezone: config.timezone,
                        range: rangeKey,
                    }),
                });

                const data = await res.json();
                if (!res.ok) {
                    throw new Error(data.error || `Erro ${res.status}`);
                }

                const series = buildUnwrappedSeries(data);
                if (!series) {
                    throw new Error('Dados insuficientes para animar.');
                }

                seriesCache.set(rangeKey, series);
                activeSeries = series;
                setStatus('');
                return true;
            } catch (err) {
                setStatus(err.message || 'Erro ao carregar animação.', true);
                return false;
            } finally {
                isLoading = false;
            }
        }

        function stopPlay() {
            isPlaying = false;
            lastFrameTime = null;
            if (rafId !== null) {
                cancelAnimationFrame(rafId);
                rafId = null;
            }
            playBtn.textContent = '▶ Animar';
        }

        function tickPlay(now) {
            if (!isPlaying || !activeSeries) return;

            if (lastFrameTime !== null) {
                const elapsedMs = now - lastFrameTime;
                const speed = parseFloat(speedSelect.value) || 1;
                const deltaVal = (elapsedMs / FULL_PLAY_DURATION_MS) * SLIDER_MAX * speed;
                const nextVal = currentSliderVal + deltaVal;

                if (nextVal >= SLIDER_MAX) {
                    applySliderValue(SLIDER_MAX);
                    stopPlay();
                    return;
                }

                applySliderValue(nextVal);
            }

            lastFrameTime = now;
            rafId = requestAnimationFrame(tickPlay);
        }

        async function startPlay() {
            const ok = await loadRange(rangeSelect.value);
            if (!ok) return;

            if (currentSliderVal >= SLIDER_MAX - 1) {
                applySliderValue(0);
            }

            isPlaying = true;
            lastFrameTime = null;
            playBtn.textContent = '⏸ Pausar';
            rafId = requestAnimationFrame(tickPlay);
        }

        playBtn.addEventListener('click', function () {
            if (isPlaying) {
                stopPlay();
            } else {
                startPlay();
            }
        });

        slider.addEventListener('input', async function () {
            if (isPlaying) stopPlay();

            const targetVal = Number(this.value);
            if (!activeSeries) {
                pendingSliderVal = targetVal;
                const ok = await loadRange(rangeSelect.value);
                if (ok && pendingSliderVal !== null) {
                    applySliderValue(pendingSliderVal);
                    pendingSliderVal = null;
                }
                return;
            }

            applySliderValue(targetVal);
        });

        // rangeSelect.addEventListener('change', async function () {
        //     const wasPlaying = isPlaying;
        //     if (wasPlaying) stopPlay();

        //     const prevRangeOk = await loadRange(this.value);
        //     if (!prevRangeOk) return;

        //     applySliderValue(SLIDER_CENTER);
        //     if (wasPlaying || pendingPlayAfterLoad) {
        //         pendingPlayAfterLoad = false;
        //         startPlay();
        //     }
        // });
        rangeSelect.addEventListener('change', async function () {
            const rangeKey = this.value;
            const wasPlaying = isPlaying;
            if (wasPlaying) stopPlay();

            if (!seriesCache.has(rangeKey)) {
                resumePlayOnUnlock = wasPlaying;
                lockGate('Carregando efemérides...', true);

                const ok = await loadRange(rangeKey);
                if (!ok) {
                    lockGate('↻ Tentar novamente', false);
                    if (gateErrorEl) {
                        gateErrorEl.textContent = statusEl.textContent || 'Erro ao carregar efemérides.';
                    }
                    setStatus('');
                    return;
                }

                currentLoadedRange = rangeKey;
                unlockGate();
                resumePlayOnUnlock = false;
            } else {
                await loadRange(rangeKey);
                currentLoadedRange = rangeKey;
            }

            applySliderValue(SLIDER_CENTER);
            if (wasPlaying) {
                startPlay();
            }
        });

        resetBtn.addEventListener('click', function () {
            stopPlay();
            currentSliderVal = SLIDER_CENTER;
            slider.value = String(SLIDER_CENTER);
            resetBtn.disabled = true;

            planetsContainer.innerHTML = originalPlanetsHtml;
            refreshDomMap();

            if (aspectsContainer) {
                aspectsContainer.innerHTML = originalAspectsHtml;
            }

            dtLabel.textContent = originalDtText;
            offsetLabel.textContent = 'Original';
            setStatus('');
        });

        // if (activateBtn && gateEl) {
        //     activateBtn.addEventListener('click', async function () {
        //         activateBtn.disabled = true;
        //         activateBtn.textContent = 'Carregando efemérides...';
        //         if (gateErrorEl) gateErrorEl.textContent = '';

        //         const ok = await loadRange(rangeSelect.value);

        //         if (ok) {
        //             root.classList.remove('is-locked');
        //             if (innerEl) innerEl.removeAttribute('inert');
        //             gateEl.remove();
        //             // Se quiser que já saia tocando ao destravar, descomente:
        //             // startPlay();
        //         } else {
        //             activateBtn.disabled = false;
        //             activateBtn.textContent = '▶ Animar o mapa';
        //             if (gateErrorEl) {
        //                 gateErrorEl.textContent = statusEl.textContent || 'Erro ao carregar efemérides.';
        //             }
        //             setStatus('');
        //         }
        //     });
        // }
        if (activateBtn && gateEl) {
            activateBtn.addEventListener('click', async function () {
                const targetRange = rangeSelect.value;
                const isRangeSwitch = currentLoadedRange !== null && currentLoadedRange !== targetRange;

                lockGate('Carregando efemérides...', true);

                const ok = await loadRange(targetRange);

                if (ok) {
                    currentLoadedRange = targetRange;
                    unlockGate();

                    if (isRangeSwitch) {
                        applySliderValue(SLIDER_CENTER);
                    }

                    if (resumePlayOnUnlock) {
                        resumePlayOnUnlock = false;
                        startPlay();
                    }
                } else {
                    lockGate(currentLoadedRange !== null ? '↻ Tentar novamente' : '▶ Animar o mapa', false);
                    if (gateErrorEl) {
                        gateErrorEl.textContent = statusEl.textContent || 'Erro ao carregar efemérides.';
                    }
                    setStatus('');
                }
            });
        }

        updateBoundsLabels(rangeSelect.value);
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-animate-chart]').forEach(initPlayer);
    });
})();
