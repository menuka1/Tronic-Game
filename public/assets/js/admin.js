'use strict';

document.querySelectorAll('[data-toggle]').forEach(btn => btn.addEventListener('click', () => {
  document.querySelector(btn.dataset.toggle).classList.toggle('open');
}));

document.addEventListener('submit', event => {
  const question = (event.submitter && event.submitter.dataset.confirm) || event.target.dataset.confirm;
  if (question && !window.confirm(question)) event.preventDefault();
});

// Chart data is in a JSON block: the security policy forbids inline scripts.
(() => {
  const data = document.getElementById('chart-data');
  if (!data || !window.Chart) return;
  window.Chart.defaults.color = '#A7B1BD';
  window.Chart.defaults.borderColor = '#2c4056';
  Object.values(JSON.parse(data.textContent)).forEach((chart, i) => {
    new window.Chart(document.getElementById('chart-' + i), {
      type: chart.type,
      data: { labels: chart.labels, datasets: [{ data: chart.values, backgroundColor: '#FF6A00', borderColor: '#FF6A00', tension: .3 }] },
      options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
  });
})();
