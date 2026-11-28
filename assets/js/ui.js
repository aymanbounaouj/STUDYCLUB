'use strict';
(() => {
  const drawer = document.querySelector('#mobile-drawer');
  const opener = document.querySelector('[data-open-menu]');
  if (drawer && opener && typeof drawer.showModal === 'function') {
    const closeButton = drawer.querySelector('[data-close-menu]');
    const closeMenu = () => drawer.close();
    opener.addEventListener('click', () => {
      if (drawer.open) return;
      drawer.showModal();
      opener.setAttribute('aria-expanded', 'true');
      closeButton.focus();
    });
    closeButton.addEventListener('click', closeMenu);
    drawer.addEventListener('keydown', event => {
      if (event.key !== 'Tab') return;
      const controls = [...drawer.querySelectorAll('a[href],button,input,select,textarea,[tabindex]')]
        .filter(el => !el.disabled && el.tabIndex >= 0 && el.getClientRects().length > 0);
      const first = controls[0], last = controls[controls.length - 1];
      if (event.shiftKey && document.activeElement === first) { event.preventDefault();last.focus(); }
      else if (!event.shiftKey && document.activeElement === last) { event.preventDefault();first.focus(); }
    });
    drawer.addEventListener('close', () => {
      opener.setAttribute('aria-expanded', 'false');
      opener.focus();
    });
    drawer.addEventListener('click', event => {
      if (event.target !== drawer) return;
      const bounds = drawer.getBoundingClientRect();
      if (event.clientX < bounds.left || event.clientX > bounds.right ||
          event.clientY < bounds.top || event.clientY > bounds.bottom) closeMenu();
    });
    drawer.querySelectorAll('a').forEach(link => link.addEventListener('click', closeMenu));
    matchMedia('(min-width: 901px)').addEventListener('change', event => {
      if (event.matches && drawer.open) closeMenu();
    });
    document.body.classList.add('drawer-ready');
  }

  // Progressive mobile row cards retain explicit table/row/header/cell semantics.
  document.querySelectorAll('.table-scroll table').forEach(table => {
    const headings = [...table.querySelectorAll('tr:first-child th')].map(cell => cell.textContent.trim());
    if (!headings.length) return;
    table.classList.add('responsive-table');
    table.setAttribute('role', 'table');
    table.querySelectorAll('thead,tbody,tfoot').forEach(group => group.setAttribute('role', 'rowgroup'));
    table.querySelectorAll('tr').forEach(row => {
      row.setAttribute('role', 'row');
      row.querySelectorAll('th').forEach(cell => cell.setAttribute('role', 'columnheader'));
      row.querySelectorAll('td').forEach((cell, index) => {
        cell.setAttribute('role', 'cell');
        if (cell.colSpan === 1) cell.dataset.label = headings[index] || '';
      });
    });
  });

  const draftPrefix = 'studyclub-ui-draft:';
  const context = document.body.dataset.uiScope || 'visitor';
  const url = new URL(location.href);
  url.searchParams.delete('lang');
  const draftKey = draftPrefix + context + ':' + url.pathname + '?' + url.searchParams.toString();
  const allowedFields = new Set(['nom','prenom','email','nom_club','description','titre','date_event',
    'statut','role','role_membre','responsable_id','id_club','id_user','id_recepteur','contenu','reason']);
  const forms = [...document.querySelectorAll('form[method]')].filter(form =>
    form.method.toLowerCase() === 'post' && !form.classList.contains('logout-form'));
  const fields = form => [...form.elements].filter(field =>
    allowedFields.has(field.name) && ['INPUT','SELECT','TEXTAREA'].includes(field.tagName) &&
    !['password','hidden','file','submit','button'].includes(field.type));
  try {
    const saved = JSON.parse(sessionStorage.getItem(draftKey) || 'null');
    if (document.body.dataset.uiError === 'true' && saved?.kind === 'pending') {
      saved.kind = 'failed';
      sessionStorage.setItem(draftKey, JSON.stringify(saved));
    } else if (forms.length) {
      sessionStorage.removeItem(draftKey);
    }
    if (saved && Date.now() - saved.time < 300000 && saved.path === location.pathname &&
        (saved.locale !== document.documentElement.lang || saved.kind === 'failed') && Array.isArray(saved.forms)) {
      forms.forEach((form, index) => fields(form).forEach(field => {
        const value = saved.forms[index]?.[field.name];
        if (typeof value === 'string' && value.length <= 65535 &&
            (!field.maxLength || field.maxLength < 0 || value.length <= field.maxLength)) {
          if (field.tagName !== 'SELECT' || [...field.options].some(option => option.value === value)) {
            field.value = value;
          }
        }
      }));
    }
    document.querySelectorAll('.language-switcher a').forEach(link => {
      link.addEventListener('click', () => {
        const destination = new URL(link.href);
        if (destination.origin !== location.origin || destination.pathname !== location.pathname) return;
        const values = forms.map(form => Object.fromEntries(fields(form).map(field => [field.name, field.value.slice(0,65535)])));
        try {
          sessionStorage.setItem(draftKey, JSON.stringify({
            time:Date.now(),path:location.pathname,locale:document.documentElement.lang,forms:values
          }));
        } catch { /* Language navigation remains available when browser storage is disabled. */ }
      });
    });
  } catch { /* Private storage restrictions must not prevent navigation or submissions. */ }

  document.querySelectorAll('form[method]').forEach(form => {
    form.addEventListener('submit', event => {
      if (form.dataset.pending === 'true') { event.preventDefault(); return; }
      try {
        for (const key of Object.keys(sessionStorage)) {
          if (key.startsWith(draftPrefix)) sessionStorage.removeItem(key);
        }
      } catch { /* Submission works without storage. */ }
      if (!form.classList.contains('logout-form')) {
        try {
          sessionStorage.setItem(draftKey, JSON.stringify({
            kind:'pending',time:Date.now(),path:location.pathname,locale:document.documentElement.lang,
            forms:forms.map(item => Object.fromEntries(fields(item).map(field => [field.name,field.value.slice(0,65535)])))
          }));
        } catch { /* A failure to cache nonsecret fields never prevents submission. */ }
      }
      form.dataset.pending = 'true';
      form.setAttribute('aria-busy', 'true');
      const button = event.submitter;
      if (button) {
        const label = button.querySelector('[data-ui-label]') || button;
        button.dataset.originalLabel = label.textContent;
        button.setAttribute('aria-disabled','true');
        label.textContent = document.body.dataset.uiBusy || label.textContent;
      }
    });
  });
  addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-pending]').forEach(form => {
      delete form.dataset.pending;
      form.removeAttribute('aria-busy');
      form.querySelectorAll('[data-original-label]').forEach(button => {
        const label = button.querySelector('[data-ui-label]') || button;
        label.textContent = button.dataset.originalLabel;
        button.removeAttribute('aria-disabled');
        delete button.dataset.originalLabel;
      });
    });
  });
  const summary = document.querySelector('.error-summary[role="alert"],.msg[role="alert"]');
  if (summary) {
    summary.tabIndex = -1;
    summary.focus();
  }
})();
