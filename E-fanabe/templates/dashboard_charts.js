/**
 * E-Fanabe — Graphiques modernes et compteurs animés à chaque scroll
 * Palette stricte : #009fe3 (bleu), #f6a000 (ambre), #5c5c5b (gris)
 */
(function (window) {
    'use strict';

    const PALETTE = {
        blue: '#009fe3',
        blueSoft: 'rgba(0, 159, 227, 0.16)',
        blueMid: 'rgba(0, 159, 227, 0.85)',
        amber: '#f6a000',
        amberSoft: 'rgba(246, 160, 0, 0.18)',
        amberMid: 'rgba(246, 160, 0, 0.85)',
        gray: '#5c5c5b',
        graySoft: 'rgba(92, 92, 91, 0.12)',
        grayGrid: 'rgba(92, 92, 91, 0.14)',
        white: '#ffffff',
    };

    function animateCounter(el) {
        const raw = el.getAttribute('data-count');
        if (raw === null) return;
        const target = parseFloat(raw);
        if (Number.isNaN(target)) return;

        const decimals = parseInt(el.getAttribute('data-decimals') || '0', 10);
        const suffix = el.getAttribute('data-suffix') || '';
        const duration = 700;
        const startTime = performance.now();

        if (el._efAnimFrame) {
            cancelAnimationFrame(el._efAnimFrame);
        }

        function tick(now) {
            const progress = Math.min((now - startTime) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            const current = target * eased;
            el.textContent = (decimals > 0 ? current.toFixed(decimals) : Math.round(current)) + suffix;
            if (progress < 1) {
                el._efAnimFrame = requestAnimationFrame(tick);
            } else {
                el.textContent = (decimals > 0 ? target.toFixed(decimals) : String(target)) + suffix;
            }
        }

        el._efAnimFrame = requestAnimationFrame(tick);
    }

    function applyChartDefaults() {
        if (!window.Chart) return;
        Chart.defaults.color = PALETTE.gray;
        Chart.defaults.font.family = "'Segoe UI', Tahoma, Geneva, Verdana, sans-serif";
        Chart.defaults.font.size = 12;
        Chart.defaults.plugins.tooltip.backgroundColor = PALETTE.gray;
        Chart.defaults.plugins.tooltip.titleColor = PALETTE.white;
        Chart.defaults.plugins.tooltip.bodyColor = PALETTE.white;
        Chart.defaults.plugins.tooltip.borderColor = PALETTE.blue;
        Chart.defaults.plugins.tooltip.borderWidth = 1;
        Chart.defaults.plugins.tooltip.padding = 10;
        Chart.defaults.plugins.tooltip.cornerRadius = 8;
        Chart.defaults.plugins.legend.labels.usePointStyle = true;
        Chart.defaults.plugins.legend.labels.boxWidth = 10;
    }

    function buildChartConfig(spec) {
        const cfg = spec.build(PALETTE);
        cfg.options = cfg.options || {};
        cfg.options.responsive = true;
        cfg.options.maintainAspectRatio = false;
        cfg.options.animation = Object.assign({
            duration: 950,
            easing: 'easeOutQuart',
        }, cfg.options.animation || {});

        if (cfg.type === 'doughnut' || cfg.type === 'pie') {
            cfg.options.animation.animateRotate = true;
            cfg.options.animation.animateScale = true;
        }

        if (cfg.options.scales) {
            Object.values(cfg.options.scales).forEach(function (axis) {
                if (!axis) return;
                axis.grid = Object.assign({ color: PALETTE.grayGrid }, axis.grid || {});
                axis.ticks = Object.assign({ color: PALETTE.gray }, axis.ticks || {});
            });
        }
        return cfg;
    }

    function init(specs) {
        applyChartDefaults();

        const chartMap = new Map();
        const activeInstances = new Map();

        (specs || []).forEach(function (spec) {
            const canvas = document.getElementById(spec.canvasId);
            if (!canvas) return;
            const card = canvas.closest('.ef-chart-card') || canvas.parentElement;
            chartMap.set(card, { canvas: canvas, spec: spec });
        });

        // Observer pour ré-animer chaque graphique et carte à chaque scroll
        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                const target = entry.target;

                if (entry.isIntersecting) {
                    target.classList.add('is-visible');

                    // Animer les compteurs KPI à l'intérieur si présents
                    target.querySelectorAll('.ef-kpi-value[data-count]').forEach(animateCounter);
                    if (target.matches('.ef-kpi-value[data-count]')) {
                        animateCounter(target);
                    }

                    // Créer / relancer l'animation du graphique
                    if (chartMap.has(target) && window.Chart) {
                        const item = chartMap.get(target);
                        if (item.spec.isEmpty) return;

                        const prev = activeInstances.get(target);
                        if (prev) {
                            prev.destroy();
                        }
                        const ctx = item.canvas.getContext('2d');
                        const chartInstance = new Chart(ctx, buildChartConfig(item.spec));
                        activeInstances.set(target, chartInstance);
                    }
                } else {
                    target.classList.remove('is-visible');
                    if (chartMap.has(target)) {
                        const prev = activeInstances.get(target);
                        if (prev) {
                            prev.destroy();
                            activeInstances.delete(target);
                        }
                    }
                }
            });
        }, {
            threshold: 0.18,
        });

        chartMap.forEach(function (_val, card) {
            observer.observe(card);
        });

        document.querySelectorAll('.ef-scroll-reveal').forEach(function (el) {
            observer.observe(el);
        });

        document.querySelectorAll('.ef-kpi-value[data-count]').forEach(function (el) {
            observer.observe(el);
        });
    }

    window.EfanabeCharts = {
        PALETTE: PALETTE,
        init: init,
    };
})(window);
