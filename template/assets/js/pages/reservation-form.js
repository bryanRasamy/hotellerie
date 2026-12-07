document.addEventListener('DOMContentLoaded', function () {
  const arrivee = document.getElementById('arrivee');
  const depart = document.getElementById('depart');
  const personnes = document.getElementById('personnes');
  const boxes = document.querySelectorAll('input[name="chambre"]');
  const fmt = function (n) { return n.toLocaleString('fr-FR').replace(/ | /g, ' ') + ' Ar'; };

  function nuits() {
    const a = new Date(arrivee.value);
    const d = new Date(depart.value);
    const n = Math.round((d - a) / 86400000);
    return isNaN(n) ? 0 : n;
  }

  function update() {
    const n = nuits();
    depart.setCustomValidity(n > 0 ? '' : 'Le départ doit être après l\'arrivée.');
    document.getElementById('sumNuits').textContent = n > 0 ? n + (n > 1 ? ' nuits' : ' nuit') : '—';
    let total = 0;
    let html = '';
    boxes.forEach(function (b) {
      b.closest('label').classList.toggle('list-group-item-primary', b.checked);
      if (!b.checked) return;
      const prix = parseInt(b.value, 10);
      total += prix * Math.max(n, 0);
      html += '<div class="d-flex justify-content-between py-1"><span>' + b.getAttribute('data-nom') + ' <span class="text-muted">× ' + Math.max(n, 0) + '</span></span><span class="tabular">' + fmt(prix * Math.max(n, 0)) + '</span></div>';
    });
    document.getElementById('sumLignes').innerHTML = html || '<p class="text-muted small my-2">Aucune chambre sélectionnée.</p>';
    document.getElementById('sumTotal').textContent = fmt(total);
    document.getElementById('sumAcompte').textContent = fmt(Math.round(total * 0.3));
    const cap = Array.prototype.reduce.call(boxes, function (s, b) {
      if (!b.checked) return s;
      return s + parseInt(b.getAttribute('data-capacite') || 0, 10);
    }, 0);
    document.getElementById('sumWarn').hidden = cap >= parseInt(personnes.value || 0, 10);
  }

  [arrivee, depart, personnes].forEach(function (el) { el.addEventListener('input', update); });
  boxes.forEach(function (b) { b.addEventListener('change', update); });
  update();
});
