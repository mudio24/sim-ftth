import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    DoughnutController,
    Legend,
    LinearScale,
    Tooltip,
} from 'chart.js';

Chart.register(
    DoughnutController,
    BarController,
    ArcElement,
    BarElement,
    CategoryScale,
    LinearScale,
    Tooltip,
    Legend,
);

function isDarkMode() {
    return document.documentElement.classList.contains('dark');
}

function makeCenterTextPlugin(centerValue, centerLabel, dark) {
    return {
        id: 'centerText',
        afterDraw(chart) {
            if (!centerValue) {
                return;
            }
            const { ctx, chartArea } = chart;
            if (!chartArea) {
                return;
            }
            const x = (chartArea.left + chartArea.right) / 2;
            const y = (chartArea.top + chartArea.bottom) / 2;

            ctx.save();
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.font = '800 20px ui-monospace, SFMono-Regular, Menlo, monospace';
            ctx.fillStyle = dark ? '#f8fafc' : '#0f172a';
            ctx.fillText(String(centerValue), x, y - 6);

            if (centerLabel) {
                ctx.font = '600 10px "Instrument Sans", ui-sans-serif, system-ui, sans-serif';
                ctx.fillStyle = dark ? '#94a3b8' : '#64748b';
                ctx.fillText(String(centerLabel).toUpperCase(), x, y + 13);
            }
            ctx.restore();
        },
    };
}

function buildBarGradient(ctx, chartArea, kind) {
    if (!chartArea) {
        return kind === 'amber' ? '#f59e0b' : '#0ea5e9';
    }
    const gradient = ctx.createLinearGradient(0, chartArea.bottom, 0, chartArea.top);
    if (kind === 'amber') {
        gradient.addColorStop(0, '#ea580c');
        gradient.addColorStop(0.55, '#f59e0b');
        gradient.addColorStop(1, '#facc15');
    } else {
        gradient.addColorStop(0, '#1d4ed8');
        gradient.addColorStop(0.55, '#0284c7');
        gradient.addColorStop(1, '#22d3ee');
    }

    return gradient;
}

function initDashboardCharts() {
    const dark = isDarkMode();
    const legendColor = dark ? '#cbd5e1' : '#475569';
    const tickColor = dark ? '#94a3b8' : '#64748b';
    const gridColor = dark ? 'rgba(51, 65, 85, 0.45)' : 'rgba(203, 213, 225, 0.65)';

    document.querySelectorAll('canvas[data-chart-config]').forEach((canvas) => {
        const rawConfig = canvas.getAttribute('data-chart-config');
        if (!rawConfig) {
            return;
        }

        const existing = Chart.getChart(canvas);
        if (existing) {
            existing.destroy();
        }

        let config;
        try {
            config = JSON.parse(rawConfig);
        } catch {
            return;
        }

        if (config.gradient && Array.isArray(config.data?.datasets) && config.data.datasets[0]) {
            const kind = config.gradient;
            config.data.datasets[0].backgroundColor = (context) => {
                const { ctx, chartArea } = context.chart;

                return buildBarGradient(ctx, chartArea, kind);
            };
        }

        const baseOptions = config.options ?? {};
        const scales = baseOptions.scales ? { ...baseOptions.scales } : undefined;
        if (scales) {
            Object.keys(scales).forEach((axis) => {
                scales[axis] = {
                    ...scales[axis],
                    grid: {
                        color: axis === 'y' ? gridColor : 'transparent',
                        ...(scales[axis].grid ?? {}),
                    },
                    ticks: {
                        color: tickColor,
                        font: { size: 11 },
                        ...(scales[axis].ticks ?? {}),
                    },
                };
            });
        }

        const plugins = [];
        if (config.type === 'doughnut' && config.centerValue) {
            plugins.push(makeCenterTextPlugin(config.centerValue, config.centerLabel, dark));
        }

        new Chart(canvas, {
            type: config.type,
            data: config.data,
            plugins,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: 240 },
                ...baseOptions,
                scales,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 10,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 12,
                            color: legendColor,
                            font: { size: 11, weight: '600' },
                        },
                    },
                    tooltip: {
                        backgroundColor: dark ? 'rgba(15, 23, 42, 0.96)' : 'rgba(15, 23, 42, 0.92)',
                        titleColor: '#f8fafc',
                        bodyColor: '#e2e8f0',
                        borderColor: dark ? 'rgba(34, 211, 238, 0.35)' : 'rgba(14, 165, 233, 0.3)',
                        borderWidth: 1,
                        padding: 10,
                        cornerRadius: 10,
                    },
                    ...(baseOptions.plugins ?? {}),
                },
            },
        });
    });
}

document.addEventListener('DOMContentLoaded', initDashboardCharts);
document.addEventListener('livewire:navigated', initDashboardCharts);
window.addEventListener('theme-changed', () => requestAnimationFrame(initDashboardCharts));
document.addEventListener('livewire:init', () => {
    if (window.Livewire && typeof window.Livewire.hook === 'function') {
        window.Livewire.hook('morph.updated', () => {
            requestAnimationFrame(initDashboardCharts);
        });
    }
});
