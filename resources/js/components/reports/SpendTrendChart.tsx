import { router } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import { loadApexCharts, type ApexChartInstance } from '@/lib/apexcharts';
import { useTranslation } from '@/lib/i18n';

/**
 * The Spend Trend bar chart: one bar per month with spend, drawn by ApexCharts with the options the Blade page used.
 * Clicking a bar opens that month's Disbursement Register. The chart is destroyed when the page leaves or its data
 * changes.
 */
export function SpendTrendChart({ labels, totals, counts, drillUrls }: { labels: string[]; totals: number[]; counts: number[]; drillUrls: string[] }) {
    const { t } = useTranslation();
    const element = useRef<HTMLDivElement>(null);
    const requestsLabel = useRef(t);
    requestsLabel.current = t;

    useEffect(() => {
        let chart: ApexChartInstance | null = null;
        let cancelled = false;

        const options = {
            series: [{ name: t('reports.spend_trend.total_disbursed'), data: totals }],
            chart: {
                type: 'bar',
                height: 280,
                toolbar: { show: false },
                events: {
                    dataPointSelection: (_event: unknown, _chartContext: unknown, config: { dataPointIndex: number }) => {
                        const url = drillUrls[config.dataPointIndex];
                        if (url) {
                            router.visit(url);
                        }
                    },
                },
            },
            plotOptions: {
                bar: { borderRadius: 4, columnWidth: '55%', cursor: 'pointer' },
            },
            dataLabels: { enabled: false },
            colors: ['var(--color-primary)'],
            xaxis: {
                categories: labels,
                axisBorder: { show: false },
                axisTicks: { show: false },
                labels: { style: { colors: 'var(--color-secondary-foreground)', fontSize: '12px' } },
            },
            yaxis: {
                axisTicks: { show: false },
                labels: {
                    style: { colors: 'var(--color-secondary-foreground)', fontSize: '12px' },
                    formatter: (value: number) => {
                        if (value >= 1000000) {
                            return (value / 1000000).toFixed(1) + 'M';
                        }
                        if (value >= 1000) {
                            return (value / 1000).toFixed(0) + 'K';
                        }

                        return value;
                    },
                },
            },
            tooltip: {
                custom: ({ dataPointIndex }: { dataPointIndex: number }) => {
                    const total = new Intl.NumberFormat().format(totals[dataPointIndex] ?? 0);

                    return (
                        '<div class="flex flex-col gap-1 p-3">' +
                        '<div class="text-xs font-medium">' +
                        escapeHtml(labels[dataPointIndex] ?? '') +
                        '</div>' +
                        '<div class="text-sm font-semibold">' +
                        total +
                        '</div>' +
                        '<div class="text-xs text-secondary-foreground">' +
                        escapeHtml(requestsLabel.current('reports.spend_trend.tooltip_requests', { count: counts[dataPointIndex] ?? 0 })) +
                        '</div>' +
                        '</div>'
                    );
                },
            },
            grid: {
                borderColor: 'var(--color-border)',
                strokeDashArray: 4,
                yaxis: { lines: { show: true } },
                xaxis: { lines: { show: false } },
            },
            states: {
                hover: { filter: { type: 'darken', value: 0.85 } },
            },
        };

        void loadApexCharts().then((ApexCharts) => {
            if (cancelled || !element.current) {
                return;
            }

            chart = new ApexCharts(element.current, options);
            void chart.render();
        });

        return () => {
            cancelled = true;
            chart?.destroy();
        };
        // The series name is translated once per mount; the tooltip reads the current translator through the ref.
    }, [labels, totals, counts, drillUrls]);

    return <div id="spend_trend_chart" ref={element}></div>;
}

function escapeHtml(value: string): string {
    return value.replace(/[&<>"']/g, (character) => `&#${character.charCodeAt(0)};`);
}
