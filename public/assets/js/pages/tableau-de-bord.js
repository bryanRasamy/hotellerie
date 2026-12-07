document.addEventListener('DOMContentLoaded', function () {
  const el = document.getElementById('chartCa');
  if (!el) return;
  const mois = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sep', 'Oct', 'Nov', 'Déc'];
  const data = {
    ca: [9800000, 8700000, 10200000, 11900000, 10800000, 12500000, 17900000, 21300000, 16400000, 15200000, 16400000, 18450000],
    nuits: [74, 66, 78, 89, 81, 95, 132, 158, 121, 113, 122, 130]
  };
  const units = { ca: 'Ar', nuits: 'nuitées' };
  hBarChart(el, mois, data.ca, units.ca);
  document.querySelectorAll('#chartMode button').forEach(function (b) {
    b.addEventListener('click', function () {
      const m = b.getAttribute('data-mode');
      hBarChart(el, mois, data[m], units[m]);
    });
  });
});
