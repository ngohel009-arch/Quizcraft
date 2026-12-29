(() => {
  // Keep dialogs above the backdrop even when a portal wrapper creates a stacking context.
  document.querySelectorAll('.modal').forEach(modal => {
    const parentForm = modal.closest('form');
    if (parentForm) {
      if (!parentForm.id) parentForm.id = 'qc-form-' + Math.random().toString(36).slice(2, 8);
      modal.querySelectorAll('button[type="submit"], input[type="submit"], button:not([type])').forEach(btn => {
        if (!btn.hasAttribute('form')) btn.setAttribute('form', parentForm.id);
      });
    }
    document.body.appendChild(modal);
  });
  // Unified Mobile Navigation Drawer: merges top-bar menu + portal sidebar into ONE slide-out drawer on <= 991.98px.
  const sidebar = document.querySelector('.qc-sidebar');
  if (sidebar) {
    document.body.classList.add('qc-has-sidebar');
    if (!sidebar.id) sidebar.id = 'portalMenu';
    sidebar.setAttribute('aria-label', 'Portal navigation');

    // Add compact drawer header (QuizCraft title + close button) visible only on mobile/tablet
    if (!sidebar.querySelector('.qc-drawer-head')) {
      const head = document.createElement('div');
      head.className = 'qc-drawer-head d-lg-none';
      head.innerHTML = '<div class="d-flex align-items-center gap-2">'
        + '<span class="qc-logo" style="width:30px;height:30px;font-size:.95rem;"><i class="bi bi-patch-question-fill"></i></span>'
        + '<span class="fw-bold" style="font-size:1.02rem;">Quiz<span class="text-amber">Craft</span></span>'
        + '</div>'
        + '<button type="button" class="qc-drawer-close" aria-label="Close menu"><i class="bi bi-x-lg"></i></button>';
      sidebar.prepend(head);
    }

    // Add theme switcher row inside unified drawer (mobile/tablet only)
    if (!sidebar.querySelector('.qc-drawer-theme-row')) {
      const themeRow = document.createElement('div');
      themeRow.className = 'qc-drawer-theme-row d-lg-none';
      themeRow.innerHTML = '<button type="button" class="btn btn-link theme-toggle-btn w-100 text-start d-flex align-items-center justify-content-between px-2 py-2 text-decoration-none" aria-label="Toggle theme">'
        + '<span class="d-flex align-items-center gap-2"><i class="bi bi-circle-half text-amber"></i><span>Appearance / Theme</span></span>'
        + '<i class="bi bi-moon-fill fs-5 themeIconSync"></i></button>';
      sidebar.appendChild(themeRow);
    }

    // Create dimmed backdrop overlay
    let backdrop = document.querySelector('.qc-drawer-backdrop');
    if (!backdrop) {
      backdrop = document.createElement('div');
      backdrop.className = 'qc-drawer-backdrop';
      backdrop.setAttribute('aria-hidden', 'true');
      document.body.appendChild(backdrop);
    }

    const toggler = document.querySelector('.qc-navbar .navbar-toggler');
    const closeBtn = sidebar.querySelector('.qc-drawer-close');

    const setDrawerOpen = (open) => {
      const isOpen = !!open;
      document.body.classList.toggle('qc-nav-open', isOpen);
      if (toggler) {
        toggler.setAttribute('aria-expanded', String(isOpen));
        const icon = toggler.querySelector('i');
        if (icon) icon.className = isOpen ? 'bi bi-x-lg fs-4 text-muted' : 'bi bi-list fs-3 text-muted';
      }
      if (isOpen) {
        sidebar.scrollTop = 0;
      }
    };

    // Rewire the ONE top navbar hamburger button to open the unified sidebar drawer
    if (toggler) {
      toggler.removeAttribute('data-bs-toggle');
      toggler.removeAttribute('data-bs-target');
      toggler.setAttribute('aria-controls', sidebar.id);
      toggler.setAttribute('aria-expanded', 'false');
      toggler.setAttribute('aria-label', 'Open menu');
      toggler.addEventListener('click', (e) => {
        if (window.innerWidth <= 991.98) {
          e.preventDefault();
          e.stopPropagation();
          setDrawerOpen(!document.body.classList.contains('qc-nav-open'));
        }
      });
    }

    if (closeBtn) closeBtn.addEventListener('click', () => setDrawerOpen(false));
    backdrop.addEventListener('click', () => setDrawerOpen(false));

    // Close drawer on Escape key or when clicking a navigation link inside it
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && document.body.classList.contains('qc-nav-open')) {
        setDrawerOpen(false);
      }
    });
    sidebar.addEventListener('click', (e) => {
      if (window.innerWidth <= 991.98 && e.target.closest('a[href]')) {
        setDrawerOpen(false);
      }
    });

    // Clean up drawer state if viewport widens to laptop/desktop
    window.addEventListener('resize', () => {
      if (window.innerWidth >= 992 && document.body.classList.contains('qc-nav-open')) {
        setDrawerOpen(false);
      }
    });
  }
  // Connect existing visible labels to their fields without changing form business rules.
  document.querySelectorAll('label:not([for])').forEach((label,i)=>{const field=label.parentElement.querySelector('input:not([type=hidden]),select,textarea');if(field){field.id=field.id||'qc-field-'+i;label.htmlFor=field.id;}});
  document.querySelectorAll('.alert').forEach(alert=>alert.setAttribute('role','status'));
  // Add local filtering/paging only to simple tables lacking existing controls.
  document.querySelectorAll('table').forEach((table,idx)=>{
    const body=table.tBodies[0];if(!body||body.rows.length<=12||table.querySelector('input,select')||table.dataset.qcPager==='off')return;
    const rows=Array.from(body.rows);if(rows.some(row=>row.cells.length===1))return;
    const bar=document.createElement('div');bar.className='qc-table-controls';
    const search=document.createElement('input');search.type='search';search.className='form-control form-control-sm';search.placeholder='Filter this table';search.setAttribute('aria-label','Filter table '+(idx+1));search.style.maxWidth='240px';
    const prev=document.createElement('button'),next=document.createElement('button'),info=document.createElement('span');[prev,next].forEach(b=>{b.type='button';b.className='btn btn-sm btn-outline-light';});prev.textContent='Previous';next.textContent='Next';info.className='small text-nowrap';let page=0;
    function render(){const filtered=rows.filter(row=>row.textContent.toLowerCase().includes(search.value.toLowerCase()));const pages=Math.max(1,Math.ceil(filtered.length/12));page=Math.min(page,pages-1);rows.forEach(row=>row.hidden=true);filtered.slice(page*12,page*12+12).forEach(row=>row.hidden=false);info.textContent=`${page+1} / ${pages} · ${filtered.length} rows`;prev.disabled=page===0;next.disabled=page===pages-1;}
    prev.onclick=()=>{page--;render();};next.onclick=()=>{page++;render();};search.oninput=()=>{page=0;render();};bar.append(search,prev,info,next);table.before(bar);render();
  });
  // Sidebar accordion & quick menu filter
  document.querySelectorAll('.qc-sidebar-nav').forEach(nav => {
    const groups = Array.from(nav.querySelectorAll('.qc-nav-group'));
    const storeKey = 'qc_nav_open_' + (nav.dataset.portal || 'portal');
    let saved = null;
    try { saved = JSON.parse(sessionStorage.getItem(storeKey) || 'null'); } catch (e) {}
    if (Array.isArray(saved) && saved.length) {
      groups.forEach((g, idx) => {
        const hasActive = !!g.querySelector('a.active');
        const open = hasActive || saved.includes(idx);
        g.classList.toggle('is-open', open);
        const btn = g.querySelector('.qc-nav-toggle');
        if (btn) btn.setAttribute('aria-expanded', String(open));
      });
    }
    const saveState = () => {
      const openIdx = groups.map((g, i) => g.classList.contains('is-open') ? i : -1).filter(i => i >= 0);
      try { sessionStorage.setItem(storeKey, JSON.stringify(openIdx)); } catch (e) {}
    };
    groups.forEach(g => {
      const btn = g.querySelector('.qc-nav-toggle');
      if (!btn) return;
      btn.addEventListener('click', () => {
        const open = g.classList.toggle('is-open');
        btn.setAttribute('aria-expanded', String(open));
        saveState();
      });
    });
    const filterInput = nav.parentElement ? nav.parentElement.querySelector('.qc-sidebar-filter') : null;
    if (filterInput) {
      filterInput.addEventListener('input', () => {
        const q = filterInput.value.trim().toLowerCase();
        groups.forEach(g => {
          const links = Array.from(g.querySelectorAll('.qc-nav-items a'));
          if (!q) {
            links.forEach(a => { a.style.display = ''; });
            g.style.display = '';
            return;
          }
          let matches = 0;
          links.forEach(a => {
            const hit = a.textContent.toLowerCase().includes(q);
            a.style.display = hit ? '' : 'none';
            if (hit) matches++;
          });
          g.style.display = matches ? '' : 'none';
          if (matches) g.classList.add('is-open');
        });
      });
    }
  });
  // Universal mobile card layout for Admin, Student/Teacher Portal, and Learning tables without dedicated d-md-none cards.
  document.querySelectorAll('.qc-admin-main table, .qc-portal-main table, .ql-shell table').forEach(table => {
    if (table.classList.contains('qc-table-keep-grid') || table.closest('.d-none.d-md-block')) return;
    const headRow = table.tHead && table.tHead.rows.length ? table.tHead.rows[table.tHead.rows.length - 1] : null;
    if (!headRow) return;
    const headers = Array.from(headRow.cells).map(th => th.textContent.replace(/\s+/g, ' ').trim());
    if (!headers.length) return;
    table.classList.add('qc-rtable');
    const respWrap = table.closest('.table-responsive, .ql-table');
    if (respWrap) {
      respWrap.classList.add('qc-rtable-wrap');
      const card = respWrap.closest('.qc-card, .qc-qstudio-card, .ql-card');
      if (card) card.classList.add('qc-rtable-card');
    }
    Array.from(table.tBodies).forEach(tbody => {
      Array.from(tbody.rows).forEach(tr => {
        const cells = Array.from(tr.cells);
        let colIdx = 0;
        let titled = false;
        cells.forEach(td => {
          const span = Math.max(1, parseInt(td.getAttribute('colspan') || '1', 10));
          if (span > 1 && cells.length === 1) {
            td.classList.add('qc-rtable-full');
            colIdx += span;
            return;
          }
          const label = headers[colIdx] || '';
          const norm = label.toLowerCase();
          const hasOnlyCheck = !td.textContent.trim() && !!td.querySelector('input[type="checkbox"]');
          if (hasOnlyCheck) {
            td.classList.add('qc-rtable-check');
            td.setAttribute('data-label', 'Select');
          } else if (/^(action|actions|decision|undo|manage|review|approve|options?|view\s*\/\s*print|view|print|pdf|report|certificate)$/.test(norm)) {
            td.classList.add('qc-rtable-actions');
            td.setAttribute('data-label', label || 'Actions');
          } else if (!titled && !/^rank$|^#$/.test(norm)) {
            td.classList.add('qc-rtable-title');
            if (label) td.setAttribute('data-label', label);
            titled = true;
          } else {
            if (label) td.setAttribute('data-label', label);
            else td.classList.add('qc-rtable-nolabel');
          }
          if (!td.classList.contains('qc-rtable-actions') && !td.classList.contains('qc-rtable-check') && (td.textContent.trim().length > 48 || td.querySelector('form, textarea, pre, code'))) {
            td.classList.add('qc-rtable-stack');
          }
          colIdx += span;
        });
      });
    });
  });
})();
