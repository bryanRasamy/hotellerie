(function () {
  const ROLES = {
    utilisateur: { label: 'Utilisateur', name: 'Fanja Rasoanaivo', initials: 'FR', email: 'reception@hotel-ravinala.mg', css: 'bg-warning-subtle text-warning-emphasis' },
    gestionnaire: { label: 'Gestionnaire', name: 'Mialy Randriamampionona', initials: 'MR', email: 'gestion@hotel-ravinala.mg', css: 'bg-primary-subtle text-primary-emphasis' },
    admin: { label: 'Administrateur', name: 'Hery Rakotomalala', initials: 'HR', email: 'admin@hotel-ravinala.mg', css: 'text-bg-dark' }
  };

  function getRole() {
    try { return localStorage.getItem('h-role') || 'gestionnaire'; } catch (e) { return 'gestionnaire'; }
  }

  function setRole(r) {
    try { localStorage.setItem('h-role', r); } catch (e) {}
  }

  function allowed(roles, role) {
    return !roles || roles.split(' ').includes(role);
  }

  function applyRole() {
    const role = getRole();
    const u = ROLES[role];
    document.querySelectorAll('[data-roles]').forEach(function (el) {
      el.classList.toggle('role-hidden', !allowed(el.getAttribute('data-roles'), role));
    });
    document.querySelectorAll('[data-user="name"]').forEach(function (el) { el.textContent = u.name; });
    document.querySelectorAll('[data-user="first"]').forEach(function (el) { el.textContent = u.name.split(' ')[0]; });
    document.querySelectorAll('[data-user="initials"]').forEach(function (el) { el.textContent = u.initials; });
    document.querySelectorAll('[data-user="email"]').forEach(function (el) { el.textContent = u.email; });
    document.querySelectorAll('[data-user="role"]').forEach(function (el) {
      el.textContent = u.label;
      if (el.hasAttribute('data-role-badge')) el.className = 'badge ' + u.css;
    });
    const sw = document.getElementById('roleSwitch');
    if (sw) {
      sw.value = role;
      sw.addEventListener('change', function () { setRole(sw.value); location.reload(); });
    }
    const guard = document.querySelector('[data-require]');
    if (guard && !allowed(guard.getAttribute('data-require'), role)) {
      const tpl = document.getElementById('tpl-forbidden');
      if (tpl) {
        guard.innerHTML = '';
        guard.appendChild(tpl.content.cloneNode(true));
        const need = guard.querySelector('[data-need]');
        if (need) need.textContent = guard.getAttribute('data-require').split(' ').map(function (r) { return ROLES[r].label; }).join(' ou ');
      }
    }
  }

  function toast(type, title, message, action) {
    let wrap = document.getElementById('toastWrap');
    if (!wrap) {
      wrap = document.createElement('div');
      wrap.id = 'toastWrap';
      wrap.className = 'toast-container position-fixed bottom-0 end-0 p-3';
      wrap.setAttribute('aria-live', 'polite');
      document.body.appendChild(wrap);
    }
    const icons = { success: 'bi-check-circle-fill', danger: 'bi-x-octagon-fill', info: 'bi-info-circle-fill' };
    const el = document.createElement('div');
    el.className = 'toast toast-' + type;
    el.setAttribute('role', type === 'danger' ? 'alert' : 'status');
    el.innerHTML = '<div class="toast-body"><i class="bi ' + icons[type] + '"></i><div class="flex-grow-1"><strong class="d-block">' + title + '</strong><span class="small text-muted">' + (message || '') + '</span>' +
      (action ? '<div class="mt-2"><button type="button" class="btn btn-sm btn-light" data-undo>' + action + '</button></div>' : '') +
      '</div><button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Fermer"></button></div>';
    wrap.appendChild(el);
    const t = new bootstrap.Toast(el, { delay: type === 'danger' ? 9000 : 6000 });
    el.addEventListener('hidden.bs.toast', function () { el.remove(); });
    const undo = el.querySelector('[data-undo]');
    if (undo) undo.addEventListener('click', function () { t.hide(); toast('info', 'Action annulée', 'L\'élément a été restauré.'); });
    t.show();
  }

  function initConfirmDelete() {
    const modalEl = document.getElementById('confirmDelete');
    if (!modalEl) return;
    const modal = new bootstrap.Modal(modalEl);
    const ok = modalEl.querySelector('[data-cd-ok]');
    const okHtml = ok.innerHTML;
    let current = null;
    document.addEventListener('click', function (e) {
      const btn = e.target.closest('[data-confirm-delete]');
      if (!btn) return;
      e.preventDefault();
      current = btn;
      const definitive = btn.hasAttribute('data-definitive');
      const type = btn.getAttribute('data-type') || 'élément';
      const blocked = btn.hasAttribute('data-blocked');
      modalEl.querySelector('[data-cd-name]').textContent = btn.getAttribute('data-name') || 'cet élément';
      modalEl.querySelector('[data-cd-text]').textContent = blocked
        ? 'Ce(tte) ' + type + ' ne peut pas être supprimé(e) pour le moment.'
        : definitive
          ? 'Cette suppression est définitive : l\'' + type + ' ne pourra plus être restauré(e).'
          : 'L\'' + type + ' sera déplacé(e) dans la corbeille. Vous pourrez le/la restaurer pendant 30 jours.';
      const linked = modalEl.querySelector('[data-cd-linked]');
      const linkedText = btn.getAttribute('data-linked');
      linked.hidden = !linkedText;
      if (linkedText) linked.querySelector('span').textContent = linkedText;
      ok.hidden = blocked;
      modal.show();
    });
    ok.addEventListener('click', function () {
      ok.disabled = true;
      ok.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>Suppression…';
      setTimeout(function () {
        modal.hide();
        ok.disabled = false;
        ok.innerHTML = okHtml;
        const form = current.closest('form');
        if (form) {
          form.requestSubmit();
          return;
        }
        const name = current.getAttribute('data-name');
        const row = current.closest('tr, [data-row]');
        if (row && !current.getAttribute('data-redirect')) row.remove();
        if (current.hasAttribute('data-definitive')) toast('success', 'Suppression définitive effectuée', name + ' a été supprimé(e).');
        else toast('success', 'Déplacé dans la corbeille', name + ' peut être restauré(e) pendant 30 jours.', 'Annuler');
        const redirect = current.getAttribute('data-redirect');
        if (redirect) setTimeout(function () { location.href = redirect; }, 1300);
      }, 700);
    });
  }

  function initForms() {
    document.querySelectorAll('form[data-demo-submit]').forEach(function (form) {
      form.setAttribute('novalidate', '');
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        const summary = form.querySelector('[data-error-summary]');
        if (!form.checkValidity()) {
          form.classList.add('was-validated');
          const invalid = form.querySelectorAll('input:invalid, select:invalid, textarea:invalid');
          if (summary) {
            summary.hidden = false;
            const count = summary.querySelector('[data-error-count]');
            if (count) count.textContent = invalid.length;
          }
          if (invalid[0]) invalid[0].focus();
          return;
        }
        if (summary) summary.hidden = true;
        const btn = form.querySelector('[type=submit]');
        if (btn.disabled) return;
        const original = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>' + (btn.getAttribute('data-loading') || 'Enregistrement…');
        setTimeout(function () {
          const msg = (form.getAttribute('data-demo-submit') || 'Enregistré|Les modifications ont été enregistrées.').split('|');
          const redirect = form.getAttribute('data-redirect');
          if (redirect) {
            try { sessionStorage.setItem('h-flash', JSON.stringify(msg)); } catch (err) {}
            location.href = redirect;
            return;
          }
          btn.disabled = false;
          btn.innerHTML = original;
          toast('success', msg[0], msg[1]);
        }, 1100);
      });
    });
  }

  function initValidation() {
    document.querySelectorAll('form[data-validate]').forEach(function (form) {
      const summary = form.querySelector('[data-error-summary]');
      form.querySelectorAll('.is-invalid').forEach(function (field) {
        field.addEventListener('input', function () { field.classList.remove('is-invalid'); }, { once: true });
        field.addEventListener('change', function () { field.classList.remove('is-invalid'); }, { once: true });
      });
      const first = form.querySelector('.is-invalid');
      if (first) first.focus();
      form.addEventListener('submit', function (e) {
        if (!form.checkValidity()) {
          e.preventDefault();
          form.classList.add('was-validated');
          const invalid = form.querySelectorAll('input:invalid, select:invalid, textarea:invalid');
          if (summary) {
            summary.hidden = false;
            const count = summary.querySelector('[data-error-count]');
            if (count) count.textContent = invalid.length;
          }
          if (invalid[0]) invalid[0].focus();
          return;
        }
        bloquerEnvoi(form, e);
      });
    });
  }

  function bloquerEnvoi(form, e) {
    if (form.dataset.envoye) {
      e.preventDefault();
      return;
    }
    form.dataset.envoye = '1';
    const btn = form.querySelector('[type=submit]');
    if (!btn) return;
    btn.htmlOrigine = btn.innerHTML;
    btn.disabled = true;
    if (btn.hasAttribute('data-loading') || form.hasAttribute('data-validate')) {
      btn.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>' + (btn.getAttribute('data-loading') || 'Enregistrement…');
    }
  }

  function initDoubleEnvoi() {
    document.querySelectorAll('form[method="post"]:not([data-validate])').forEach(function (form) {
      form.addEventListener('submit', function (e) { bloquerEnvoi(form, e); });
    });
    window.addEventListener('pageshow', function (e) {
      if (!e.persisted) return;
      document.querySelectorAll('form[data-envoye]').forEach(function (form) {
        delete form.dataset.envoye;
        const btn = form.querySelector('[type=submit]');
        if (btn && btn.htmlOrigine !== undefined) {
          btn.disabled = false;
          btn.innerHTML = btn.htmlOrigine;
        }
      });
    });
  }

  function initAutoSubmit() {
    document.querySelectorAll('[data-auto-submit]').forEach(function (champ) {
      champ.addEventListener('change', function () {
        if (champ.form) champ.form.submit();
      });
    });
    document.querySelectorAll('[data-search-delay]').forEach(function (champ) {
      const initiale = champ.value.trim();
      let minuteur = null;
      champ.addEventListener('input', function () {
        clearTimeout(minuteur);
        minuteur = setTimeout(function () {
          const valeur = champ.value.trim();
          if (valeur === initiale || valeur.length === 1 || !champ.form) return;
          try { sessionStorage.setItem('h-recherche', champ.id); } catch (err) {}
          champ.form.submit();
        }, 500);
      });
    });
    try {
      const id = sessionStorage.getItem('h-recherche');
      sessionStorage.removeItem('h-recherche');
      const champ = id ? document.getElementById(id) : null;
      if (champ) {
        champ.focus();
        champ.setSelectionRange(champ.value.length, champ.value.length);
      }
    } catch (err) {}
  }

  function initFlash() {
    try {
      const f = sessionStorage.getItem('h-flash');
      if (!f) return;
      sessionStorage.removeItem('h-flash');
      const m = JSON.parse(f);
      setTimeout(function () { toast('success', m[0], m[1]); }, 250);
    } catch (e) {}
  }

  function initInteractions() {
    document.addEventListener('click', function (e) {
      const t = e.target.closest('[data-toast]');
      if (t) {
        e.preventDefault();
        const p = t.getAttribute('data-toast').split('|');
        toast(p[0], p[1], p[2], p[3]);
      }
      const pw = e.target.closest('[data-toggle-password]');
      if (pw) {
        const input = document.getElementById(pw.getAttribute('data-toggle-password'));
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        pw.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
        pw.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
      }
      const chipBtn = e.target.closest('.chip button');
      if (chipBtn) {
        const chips = chipBtn.closest('.filter-chips');
        chipBtn.closest('.chip').remove();
        if (!chips.querySelector('.chip')) chips.remove();
      }
      const seg = e.target.closest('.segmented button');
      if (seg) {
        seg.parentElement.querySelectorAll('button').forEach(function (b) { b.classList.remove('active'); b.setAttribute('aria-pressed', 'false'); });
        seg.classList.add('active');
        seg.setAttribute('aria-pressed', 'true');
      }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) {
        const s = document.querySelector('.toolbar .search input, .top-search input');
        if (s) { e.preventDefault(); s.focus(); }
      }
    });
    document.querySelectorAll('[data-pw-meter]').forEach(function (input) {
      const id = input.getAttribute('data-pw-meter');
      const meter = document.getElementById(id);
      const label = document.getElementById(id + 'Label');
      input.addEventListener('input', function () {
        const v = input.value;
        let s = 0;
        if (v.length >= 8) s++;
        if (/[A-Z]/.test(v) && /[a-z]/.test(v)) s++;
        if (/\d/.test(v)) s++;
        if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) s++;
        meter.querySelectorAll('span').forEach(function (sp, i) { sp.classList.toggle('on', i < s); });
        meter.classList.toggle('strong', s === 4);
        if (label) label.textContent = ['Trop court', 'Faible', 'Moyen', 'Bon', 'Fort'][s];
      });
    });
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) { new bootstrap.Tooltip(el); });
  }

  window.hBarChart = function (el, labels, values, unit) {
    const w = 720, h = 270, pl = 46, pr = 8, pt = 22, pb = 30;
    const max = Math.max.apply(null, values) * 1.15 || 1;
    const step = (w - pl - pr) / values.length;
    const bw = Math.min(36, step * 0.6);
    const fmt = function (v) { return v >= 1000000 ? (v / 1000000).toLocaleString('fr-FR', { maximumFractionDigits: 1 }) + ' M' : v >= 1000 ? Math.round(v / 1000) + ' k' : String(v); };
    let svg = '';
    for (let i = 0; i <= 4; i++) {
      const y = pt + (h - pt - pb) * i / 4;
      svg += '<line class="grid" x1="' + pl + '" x2="' + (w - pr) + '" y1="' + y + '" y2="' + y + '"/>';
      svg += '<text class="axis" x="' + (pl - 8) + '" y="' + (y + 4) + '" text-anchor="end">' + fmt(Math.round(max * (1 - i / 4))) + '</text>';
    }
    values.forEach(function (v, i) {
      const bh = (h - pt - pb) * v / max;
      const x = pl + step * i + (step - bw) / 2;
      const y = h - pb - bh;
      svg += '<rect class="bar' + (i === values.length - 1 ? ' current' : '') + '" x="' + x + '" y="' + y + '" width="' + bw + '" height="' + bh + '" rx="4"><title>' + labels[i] + ' : ' + v.toLocaleString('fr-FR') + ' ' + (unit || '') + '</title></rect>';
      if (values.length <= 12) svg += '<text class="val" x="' + (x + bw / 2) + '" y="' + (y - 6) + '" text-anchor="middle">' + fmt(v) + '</text>';
      svg += '<text class="axis" x="' + (x + bw / 2) + '" y="' + (h - 10) + '" text-anchor="middle">' + labels[i] + '</text>';
    });
    el.innerHTML = '<svg class="chart" viewBox="0 0 ' + w + ' ' + h + '" role="img" aria-label="' + (el.getAttribute('data-label') || 'Graphique') + '">' + svg + '</svg>';
  };

  window.hToast = toast;

  document.addEventListener('DOMContentLoaded', function () {
    applyRole();
    initConfirmDelete();
    initForms();
    initValidation();
    initDoubleEnvoi();
    initAutoSubmit();
    initFlash();
    initInteractions();
  });
})();
