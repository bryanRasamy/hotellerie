document.addEventListener('DOMContentLoaded', function () {
  const el = document.getElementById('chartCa');
  if (!el) return;
  const labels = JSON.parse(el.dataset.labels);
  const series = {
    ca: JSON.parse(el.dataset.ca),
    acomptes: JSON.parse(el.dataset.acomptes)
  };
  const libelles = {
    ca: 'Chiffre d\'affaires quotidien',
    acomptes: 'Acomptes quotidiens'
  };
  const buttonset = document.querySelectorAll('#chartMode button');
  const afficher = function (mode) {
    if (!Object.prototype.hasOwnProperty.call(series, mode)) {
      throw new Error('Mesure de graphique inconnue : ' + mode);
    }
    el.dataset.label = libelles[mode] + ' en ' + el.dataset.periode;
    if (series[mode].every(function (valeur) { return valeur === 0; })) {
      const message = mode === 'ca'
        ? 'Aucun séjour ne commence pendant cette période.'
        : 'Aucun acompte reçu sur les séjours de cette période.';
      el.innerHTML = '<p class="text-body-secondary text-center py-4 mb-0" role="status">' + message + '</p>';
    } else {
      hBarChart(el, labels, series[mode], 'Ar');
    }
    buttonset.forEach(function (button) {
      const actif = button.getAttribute('data-mode') === mode;
      button.classList.toggle('active', actif);
      button.setAttribute('aria-pressed', actif ? 'true' : 'false');
    });
  };
  afficher('ca');
  buttonset.forEach(function (button) {
    button.addEventListener('click', function () {
      afficher(button.getAttribute('data-mode'));
    });
  });
});
