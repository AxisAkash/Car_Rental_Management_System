/* =========================================================================
   Admin: order status changes and the dashboard chart.
   ========================================================================= */
'use strict';

document.addEventListener('DOMContentLoaded', () => {
  const { fetchJson, toast, reportError, confirmAction, escapeHtml } = Nordvale;

  /* ----- Order status ------------------------------------------------------
     <select data-status-select data-url data-current data-order>: confirm first,
     save with fetchJson, and roll the dropdown back if anything fails. */
  document.querySelectorAll('[data-status-select]').forEach((select) => {
    select.addEventListener('change', async () => {
      const previous = select.dataset.current;
      const next = select.value;
      if (next === previous) return;
      const fromLabel = select.querySelector(`option[value="${previous}"]`)?.textContent || previous;
      const toLabel = select.selectedOptions[0]?.textContent || next;

      const ok = await confirmAction({
        title: `Change order #${select.dataset.order}?`,
        message: `Status will change from “${fromLabel}” to “${toLabel}”. This is recorded in the order history and cannot be undone.`,
        confirmLabel: `Mark as ${toLabel.toLowerCase()}`,
        danger: next === 'cancelled',
      });
      if (!ok) { select.value = previous; return; }

      select.disabled = true;
      try {
        const data = await fetchJson(select.dataset.url, { data: { status: next } });
        select.dataset.current = data.status;
        select.innerHTML = `<option value="${escapeHtml(data.status)}" selected>${escapeHtml(data.label)}</option>`
          + data.next.map((s) => `<option value="${escapeHtml(s.value)}">${escapeHtml(s.label)}</option>`).join('');
        const scope = select.closest('[data-order-scope]') || document;
        scope.querySelectorAll('[data-status-badge]').forEach((badge) => { badge.outerHTML = data.badge; });
        select.disabled = data.next.length === 0;
        toast(data.message);
      } catch (error) {
        select.value = previous; // roll back
        select.disabled = false;
        reportError(error);
      }
    });
  });

  /* ----- Dashboard chart --------------------------------------------------- */
  const canvas = document.querySelector('[data-chart]');
  if (canvas && window.Chart) {
    const series = JSON.parse(canvas.dataset.series);
    const css = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    const palette = () => ({
      bar: css('--color-accent'),
      line: css('--color-info'),
      text: css('--color-text-muted'),
      grid: css('--color-border'),
      font: css('--font-sans'),
    });

    let colors = palette();
    const chart = new Chart(canvas, {
      data: {
        labels: series.map((m) => m.label),
        datasets: [
          { type: 'bar', label: 'Revenue (৳)', data: series.map((m) => m.revenue), backgroundColor: colors.bar, borderRadius: 6, yAxisID: 'revenue', order: 2 },
          { type: 'line', label: 'Orders', data: series.map((m) => m.orders), borderColor: colors.line, backgroundColor: colors.line, tension: 0.3, pointRadius: 4, yAxisID: 'orders', order: 1 },
        ],
      },
      options: {
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: { position: 'bottom', labels: { color: colors.text, usePointStyle: true, boxWidth: 8, font: { family: colors.font } } },
          tooltip: { callbacks: { label: (ctx) => (ctx.dataset.yAxisID === 'revenue' ? ` Revenue: ৳${ctx.parsed.y.toLocaleString('en-US')}` : ` Orders: ${ctx.parsed.y}`) } },
        },
        scales: {
          x: { ticks: { color: colors.text }, grid: { display: false } },
          revenue: { position: 'left', beginAtZero: true, ticks: { color: colors.text, callback: (v) => `৳${Number(v).toLocaleString('en-US')}` }, grid: { color: colors.grid } },
          orders: { position: 'right', beginAtZero: true, ticks: { color: colors.text, precision: 0 }, grid: { display: false } },
        },
      },
    });
    canvas.closest('.card')?.querySelector('.chart-fallback')?.classList.add('is-hidden');
    document.querySelector('[data-chart-skeleton]')?.remove();

    // Re-read the CSS colours whenever the theme changes.
    document.addEventListener('themechange', () => {
      colors = palette();
      chart.data.datasets[0].backgroundColor = colors.bar;
      chart.data.datasets[1].borderColor = colors.line;
      chart.data.datasets[1].backgroundColor = colors.line;
      chart.options.plugins.legend.labels.color = colors.text;
      ['x', 'revenue', 'orders'].forEach((axis) => { chart.options.scales[axis].ticks.color = colors.text; });
      chart.options.scales.revenue.grid.color = colors.grid;
      chart.update();
    });
  }
});
