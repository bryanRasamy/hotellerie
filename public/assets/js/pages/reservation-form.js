document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('resaForm');
  const arrivee = document.getElementById('arrivee');
  const depart = document.getElementById('depart');
  const personnes = document.getElementById('personnes');
  const acompte = document.getElementById('acompte');
  const boxes = Array.prototype.slice.call(document.querySelectorAll('input[name="chambres[]"]'));
  const chambresErreur = document.getElementById('chambresErreur');
  const departErreur = document.getElementById('departErreur');
  const maxNuits = parseInt(depart.getAttribute('data-max-nuits'), 10);
  let afficherErreurChambres = !chambresErreur.hidden;

  const fmt = function (n) { return n.toLocaleString('fr-FR').replace(/ | /g, ' ') + ' Ar'; };
  const court = function (d) { return d.slice(8, 10) + '/' + d.slice(5, 7); };
  const valide = function (d) { return /^\d{4}-\d{2}-\d{2}$/.test(d); };

  function lendemain(d) {
    const date = new Date(d + 'T00:00:00Z');
    date.setUTCDate(date.getUTCDate() + 1);
    return date.toISOString().slice(0, 10);
  }

  function nuits() {
    if (!valide(arrivee.value) || !valide(depart.value)) return 0;
    return Math.round((new Date(depart.value) - new Date(arrivee.value)) / 86400000);
  }

  boxes.forEach(function (b) {
    const label = b.closest('label');
    const detail = label.querySelector('[data-detail]');
    const badge = document.createElement('span');
    badge.className = 'badge bg-secondary-subtle text-secondary-emphasis';
    badge.textContent = 'Indisponible';
    badge.hidden = true;
    label.appendChild(badge);
    b.dataOrigine = detail.textContent;
    b.badge = badge;
  });

  function conflit(b, a, d) {
    const periodes = b.getAttribute('data-occupe');
    if (!periodes) return null;
    const liste = periodes.split(';');
    for (let i = 0; i < liste.length; i++) {
      const p = liste[i].split('|');
      if (p[0] < d && p[1] > a) return p;
    }
    return null;
  }

  function majDisponibilites(n) {
    let libres = 0;
    boxes.forEach(function (b) {
      const label = b.closest('label');
      const p = n > 0 ? conflit(b, arrivee.value, depart.value) : null;
      if (p) b.checked = false;
      b.disabled = !!p;
      label.classList.toggle('bg-body-tertiary', !!p);
      label.classList.toggle('text-body-secondary', !!p);
      label.querySelector('[data-detail]').textContent = p ? 'Déjà réservée du ' + court(p[0]) + ' au ' + court(p[1]) : b.dataOrigine;
      label.querySelector('[data-prix-affiche]').hidden = !!p;
      b.badge.hidden = !p;
      if (!p) libres++;
    });
    document.getElementById('chambresLibres').textContent = n > 0 ? libres + (libres > 1 ? ' chambres libres' : ' chambre libre') + ' du ' + court(arrivee.value) + ' au ' + court(depart.value) : '';
  }

  function majDates(n) {
    if (valide(arrivee.value)) depart.min = lendemain(arrivee.value);
    let message = '';
    if (valide(arrivee.value) && valide(depart.value)) {
      if (n < 1) message = 'Le départ doit être au moins un jour après l\'arrivée.';
      else if (n > maxNuits) message = 'Un séjour ne peut pas dépasser ' + maxNuits + ' nuits.';
    }
    depart.setCustomValidity(message);
    if (message) departErreur.textContent = message;
  }

  function majChambres() {
    const choisies = boxes.filter(function (b) { return b.checked; });
    const capacite = choisies.reduce(function (s, b) { return s + parseInt(b.getAttribute('data-capacite'), 10); }, 0);
    const nb = parseInt(personnes.value || '0', 10);
    let message = '';
    if (choisies.length === 0) message = 'Choisissez au moins une chambre.';
    else if (nb > 0 && capacite < nb) message = 'Les chambres choisies accueillent ' + capacite + ' personne(s), pour ' + nb + ' prévue(s). Ajoutez une chambre.';
    boxes.forEach(function (b) { b.setCustomValidity(''); });
    const premiere = boxes.find(function (b) { return !b.disabled; });
    if (premiere) premiere.setCustomValidity(message);
    if (afficherErreurChambres) {
      chambresErreur.textContent = message;
      chambresErreur.hidden = !message;
    }
    document.getElementById('sumWarn').hidden = choisies.length === 0 || capacite >= nb;
  }

  function majRecapitulatif(n) {
    const nb = Math.max(n, 0);
    document.getElementById('sumNuits').textContent = n > 0 ? n + (n > 1 ? ' nuits' : ' nuit') : '—';
    document.getElementById('sumDates').textContent = n > 0 ? court(arrivee.value) + ' → ' + court(depart.value) : '—';
    const lignes = document.getElementById('sumLignes');
    lignes.textContent = '';
    let total = 0;
    boxes.forEach(function (b) {
      b.closest('label').classList.toggle('list-group-item-primary', b.checked);
      if (!b.checked) return;
      const montant = parseInt(b.getAttribute('data-prix'), 10) * nb;
      total += montant;
      const ligne = document.createElement('div');
      ligne.className = 'd-flex justify-content-between py-1';
      const nom = document.createElement('span');
      nom.textContent = b.getAttribute('data-nom') + ' ';
      const fois = document.createElement('span');
      fois.className = 'text-muted';
      fois.textContent = '× ' + nb;
      nom.appendChild(fois);
      const prix = document.createElement('span');
      prix.className = 'tabular';
      prix.textContent = fmt(montant);
      ligne.appendChild(nom);
      ligne.appendChild(prix);
      lignes.appendChild(ligne);
    });
    if (!lignes.childNodes.length) {
      const vide = document.createElement('p');
      vide.className = 'text-muted small my-2';
      vide.textContent = 'Aucune chambre sélectionnée.';
      lignes.appendChild(vide);
    }
    document.getElementById('sumTotal').textContent = fmt(total);
    document.getElementById('sumAcompte').textContent = fmt(Math.ceil(total * 0.3));
    if (total > 0) acompte.max = total;
    else acompte.removeAttribute('max');
  }

  function update() {
    const n = nuits();
    majDates(n);
    majDisponibilites(n);
    majChambres();
    majRecapitulatif(n);
  }

  [arrivee, depart, personnes].forEach(function (el) { el.addEventListener('input', update); });
  boxes.forEach(function (b) {
    b.addEventListener('change', function () {
      afficherErreurChambres = true;
      update();
    });
  });
  form.addEventListener('submit', function () {
    afficherErreurChambres = true;
    majChambres();
  });
  update();
});
