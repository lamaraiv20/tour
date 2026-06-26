/* ===== Bolivia Tours · JS panel admin ===== */

// Menú lateral móvil
const sidebar = document.getElementById('sidebar');
document.getElementById('menuBtn')?.addEventListener('click', () => sidebar.classList.toggle('abierto'));
document.addEventListener('click', (e) => {
  if (window.innerWidth <= 768 && sidebar.classList.contains('abierto')
      && !sidebar.contains(e.target) && e.target.id !== 'menuBtn') {
    sidebar.classList.remove('abierto');
  }
});

// ===== Gráfico de líneas (reservas 7 días) =====
const elLinea = document.getElementById('chartLinea');
if (elLinea && typeof Chart !== 'undefined') {
  const ctx = elLinea.getContext('2d');
  const grad = ctx.createLinearGradient(0, 0, 0, 260);
  grad.addColorStop(0, 'rgba(22,163,74,.35)');
  grad.addColorStop(1, 'rgba(22,163,74,0)');

  new Chart(ctx, {
    type: 'line',
    data: {
      labels: CHART_LABELS,
      datasets: [{
        label: 'Reservas',
        data: CHART_VALORES,
        borderColor: '#16a34a',
        backgroundColor: grad,
        borderWidth: 3,
        fill: true,
        tension: 0.4,
        pointBackgroundColor: '#fff',
        pointBorderColor: '#16a34a',
        pointBorderWidth: 2,
        pointRadius: 5,
        pointHoverRadius: 7,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        y: { beginAtZero: true, ticks: { precision: 0, color: '#94a3b8' }, grid: { color: '#f1f5f9' } },
        x: { ticks: { color: '#94a3b8' }, grid: { display: false } }
      }
    }
  });
}

// ===== Gráfico de dona (estados) =====
const elDona = document.getElementById('chartDona');
if (elDona && typeof Chart !== 'undefined') {
  const labels = Object.keys(DONA_DATA);
  const valores = Object.values(DONA_DATA);
  const colores = ['#eab308', '#8b5cf6', '#10b981', '#ef4444'];
  const total = valores.reduce((a, b) => a + b, 0);

  new Chart(elDona, {
    type: 'doughnut',
    data: {
      labels,
      datasets: [{ data: valores, backgroundColor: colores, borderWidth: 0, hoverOffset: 8 }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '68%',
      plugins: { legend: { display: false } }
    }
  });

  // Leyenda personalizada
  const ley = document.getElementById('donaLeyenda');
  labels.forEach((l, i) => {
    const item = document.createElement('div');
    item.className = 'item';
    item.innerHTML = `<span class="punto" style="background:${colores[i]}"></span>${l} (${valores[i]})`;
    ley.appendChild(item);
  });
  if (total === 0) ley.insertAdjacentHTML('afterbegin', '<small style="color:#94a3b8">Sin reservas aún</small>');
}
