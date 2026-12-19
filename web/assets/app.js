(() => {
  'use strict';

  if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.documentElement.classList.add('motion-ready');
  }

  /** Läuft für jeden Countdown innerhalb von root, etwa nach einem AJAX-Seitenwechsel erneut. */
  function initCountdown(root) {
    root.querySelectorAll('[data-countdown]:not([data-countdown-ready])').forEach((countdown) => {
      countdown.setAttribute('data-countdown-ready', '1');
      const target = new Date(countdown.dataset.countdown).getTime();
      const fields = {
        days: countdown.querySelector('[data-days]'),
        hours: countdown.querySelector('[data-hours]'),
        minutes: countdown.querySelector('[data-minutes]'),
        seconds: countdown.querySelector('[data-seconds]'),
      };
      const update = () => {
        const distance = target - Date.now();
        if (distance <= 0) {
          countdown.remove();
          return false;
        }
        const seconds = Math.floor(distance / 1000);
        fields.days.textContent = String(Math.floor(seconds / 86400));
        fields.hours.textContent = String(Math.floor((seconds % 86400) / 3600)).padStart(2, '0');
        fields.minutes.textContent = String(Math.floor((seconds % 3600) / 60)).padStart(2, '0');
        fields.seconds.textContent = String(seconds % 60).padStart(2, '0');
        return true;
      };
      update();
      const timer = window.setInterval(() => {
        if (!update()) window.clearInterval(timer);
      }, 1000);
    });
  }

  const navToggle = document.querySelector('.nav-toggle:not(.admin-bar .nav-toggle)');
  const nav = document.querySelector('.site-nav');
  if (navToggle && nav) {
    navToggle.addEventListener('click', () => {
      const open = navToggle.getAttribute('aria-expanded') === 'true';
      navToggle.setAttribute('aria-expanded', String(!open));
      nav.classList.toggle('is-open', !open);
    });
  }

  const sidebarToggle = document.querySelector('.admin-bar .nav-toggle');
  const sidebar = document.querySelector('.admin-sidebar');
  const scrim = document.querySelector('[data-sidebar-scrim]');
  if (sidebarToggle && sidebar) {
    const setSidebar = (open) => {
      sidebarToggle.setAttribute('aria-expanded', String(open));
      sidebar.classList.toggle('is-open', open);
      if (scrim) scrim.hidden = !open;
    };
    sidebarToggle.addEventListener('click', () => {
      setSidebar(sidebarToggle.getAttribute('aria-expanded') !== 'true');
    });
    scrim?.addEventListener('click', () => setSidebar(false));
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
        setSidebar(false);
        sidebarToggle.focus();
      }
    });
  }

  function initAttendanceToggle(root) {
    root.querySelectorAll('input[type="radio"][name$="[attendance]"]').forEach((radio) => {
      const card = radio.closest('.person-card');
      const details = card?.querySelector('[data-attendance-details]');
      const update = () => {
        const selected = card?.querySelector('input[type="radio"][name$="[attendance]"]:checked');
        if (!details) return;
        const attending = selected?.value === 'yes';
        details.hidden = !attending;
        details.querySelectorAll('textarea, input[type="radio"]').forEach((field) => {
          field.disabled = !attending;
        });
        root.dispatchEvent(new CustomEvent('attendance-changed'));
      };
      radio.addEventListener('change', update);
      update();
    });
  }

  function initCharCounters(root) {
    root.querySelectorAll('[data-count-for]').forEach((counter) => {
      const field = document.getElementById(counter.dataset.countFor);
      if (!field) return;
      const update = () => { counter.textContent = `${field.value.length} / ${field.maxLength}`; };
      field.addEventListener('input', update);
      update();
    });
  }

  function initCopyButtons(root) {
    root.querySelectorAll('[data-copy]').forEach((button) => {
      button.addEventListener('click', async () => {
        try {
          await navigator.clipboard.writeText(button.dataset.copy || '');
          const label = button.querySelector('span');
          if (label) {
            const original = label.textContent;
            label.textContent = 'Kopiert';
            window.setTimeout(() => { label.textContent = original; }, 1800);
          }
        } catch (_) {
          // Die IBAN bleibt auch ohne Clipboard-API markier- und kopierbar.
        }
      });
    });
  }

  /** Die gespeicherte Reihenfolge ergibt sich allein aus der DOM-Reihenfolge der Zeilen. */
  function enableRowSorting(list, onReorder) {
    let dragged = null;
    let pointerId = null;
    const changed = () => onReorder?.([...list.querySelectorAll('[data-repeatable-row]')]);

    const move = (row, offset) => {
      const rows = [...list.querySelectorAll('[data-repeatable-row]')];
      const target = rows.indexOf(row) + offset;
      if (target < 0 || target >= rows.length) return;
      if (offset < 0) rows[target].before(row); else rows[target].after(row);
      row.querySelector('[data-repeatable-move]')?.focus();
      changed();
    };

    list.addEventListener('click', (event) => {
      const button = event.target.closest('[data-repeatable-move]');
      const row = button?.closest('[data-repeatable-row]');
      if (row) move(row, button.dataset.repeatableMove === 'up' ? -1 : 1);
    });

    list.addEventListener('pointerdown', (event) => {
      if (event.button !== 0) return;
      const handle = event.target.closest('[data-repeatable-handle]');
      dragged = handle?.closest('[data-repeatable-row]') || null;
      if (!dragged) return;
      event.preventDefault();
      pointerId = event.pointerId;
      dragged.classList.add('is-dragging');
      handle.setPointerCapture?.(event.pointerId);
    });

    list.addEventListener('pointermove', (event) => {
      if (!dragged || event.pointerId !== pointerId) return;
      const over = document.elementFromPoint(event.clientX, event.clientY)?.closest('[data-repeatable-row]');
      if (!over || over === dragged) return;
      const box = over.getBoundingClientRect();
      const after = event.clientY > box.top + box.height / 2;
      if (after) over.after(dragged); else over.before(dragged);
    });

    const finish = (event) => {
      if (!dragged || (event && event.pointerId !== pointerId)) return;
      dragged.classList.remove('is-dragging');
      dragged = null;
      pointerId = null;
      changed();
    };
    list.addEventListener('pointerup', finish);
    list.addEventListener('pointercancel', finish);
  }

  function initRepeatables(root) {
    root.querySelectorAll('[data-repeatable]').forEach((container) => {
      const list = container.querySelector('[data-repeatable-list]');
      if (!list) return;

      // Sortieren funktioniert auch ohne Vorlage, etwa wenn Zeilen nur serverseitig entstehen.
      if (container.hasAttribute('data-repeatable-sortable')) {
        enableRowSorting(list, (rows) => {
          container.dispatchEvent(new CustomEvent('rows-reordered', { detail: { rows } }));
        });
      }

      const template = container.querySelector('[data-repeatable-template]');
      if (!template) return;

      const emptyHint = container.querySelector('[data-repeatable-empty]');
      const minRows = Number(container.dataset.repeatableMin || 0);
      let nextIndex = list.querySelectorAll('[data-repeatable-row]').length;

      const syncEmpty = () => {
        if (emptyHint) emptyHint.hidden = list.querySelectorAll('[data-repeatable-row]').length > 0;
      };

      const buildRow = () => {
        const holder = document.createElement('div');
        holder.innerHTML = template.innerHTML.replaceAll('__index__', String(nextIndex));
        nextIndex += 1;
        return holder.firstElementChild;
      };

      container.querySelector('[data-repeatable-add]')?.addEventListener('click', () => {
        const row = buildRow();
        if (!row) return;
        list.append(row);
        syncEmpty();
        row.querySelector('input')?.focus();
      });

      list.addEventListener('click', (event) => {
        const insert = event.target.closest('[data-repeatable-insert-before]');
        const reference = insert?.closest('[data-repeatable-row]');
        if (!reference) return;
        const row = buildRow();
        if (!row) return;
        reference.before(row);
        syncEmpty();
        row.querySelector('input')?.focus();
      });

      list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-repeatable-remove]');
        if (!button) return;
        const row = button.closest('[data-repeatable-row]');
        if (!row) return;
        if (list.querySelectorAll('[data-repeatable-row]').length <= minRows) {
          row.querySelectorAll('input').forEach((input) => { input.value = ''; });
          return;
        }
        // required würde das Absenden blockieren, sobald die Zeile aus dem DOM entfernt ist.
        row.querySelectorAll('[required]').forEach((input) => input.removeAttribute('required'));
        row.remove();
        syncEmpty();
      });

      syncEmpty();
    });
  }

  const LEAFLET_VERSION = '1.9.4';
  let leafletPromise = null;
  let mapDialog = null;
  let mapInstance = null;
  let mapMarker = null;

  /** Laedt Leaflet erst beim ersten Klick auf einen Kartenlink (kein Aufruf von Kartenservern vorher). */
  function loadLeaflet() {
    if (window.L) return Promise.resolve();
    if (!leafletPromise) {
      leafletPromise = new Promise((resolve, reject) => {
        const css = document.createElement('link');
        css.rel = 'stylesheet';
        css.href = `/assets/vendor/leaflet/leaflet.css?v=${LEAFLET_VERSION}`;
        document.head.append(css);
        const script = document.createElement('script');
        script.src = `/assets/vendor/leaflet/leaflet.js?v=${LEAFLET_VERSION}`;
        script.onload = () => resolve();
        script.onerror = () => { leafletPromise = null; reject(new Error('Leaflet konnte nicht geladen werden')); };
        document.head.append(script);
      });
    }
    return leafletPromise;
  }

  function buildMapDialog() {
    const dialog = document.createElement('dialog');
    dialog.className = 'map-dialog';
    dialog.setAttribute('aria-labelledby', 'map-dialog-title');
    dialog.innerHTML = '<div class="map-dialog-head"><h2 id="map-dialog-title"></h2>'
      + '<button type="button" class="map-dialog-close" data-dialog-close aria-label="Karte schliessen">&times;</button></div>'
      + '<div class="map-canvas" role="region" aria-label="Karte"></div>'
      + '<p class="map-error" hidden>Die Karte konnte nicht geladen werden. Bitte versucht es später noch einmal.</p>'
      + '<div class="map-dialog-foot">'
      + '<a class="button button-secondary" data-map-app>In Karten-App öffnen</a>'
      + '<a class="button button-secondary" data-map-google target="_blank" rel="noopener noreferrer">In Google Maps öffnen</a></div>';
    dialog.addEventListener('click', (event) => {
      if (event.target === dialog || event.target.closest('[data-dialog-close]')) dialog.close();
    });
    document.body.append(dialog);
    return dialog;
  }

  /**
   * Setzt die Links der Fusszeile. Karten-App-Link: Apple Maps auf dem Mac, geo: auf Android, OpenStreetMap auf
   * anderen Desktops; auf iPhone und iPad entfaellt er (dort bleibt nur Google Maps).
   * Google Maps: der hinterlegte Link des Programmpunkts, sonst einer aus den Koordinaten.
   */
  function updateMapLinks(lat, lon, title, googleUrl) {
    const coordinates = `${lat},${lon}`;
    const appLink = mapDialog.querySelector('[data-map-app]');
    const isIos = /iPhone|iPad|iPod/.test(navigator.userAgent)
      || (/^Mac/.test(navigator.platform || '') && navigator.maxTouchPoints > 1);
    const isMac = !isIos && /^Mac/.test(navigator.platform || '');
    const isAndroid = /Android/i.test(navigator.userAgent);
    appLink.textContent = 'In Karten-App öffnen';
    appLink.removeAttribute('href');
    appLink.removeAttribute('target');
    appLink.removeAttribute('rel');
    if (isIos) {
      // Nur der Google-Maps-Link.
    } else if (isMac) {
      appLink.href = `https://maps.apple.com/?ll=${coordinates}&q=${encodeURIComponent(title || coordinates)}`;
    } else if (isAndroid) {
      appLink.href = `geo:${coordinates}?q=${coordinates}`;
    } else {
      appLink.textContent = 'In OpenStreetMap öffnen';
      appLink.href = `https://www.openstreetmap.org/?mlat=${lat}&mlon=${lon}#map=17/${lat}/${lon}`;
      appLink.target = '_blank';
      appLink.rel = 'noopener noreferrer';
    }
    appLink.hidden = !appLink.hasAttribute('href');
    mapDialog.querySelector('[data-map-google]').href = googleUrl || `https://www.google.com/maps/search/?api=1&query=${coordinates}`;
  }

  async function openMap(lat, lon, title, googleUrl) {
    if (typeof HTMLDialogElement === 'undefined') return false;
    if (!mapDialog) mapDialog = buildMapDialog();
    const canvas = mapDialog.querySelector('.map-canvas');
    const error = mapDialog.querySelector('.map-error');
    mapDialog.querySelector('#map-dialog-title').textContent = title || 'Karte';
    updateMapLinks(lat, lon, title, googleUrl);
    error.hidden = true;
    canvas.hidden = false;
    if (!mapDialog.open) mapDialog.showModal();

    try {
      await loadLeaflet();
    } catch (exception) {
      canvas.hidden = true;
      error.hidden = false;
      return true;
    }

    const L = window.L;
    const position = [lat, lon];
    if (!mapInstance) {
      mapInstance = L.map(canvas, { center: position, zoom: 16, attributionControl: true });
      mapInstance.attributionControl.setPrefix(false);
      L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        referrerPolicy: 'strict-origin-when-cross-origin',
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap-Mitwirkende</a>',
      }).addTo(mapInstance);
      mapMarker = L.marker(position, {
        keyboard: false,
        icon: L.divIcon({ className: 'map-pin', html: '<span></span>', iconSize: [30, 30], iconAnchor: [15, 36] }),
      }).addTo(mapInstance);
    } else {
      mapMarker.setLatLng(position);
    }
    // Der Dialog war beim Erzeugen noch ohne Groesse; Ansicht neu berechnen und auf den Pin setzen.
    mapInstance.invalidateSize();
    mapInstance.setView(position, 16, { animate: false });
    return true;
  }

  function initGeoLinks(root) {
    root.querySelectorAll('a[data-map-lat]').forEach((link) => {
      link.addEventListener('click', (event) => {
        const lat = Number.parseFloat(link.dataset.mapLat);
        const lon = Number.parseFloat(link.dataset.mapLon);
        if (!Number.isFinite(lat) || !Number.isFinite(lon) || typeof HTMLDialogElement === 'undefined') return;
        event.preventDefault();
        openMap(lat, lon, link.dataset.mapTitle || '', link.dataset.mapGoogle || '');
      });
    });
  }

  /** Speichert einen Teilbereich per fetch und meldet den Ausgang neben der Zeile. */
  async function saveFragment(url, csrf, state, fields, onData) {
    const body = new URLSearchParams({ _csrf: csrf });
    for (const [key, value] of Object.entries(fields)) {
      if (Array.isArray(value)) value.forEach((entry) => body.append(key, entry));
      else body.append(key, value);
    }
    if (state) { state.textContent = 'Speichert …'; state.className = 'save-state is-pending'; }
    try {
      const response = await fetch(url, {
        method: 'POST',
        body,
        headers: { 'X-Requested-With': 'fetch' },
        credentials: 'same-origin',
      });
      const data = await response.json().catch(() => ({}));
      if (!response.ok) throw new Error(data.error || 'Speichern fehlgeschlagen.');
      onData?.(data);
      if (state) { state.textContent = 'Gespeichert'; state.className = 'save-state is-done'; }
      window.setTimeout(() => { if (state) state.textContent = ''; }, 1600);
      return true;
    } catch (error) {
      if (state) { state.textContent = error.message; state.className = 'save-state is-error'; }
      return false;
    }
  }

  function initPackingList(root) {
    const packingList = root.querySelector('[data-packing-list]');
    if (!packingList) return;
    const csrf = packingList.querySelector('input[name="_csrf"]')?.value || '';
    const packedOut = root.querySelector('[data-packing-packed]');
    const totalOut = root.querySelector('[data-packing-total]');

    const save = (url, state, fields) => saveFragment(url, csrf, state, fields, (data) => {
      if (packedOut && typeof data.packed === 'number') packedOut.textContent = String(data.packed);
      if (totalOut && typeof data.total === 'number') totalOut.textContent = String(data.total);
    });

    const saveItem = (row, fields) => save(
      '/brautpaar/packliste/eintrag',
      row.querySelector('[data-packing-state]'),
      { item_id: row.dataset.packingItem, ...fields },
    );

    packingList.addEventListener('change', (event) => {
      const box = event.target.closest('input[type="checkbox"]');
      const row = box?.closest('[data-packing-item]');
      if (!row) return;
      row.classList.toggle('is-packed', box.checked);
      saveItem(row, { packed: box.checked ? '1' : '0' });
    });

    // Titel erst beim Verlassen des Feldes sichern, damit nicht jeder Tastendruck eine Anfrage auslöst.
    packingList.addEventListener('focusout', (event) => {
      const field = event.target.closest('input[type="text"]');
      if (!field) return;
      const title = field.value.trim();
      if (title === '' || title === field.dataset.savedTitle) return;

      const row = field.closest('[data-packing-item]');
      const group = field.closest('[data-packing-group]');
      if (row) {
        field.dataset.savedTitle = title;
        saveItem(row, { title });
        return;
      }
      // Nur das Bezeichnungsfeld der Gruppe, nicht das Feld für neue Einträge.
      if (!group || !field.closest('.planning-phase-title')) return;
      field.dataset.savedTitle = title;
      const head = group.querySelector('.planning-phase-head');
      save('/brautpaar/packliste/gruppe', head?.querySelector('[data-packing-state]'), {
        group_id: group.dataset.packingGroup,
        title,
      }).then((saved) => {
        const legend = group.querySelector('[data-packing-group-legend]');
        if (saved && legend) legend.textContent = title;
      });
    });

    packingList.querySelectorAll('[data-packing-item] input[type="text"], .planning-phase-title input').forEach((field) => {
      field.dataset.savedTitle = field.value.trim();
      field.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') { event.preventDefault(); field.blur(); }
      });
    });
  }

  function initBudgetList(root) {
    const budgetList = root.querySelector('[data-budget-list]');
    if (!budgetList) return;
    const csrf = budgetList.querySelector('input[name="_csrf"]')?.value || '';
    const rows = budgetList.querySelector('[data-repeatable-list]');
    const rowTemplate = root.querySelector('[data-budget-row-template]');
    const emptyHint = budgetList.querySelector('[data-budget-empty]');
    const listState = budgetList.querySelector('[data-budget-list-state]');
    const saveTimers = new WeakMap();
    let orderTimer = null;

    const formatAmount = (amount) => `CHF ${Number(amount).toLocaleString('de-CH', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    })}`;

    const updateTotals = (data) => {
      if (data.from !== undefined) {
        root.querySelectorAll('[data-budget-total-from]').forEach((output) => {
          output.textContent = formatAmount(data.from);
        });
      }
      if (data.to !== undefined) {
        root.querySelectorAll('[data-budget-total-to]').forEach((output) => {
          output.textContent = formatAmount(data.to);
        });
      }
      if (data.actual !== undefined) {
        root.querySelectorAll('[data-budget-total-actual]').forEach((output) => {
          output.textContent = formatAmount(data.actual);
        });
      }
    };

    const valuesOf = (row) => Object.fromEntries(
      [...row.querySelectorAll('[data-budget-field]')]
        .map((field) => [field.dataset.budgetField, field.value.trim()]),
    );

    const snapshotOf = (row) => JSON.stringify(valuesOf(row));

    const saveRow = async (row) => {
      window.clearTimeout(saveTimers.get(row));
      if (!row || !row.isConnected) return;
      const snapshot = snapshotOf(row);
      if (snapshot === row.dataset.savedBudget) return;
      const fields = valuesOf(row);
      if (!fields.title || !row.querySelectorAll('[data-budget-field]')[0]?.reportValidity()) return;

      const saved = await saveFragment(
        '/brautpaar/budget/eintrag',
        csrf,
        row.querySelector('[data-budget-state]'),
        { item_id: row.dataset.budgetItem, ...fields },
        updateTotals,
      );
      if (saved) row.dataset.savedBudget = snapshot;
    };

    const trackRow = (row) => {
      row.dataset.savedBudget = snapshotOf(row);
      row.querySelector('[data-budget-field="title"]')?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') { event.preventDefault(); event.target.blur(); }
      });
    };
    rows?.querySelectorAll('[data-budget-item]').forEach(trackRow);

    budgetList.addEventListener('input', (event) => {
      const field = event.target.closest('[data-budget-field]');
      const row = field?.closest('[data-budget-item]');
      if (!row) return;
      window.clearTimeout(saveTimers.get(row));
      saveTimers.set(row, window.setTimeout(() => saveRow(row), 650));
    });

    budgetList.addEventListener('change', (event) => {
      const row = event.target.closest('[data-budget-field]')?.closest('[data-budget-item]');
      if (row) saveRow(row);
    });

    budgetList.addEventListener('focusout', (event) => {
      const row = event.target.closest('[data-budget-field]')?.closest('[data-budget-item]');
      if (row) saveRow(row);
    });

    const saveOrder = () => {
      const itemIds = [...(rows?.querySelectorAll('[data-budget-item]') || [])]
        .map((row) => row.dataset.budgetItem)
        .filter(Boolean);
      if (!itemIds.length) return;
      window.clearTimeout(orderTimer);
      orderTimer = window.setTimeout(() => {
        saveFragment('/brautpaar/budget/reihenfolge', csrf, listState, { 'item_ids[]': itemIds });
      }, 300);
    };

    budgetList.addEventListener('rows-reordered', saveOrder);

    /** Legt den Posten serverseitig an und schiebt ihn danach an die gewünschte Stelle. */
    const addRow = (reference) => {
      if (!rowTemplate || !rows) return;
      saveFragment('/brautpaar/budget/anlegen', csrf, listState, {}, (data) => {
        const holder = document.createElement('div');
        holder.innerHTML = rowTemplate.innerHTML.replaceAll('__id__', String(data.id));
        const row = holder.firstElementChild;
        row.querySelector('[data-budget-field="title"]').value = data.title;
        if (reference) reference.before(row); else rows.append(row);
        trackRow(row);
        if (emptyHint) emptyHint.hidden = true;
        updateTotals(data);
        row.querySelector('[data-budget-field="title"]')?.select();
        if (reference) saveOrder();
      });
    };

    budgetList.addEventListener('click', (event) => {
      if (event.target.closest('[data-budget-add]')) {
        addRow(null);
        return;
      }

      const insert = event.target.closest('[data-repeatable-insert-before]');
      if (insert) {
        addRow(insert.closest('[data-budget-item]'));
        return;
      }

      const remove = event.target.closest('[data-budget-delete]');
      const row = remove?.closest('[data-budget-item]');
      if (!row) return;
      const title = row.querySelector('[data-budget-field="title"]')?.value.trim() || 'Budgetposten';
      if (!window.confirm(`„${title}“ wirklich löschen?`)) return;
      saveFragment('/brautpaar/budget/loeschen', csrf, row.querySelector('[data-budget-state]'), {
        item_id: row.dataset.budgetItem,
      }, (data) => {
        row.remove();
        if (emptyHint) emptyHint.hidden = Boolean(rows?.querySelector('[data-budget-item]'));
        updateTotals(data);
      });
    });
  }

  /** Liedliste im Brautpaar-Bereich: automatisches Speichern, Sortieren, Hinzufügen, Löschen und Kopieren. */
  function initMusicList(root) {
    const musicList = root.querySelector('[data-music-list]');
    if (!musicList) return;
    const csrf = musicList.querySelector('input[name="_csrf"]')?.value || '';
    const rows = musicList.querySelector('[data-repeatable-list]');
    const rowTemplate = root.querySelector('[data-music-row-template]');
    const emptyHint = musicList.querySelector('[data-music-empty]');
    const listState = musicList.querySelector('[data-music-list-state]');
    const saveTimers = new WeakMap();
    let orderTimer = null;

    const updateCounts = (data) => {
      if (typeof data.total === 'number') {
        root.querySelectorAll('[data-music-total]').forEach((output) => { output.textContent = String(data.total); });
      }
      if (typeof data.fixed === 'number') {
        root.querySelectorAll('[data-music-fixed]').forEach((output) => { output.textContent = String(data.fixed); });
      }
    };

    const valuesOf = (row) => Object.fromEntries(
      [...row.querySelectorAll('[data-music-field]')].map((field) => [
        field.dataset.musicField,
        field.type === 'checkbox' ? (field.checked ? '1' : '0') : field.value.trim(),
      ]),
    );

    const saveRow = async (row) => {
      window.clearTimeout(saveTimers.get(row));
      if (!row || !row.isConnected) return;
      const fields = valuesOf(row);
      const snapshot = JSON.stringify(fields);
      if (snapshot === row.dataset.savedMusic || !fields.title) return;

      const saved = await saveFragment(
        '/brautpaar/musik/eintrag',
        csrf,
        row.querySelector('[data-music-state]'),
        { item_id: row.dataset.musicItem, ...fields },
        updateCounts,
      );
      if (saved) row.dataset.savedMusic = snapshot;
    };

    const trackRow = (row) => {
      row.dataset.savedMusic = JSON.stringify(valuesOf(row));
      row.querySelectorAll('input[type="text"]').forEach((field) => {
        field.addEventListener('keydown', (event) => {
          if (event.key === 'Enter') { event.preventDefault(); field.blur(); }
        });
      });
    };
    rows?.querySelectorAll('[data-music-item]').forEach(trackRow);

    musicList.addEventListener('input', (event) => {
      const field = event.target.closest('[data-music-field]');
      const row = field?.closest('[data-music-item]');
      if (!row || field.type === 'checkbox') return;
      window.clearTimeout(saveTimers.get(row));
      saveTimers.set(row, window.setTimeout(() => saveRow(row), 650));
    });

    musicList.addEventListener('change', (event) => {
      const row = event.target.closest('[data-music-field]')?.closest('[data-music-item]');
      if (row) saveRow(row);
    });

    musicList.addEventListener('focusout', (event) => {
      const row = event.target.closest('[data-music-field]')?.closest('[data-music-item]');
      if (row) saveRow(row);
    });

    const saveOrder = () => {
      const itemIds = [...(rows?.querySelectorAll('[data-music-item]') || [])]
        .map((row) => row.dataset.musicItem)
        .filter(Boolean);
      if (!itemIds.length) return;
      window.clearTimeout(orderTimer);
      orderTimer = window.setTimeout(() => {
        saveFragment('/brautpaar/musik/reihenfolge', csrf, listState, { 'item_ids[]': itemIds });
      }, 300);
    };

    musicList.addEventListener('rows-reordered', saveOrder);

    /** Legt das Lied serverseitig an und schiebt es danach an die gewünschte Stelle. */
    const addRow = (reference) => {
      if (!rowTemplate || !rows) return;
      saveFragment('/brautpaar/musik/anlegen', csrf, listState, {}, (data) => {
        const holder = document.createElement('div');
        holder.innerHTML = rowTemplate.innerHTML.replaceAll('__id__', String(data.id));
        const row = holder.firstElementChild;
        row.querySelector('[data-music-field="title"]').value = data.title;
        if (reference) reference.before(row); else rows.append(row);
        trackRow(row);
        if (emptyHint) emptyHint.hidden = true;
        updateCounts(data);
        row.querySelector('[data-music-field="title"]')?.select();
        if (reference) saveOrder();
      });
    };

    /** Textliste für DJ oder Band: pro Moment ein Block, fixe Lieder markiert. */
    const listAsText = () => {
      const blocks = new Map();
      rows?.querySelectorAll('[data-music-item]').forEach((row) => {
        const values = valuesOf(row);
        const moment = values.moment || 'Ohne Moment';
        const line = [
          `${values.artist ? `${values.artist} – ` : ''}${values.title}`,
          values.fixed === '1' ? ' (fix)' : '',
          values.note ? ` · ${values.note}` : '',
          values.link ? ` · ${values.link}` : '',
        ].join('');
        if (!blocks.has(moment)) blocks.set(moment, []);
        blocks.get(moment).push(`- ${line}`);
      });
      return [...blocks.entries()].map(([moment, lines]) => `${moment}\n${lines.join('\n')}`).join('\n\n');
    };

    musicList.addEventListener('click', async (event) => {
      if (event.target.closest('[data-music-add]')) {
        addRow(null);
        return;
      }

      const copy = event.target.closest('[data-music-copy]');
      if (copy) {
        const text = listAsText();
        if (!text) return;
        try {
          await navigator.clipboard.writeText(text);
          if (listState) { listState.textContent = 'Liste kopiert'; listState.className = 'save-state is-saved'; }
        } catch (_) {
          if (listState) { listState.textContent = 'Kopieren wird vom Browser blockiert'; listState.className = 'save-state is-error'; }
        }
        return;
      }

      const insert = event.target.closest('[data-repeatable-insert-before]');
      if (insert) {
        addRow(insert.closest('[data-music-item]'));
        return;
      }

      const remove = event.target.closest('[data-music-delete]');
      const row = remove?.closest('[data-music-item]');
      if (!row) return;
      const title = row.querySelector('[data-music-field="title"]')?.value.trim() || 'Lied';
      if (!window.confirm(`„${title}“ wirklich löschen?`)) return;
      saveFragment('/brautpaar/musik/loeschen', csrf, row.querySelector('[data-music-state]'), {
        item_id: row.dataset.musicItem,
      }, (data) => {
        row.remove();
        if (emptyHint) emptyHint.hidden = Boolean(rows?.querySelector('[data-music-item]'));
        updateCounts(data);
      });
    });
  }

  /** Füllt die Wunsch-Balken aus data-percent (die CSP erlaubt kein Inline-style) und animiert sie goldig von 0 an. */
  function initWishMeters(root) {
    const fills = [...root.querySelectorAll('.wish-meter-fill[data-percent]')];
    if (!fills.length) return;
    window.requestAnimationFrame(() => window.requestAnimationFrame(() => {
      fills.forEach((fill) => { fill.style.width = `${Math.min(100, Math.max(0, Number(fill.dataset.percent) || 0))}%`; });
    }));
  }

  /** Wunschliste im Brautpaar-Bereich: automatisches Speichern, Sortieren, Hinzufügen und Löschen. */
  /**
   * Speichert Formulare mit data-autosave automatisch (Änderung eines Feldes, bei Textfeldern mit kurzer Pause).
   * Ein fixer Status zeigt «Speichert …», «Gespeichert» oder die Fehlermeldung. Strukturänderungen
   * (data-autosave-structure: Person entfernen oder neu hinzufügen, Dateien) laden die Seite danach neu.
   */
  const autosavePending = new Set();
  let autosaveBound = false;

  function initAutosaveForms(root) {
    const pending = autosavePending;

    root.querySelectorAll('form[data-autosave]').forEach((form) => {
      const state = form.querySelector('[data-autosave-state]');
      let timer = null;
      let inFlight = false;
      let dirty = false;
      let reloadAfter = false;
      let clearTimer = null;

      const setState = (text, className) => {
        if (!state) return;
        window.clearTimeout(clearTimer);
        state.textContent = text;
        state.className = `save-state autosave-state ${className}`;
        if (className === 'is-done') clearTimer = window.setTimeout(() => { state.textContent = ''; }, 1800);
      };

      const send = async () => {
        window.clearTimeout(timer);
        pending.delete(form);
        if (inFlight) { dirty = true; return; }
        if (!form.checkValidity()) { setState('Bitte Pflichtfelder ausfüllen.', 'is-error'); return; }
        inFlight = true;
        dirty = false;
        const reload = reloadAfter;
        reloadAfter = false;
        setState('Speichert …', 'is-pending');
        try {
          const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-Requested-With': 'fetch', 'X-Autosave': '1' },
            credentials: 'same-origin',
            keepalive: true,
          });
          const data = await response.json().catch(() => ({}));
          if (!response.ok || data.ok === false) throw new Error(data.error || data.message || 'Speichern fehlgeschlagen.');
          setState('Gespeichert', 'is-done');
          if (reload || /QR-Rechnung/.test(data.message || '')) window.location.reload();
        } catch (error) {
          setState(error.message || 'Speichern fehlgeschlagen.', 'is-error');
          if (reload) window.setTimeout(() => window.location.reload(), 2500);
        } finally {
          inFlight = false;
          if (dirty) send();
        }
      };

      const schedule = (delay) => {
        window.clearTimeout(timer);
        pending.add(form);
        setState('Ungespeicherte Änderungen …', 'is-pending');
        timer = window.setTimeout(send, delay);
      };

      form.addEventListener('change', (event) => {
        const field = event.target;
        if (field.type === 'file' || field.name === 'remove_bank_qr') reloadAfter = true;
        if (field.closest('[name^="new_members"]') || /^new_members/.test(field.name || '')) {
          if (form.hasAttribute('data-autosave-structure')) reloadAfter = true;
        }
        send();
      });
      form.addEventListener('input', (event) => {
        if (event.target.matches('textarea')) schedule(1500);
      });
      form.addEventListener('submit', (event) => {
        event.preventDefault();
        event.stopPropagation();
        send();
      });
      form.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-repeatable-remove]');
        if (!remove || !form.hasAttribute('data-autosave-structure')) return;
        const existing = remove.closest('[data-repeatable-row]')?.querySelector('[name^="members["]');
        if (!existing) return;
        const question = form.dataset.autosaveConfirmRemove;
        if (question && !window.confirm(question)) {
          event.preventDefault();
          event.stopImmediatePropagation();
          return;
        }
        reloadAfter = true;
        window.setTimeout(send, 0);
      }, true);
    });

    // Vor dem Verlassen der Seite oder dem Wechsel auf einen anderen Link sofort sichern (nur einmal einhängen).
    if (autosaveBound) return;
    autosaveBound = true;
    const flush = () => pending.forEach((form) => form.dispatchEvent(new Event('change', { bubbles: true })));
    document.addEventListener('click', (event) => { if (pending.size && event.target.closest('a[href], button')) flush(); }, true);
    window.addEventListener('pagehide', flush);
    document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'hidden') flush(); });
  }

  /** Abhaken von Einladung, Namenskarte und Dankeskarte pro Haushalt (gespeichert beim Anklicken). */
  function initGuestChecklist(root) {
    const list = root.querySelector('[data-guest-checks-root]');
    if (!list) return;
    const csrf = list.querySelector('input[name="_csrf"]')?.value || '';

    const refreshProgress = (field) => {
      const item = root.querySelector(`[data-guest-progress-item="${field}"]`);
      if (!item) return;
      const boxes = [...list.querySelectorAll(`[data-guest-check="${field}"]`)]
        .filter((box) => !box.closest('.guest-row')?.classList.contains('is-inactive'));
      const count = item.querySelector('[data-guest-progress-count]');
      if (count) count.textContent = `${boxes.filter((box) => box.checked).length} von ${boxes.length}`;
    };

    list.addEventListener('change', async (event) => {
      const box = event.target.closest('[data-guest-check]');
      if (!box) return;
      const boxGroup = box.closest('[data-group-id]');
      const field = box.dataset.guestCheck;
      const saved = await saveFragment('/brautpaar/gaeste/erledigt', csrf, boxGroup.querySelector('[data-guest-check-state]'), {
        group_id: boxGroup.dataset.groupId,
        field,
        value: box.checked ? '1' : '0',
      });
      if (!saved) box.checked = !box.checked;
      refreshProgress(field);
    });
  }

  /** Schliesst offene Aktionsmenüs bei Klick daneben, Escape oder nach einer Aktion. */
  function initActionMenus(root) {
    const menus = [...root.querySelectorAll('[data-action-menu]')];
    if (!menus.length) return;
    const closeAll = (except) => menus.forEach((menu) => { if (menu !== except) menu.open = false; });
    document.addEventListener('click', (event) => closeAll(event.target.closest('[data-action-menu]')));
    document.addEventListener('keydown', (event) => {
      if (event.key !== 'Escape') return;
      const open = menus.find((menu) => menu.open);
      if (open) { open.open = false; open.querySelector('summary')?.focus(); }
    });
    menus.forEach((menu) => menu.addEventListener('click', (event) => {
      if (event.target.closest('[data-copy]')) window.setTimeout(() => { menu.open = false; }, 900);
    }));
  }

  function initWishlistAdmin(root) {
    const wishList = root.querySelector('[data-wish-list]');
    if (!wishList) return;
    const csrf = wishList.querySelector('input[name="_csrf"]')?.value || '';
    const rows = wishList.querySelector('[data-repeatable-list]');
    const rowTemplate = root.querySelector('[data-wish-row-template]');
    const emptyHint = wishList.querySelector('[data-wish-empty]');
    const listState = wishList.querySelector('[data-wish-list-state]');
    const saveTimers = new WeakMap();
    let orderTimer = null;

    const valuesOf = (row) => Object.fromEntries(
      [...row.querySelectorAll('[data-wish-field]')].map((field) => [
        field.dataset.wishField,
        field.type === 'checkbox' ? (field.checked ? '1' : '0') : field.value.trim(),
      ]),
    );
    const snapshotOf = (row) => JSON.stringify(valuesOf(row));

    const saveRow = async (row) => {
      window.clearTimeout(saveTimers.get(row));
      if (!row || !row.isConnected) return;
      const snapshot = snapshotOf(row);
      if (snapshot === row.dataset.savedWish) return;
      const fields = valuesOf(row);
      const rawLimit = fields.max_households.replace('∞', '');
      const limit = rawLimit === '' ? null : Number.parseInt(rawLimit, 10);
      if (!fields.title || (limit !== null && !(limit >= 1 && limit <= 999 && String(limit) === rawLimit))) return;
      const saved = await saveFragment('/brautpaar/wunschliste/eintrag', csrf, row.querySelector('[data-wish-state]'), {
        item_id: row.dataset.wishItem,
        ...fields,
      });
      if (saved) {
        row.dataset.savedWish = snapshot;
        updateMeter(row, limit);
      }
    };

    const updateMeter = (row, limit) => {
      const count = Number.parseInt(row.dataset.wishCount || '0', 10);
      const meter = row.querySelector('.wish-meter');
      if (!meter) return;
      const unlimited = limit === null;
      const full = !unlimited && count >= limit;
      const label = unlimited
        ? (count === 0 ? 'Noch kein Beitrag' : count === 1 ? '1 Haushalt beteiligt sich bereits' : `${count} Haushalte beteiligen sich bereits`)
        : `${count} von ${limit} ${limit === 1 ? 'Haushalt' : 'Haushalten'}`;
      meter.classList.toggle('is-full', full);
      meter.classList.toggle('is-unlimited', unlimited);
      let track = meter.querySelector('.wish-meter-track');
      if (unlimited) {
        track?.remove();
      } else {
        if (!track) {
          track = document.createElement('div');
          track.className = 'wish-meter-track';
          track.setAttribute('role', 'progressbar');
          track.setAttribute('aria-label', 'Vergebene Plätze');
          track.setAttribute('aria-valuemin', '0');
          track.innerHTML = '<span class="wish-meter-fill"></span>';
          meter.prepend(track);
        }
        track.setAttribute('aria-valuemax', String(limit));
        track.setAttribute('aria-valuenow', String(Math.min(count, limit)));
        track.setAttribute('aria-valuetext', label);
        track.querySelector('.wish-meter-fill').style.width = `${Math.min(100, Math.round((count / limit) * 100))}%`;
      }
      const text = meter.querySelector('.reservation-capacity');
      if (text) text.textContent = full ? `${label} · vergeben` : label;
    };

    const trackRow = (row) => {
      row.dataset.savedWish = snapshotOf(row);
      row.querySelector('[data-wish-field="title"]')?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') { event.preventDefault(); event.target.blur(); }
      });
    };
    rows?.querySelectorAll('[data-wish-item]').forEach(trackRow);

    wishList.addEventListener('input', (event) => {
      const row = event.target.closest('[data-wish-field]')?.closest('[data-wish-item]');
      if (!row || event.target.type === 'checkbox') return;
      window.clearTimeout(saveTimers.get(row));
      saveTimers.set(row, window.setTimeout(() => saveRow(row), 800));
    });
    wishList.addEventListener('change', (event) => {
      const row = event.target.closest('[data-wish-field]')?.closest('[data-wish-item]');
      if (row) saveRow(row);
    });
    wishList.addEventListener('focusout', (event) => {
      const row = event.target.closest('[data-wish-field]')?.closest('[data-wish-item]');
      if (row) saveRow(row);
    });

    const saveOrder = () => {
      const itemIds = [...(rows?.querySelectorAll('[data-wish-item]') || [])].map((row) => row.dataset.wishItem).filter(Boolean);
      if (!itemIds.length) return;
      window.clearTimeout(orderTimer);
      orderTimer = window.setTimeout(() => {
        saveFragment('/brautpaar/wunschliste/reihenfolge', csrf, listState, { 'item_ids[]': itemIds });
      }, 300);
    };
    wishList.addEventListener('rows-reordered', saveOrder);

    wishList.addEventListener('click', (event) => {
      if (event.target.closest('[data-wish-add]')) {
        saveFragment('/brautpaar/wunschliste/anlegen', csrf, listState, {}, (data) => {
          if (!rowTemplate || !rows) return;
          const holder = document.createElement('div');
          holder.innerHTML = rowTemplate.innerHTML.replaceAll('__id__', String(data.id));
          const row = holder.firstElementChild;
          row.querySelector('[data-wish-field="title"]').value = data.title;
          rows.append(row);
          trackRow(row);
          if (emptyHint) emptyHint.hidden = true;
          row.querySelector('[data-wish-field="title"]')?.select();
        });
        return;
      }

      const remove = event.target.closest('[data-wish-delete]');
      const row = remove?.closest('[data-wish-item]');
      if (!row) return;
      const title = row.querySelector('[data-wish-field="title"]')?.value.trim() || 'Wunsch';
      const contributions = Number(remove.dataset.contributions || 0);
      const warning = contributions > 0 ? `\n\nEs sind bereits ${contributions} Beiträge zugesagt, sie werden ebenfalls gelöscht.` : '';
      if (!window.confirm(`„${title}“ wirklich löschen?${warning}`)) return;
      saveFragment('/brautpaar/wunschliste/loeschen', csrf, row.querySelector('[data-wish-state]'), { item_id: row.dataset.wishItem }, () => {
        row.remove();
        if (emptyHint) emptyHint.hidden = Boolean(rows?.querySelector('[data-wish-item]'));
      });
    });
  }

  function initLocationList(root) {
    const locationList = root.querySelector('[data-location-list]');
    if (!locationList) return;
    const csrf = locationList.querySelector('input[name="_csrf"]')?.value || '';
    const rows = locationList.querySelector('[data-repeatable-list]');
    const rowTemplate = root.querySelector('[data-location-row-template]');
    const emptyHint = locationList.querySelector('[data-repeatable-empty]');
    const saveTimers = new WeakMap();
    let orderTimer = null;

    const valuesOf = (row) => Object.fromEntries(
      [...row.querySelectorAll('[data-location-field]')]
        .map((field) => [field.dataset.locationField, field.type === 'checkbox' ? (field.checked ? '1' : '0') : field.value.trim()]),
    );

    const snapshotOf = (row) => JSON.stringify(valuesOf(row));

    const saveRow = async (row) => {
      window.clearTimeout(saveTimers.get(row));
      if (!row || !row.isConnected) return;
      const snapshot = snapshotOf(row);
      if (snapshot === row.dataset.savedLocation) return;

      const saved = await saveFragment(
        '/brautpaar/programm/eintrag',
        csrf,
        row.querySelector('[data-location-state]'),
        { id: row.dataset.locationItem, ...valuesOf(row) },
      );
      if (saved) row.dataset.savedLocation = snapshot;
    };

    const trackRow = (row) => {
      row.dataset.savedLocation = snapshotOf(row);
    };
    rows?.querySelectorAll('[data-location-item]').forEach(trackRow);

    locationList.addEventListener('input', (event) => {
      const field = event.target.closest('[data-location-field]');
      const row = field?.closest('[data-location-item]');
      if (!row) return;
      window.clearTimeout(saveTimers.get(row));
      saveTimers.set(row, window.setTimeout(() => saveRow(row), 650));
    });

    locationList.addEventListener('change', (event) => {
      const row = event.target.closest('[data-location-field]')?.closest('[data-location-item]');
      if (row) saveRow(row);
    });

    locationList.addEventListener('focusout', (event) => {
      const row = event.target.closest('[data-location-field]')?.closest('[data-location-item]');
      if (row) saveRow(row);
    });

    const saveOrder = () => {
      const locationIds = [...(rows?.querySelectorAll('[data-location-item]') || [])]
        .map((row) => row.dataset.locationItem)
        .filter(Boolean);
      if (!locationIds.length) return;
      window.clearTimeout(orderTimer);
      orderTimer = window.setTimeout(() => {
        saveFragment('/brautpaar/programm/reihenfolge', csrf, null, { 'location_ids[]': locationIds });
      }, 300);
    };

    locationList.addEventListener('rows-reordered', saveOrder);

    locationList.querySelector('[data-location-add]')?.addEventListener('click', () => {
      if (!rowTemplate || !rows) return;
      saveFragment('/brautpaar/programm/anlegen', csrf, null, {}, (data) => {
        const holder = document.createElement('div');
        holder.innerHTML = rowTemplate.innerHTML.replaceAll('__id__', String(data.id));
        const row = holder.firstElementChild;
        rows.append(row);
        trackRow(row);
        if (emptyHint) emptyHint.hidden = true;
        row.querySelector('[data-location-field="time"]')?.focus();
      });
    });

    locationList.addEventListener('click', (event) => {
      const button = event.target.closest('[data-location-delete]');
      if (!button) return;
      const row = button.closest('[data-location-item]');
      if (!row) return;
      const title = row.querySelector('[data-location-field="title"]')?.value.trim() || 'Programmpunkt';
      if (!window.confirm(`„${title}“ wirklich löschen?`)) return;
      saveFragment('/brautpaar/programm/loeschen', csrf, row.querySelector('[data-location-state]'), {
        id: row.dataset.locationItem,
      }, () => {
        row.remove();
        if (emptyHint) emptyHint.hidden = Boolean(rows?.querySelector('[data-location-item]'));
      });
    });
  }

  function initPlanningList(root) {
    const planningList = root.querySelector('[data-planning-list]');
    if (!planningList) return;
    const csrf = planningList.querySelector('input[name="_csrf"]')?.value || '';
    const taskTemplate = root.querySelector('[data-planning-task-template]');
    const deleteTemplate = root.querySelector('[data-planning-delete-template]');

    const stateOf = (element) => element.querySelector(':scope > [data-planning-state]')
      || element.querySelector('.planning-phase-head > [data-planning-state]');

    const updateTaskStatus = (row, status, label) => {
      row.className = `planning-task status-${status}`;
      const badge = row.querySelector('[data-planning-status-label]');
      if (badge) badge.textContent = label;
    };

    const saveTask = (row, fields) => saveFragment(
      '/brautpaar/planung/aufgabe',
      csrf,
      stateOf(row),
      { task_id: row.dataset.planningTask, ...fields },
      (data) => {
        if (!data.status) return;
        const select = row.querySelector('.planning-task-status select');
        const label = select?.selectedOptions[0]?.textContent || data.status;
        updateTaskStatus(row, data.status, label);
      },
    );

    const savePhase = (phase, title) => saveFragment(
      '/brautpaar/planung/abschnitt',
      csrf,
      stateOf(phase),
      { phase_id: phase.dataset.planningPhase, title },
      () => {
        const legend = phase.querySelector('[data-planning-phase-legend]');
        if (legend) legend.textContent = title;
      },
    );

    const trackField = (field) => {
      field.dataset.savedValue = field.value.trim();
      field.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') { event.preventDefault(); field.blur(); }
      });
    };
    planningList.querySelectorAll('.planning-task input, .planning-phase-title input').forEach(trackField);

    planningList.addEventListener('change', (event) => {
      const select = event.target.closest('.planning-task select');
      const row = select?.closest('[data-planning-task]');
      if (row) saveTask(row, { status: select.value });
    });

    planningList.addEventListener('focusout', (event) => {
      const field = event.target.closest('input[type="text"]');
      if (!field || field.dataset.savedValue === undefined) return;
      const value = field.value.trim();
      if (value === field.dataset.savedValue) return;

      const row = field.closest('[data-planning-task]');
      if (row) {
        if (field.closest('.planning-task-title') && value === '') return;
        field.dataset.savedValue = value;
        saveTask(row, field.closest('.planning-task-note') ? { note: value } : { title: value });
        return;
      }
      const phase = field.closest('[data-planning-phase]');
      if (!phase || !field.closest('.planning-phase-title') || value === '') return;
      field.dataset.savedValue = value;
      savePhase(phase, value);
    });

    // Neue Aufgaben ohne Neuladen anlegen; die Zeile kommt aus der Vorlage.
    const addTask = (phase) => {
      if (!phase || !taskTemplate) return;
      const input = phase.querySelector('.planning-add input');
      const title = input.value.trim();
      if (title === '') { input.focus(); return; }

      saveFragment('/brautpaar/planung/aufgabe/anlegen', csrf, stateOf(phase), {
        phase_id: phase.dataset.planningPhase,
        title,
      }, (data) => {
        const holder = document.createElement('div');
        holder.innerHTML = taskTemplate.innerHTML.replaceAll('__id__', String(data.id));
        const row = holder.firstElementChild;
        row.querySelector('.planning-task-title input').value = data.title;
        phase.querySelector('[data-planning-tasks]').append(row);
        row.querySelectorAll('input').forEach(trackField);

        if (deleteTemplate) {
          const forms = document.createElement('div');
          forms.innerHTML = deleteTemplate.innerHTML.replaceAll('__id__', String(data.id));
          document.body.append(forms.firstElementChild);
        }
        phase.querySelector('[data-planning-empty]').hidden = true;
        input.value = '';
        input.focus();
      });
    };

    planningList.addEventListener('click', (event) => {
      const button = event.target.closest('.planning-add button');
      if (!button) return;
      event.preventDefault();
      addTask(button.closest('[data-planning-phase]'));
    });

    planningList.addEventListener('keydown', (event) => {
      const input = event.target.closest('.planning-add input');
      if (!input || event.key !== 'Enter') return;
      event.preventDefault();
      addTask(input.closest('[data-planning-phase]'));
    });

    let draggedTask = null;
    let draggedTaskPointerId = null;
    let taskOrderBeforeDrag = '';
    let taskOrderTimer = null;
    const finishTaskDrag = () => {
      if (!draggedTask) return;
      const task = draggedTask;
      const phase = task.closest('[data-planning-phase]');
      const holder = task.closest('[data-planning-tasks]');
      task.classList.remove('is-dragging');
      draggedTask = null;
      draggedTaskPointerId = null;
      if (!phase || !holder) return;

      const taskIds = [...holder.querySelectorAll('[data-planning-task]')]
        .map((row) => row.dataset.planningTask)
        .filter(Boolean);
      if (taskIds.join(',') === taskOrderBeforeDrag) return;
      window.clearTimeout(taskOrderTimer);
      taskOrderTimer = window.setTimeout(() => {
        saveFragment('/brautpaar/planung/aufgaben-reihenfolge', csrf, stateOf(phase), {
          phase_id: phase.dataset.planningPhase,
          'task_ids[]': taskIds,
        });
      }, 400);
    };

    planningList.addEventListener('pointerdown', (event) => {
      if (event.button !== 0) return;
      const handle = event.target.closest('[data-planning-task-handle]');
      draggedTask = handle?.closest('[data-planning-task]') || null;
      if (!draggedTask) return;
      event.preventDefault();
      draggedTaskPointerId = event.pointerId;
      taskOrderBeforeDrag = [...draggedTask.parentElement.querySelectorAll('[data-planning-task]')]
        .map((row) => row.dataset.planningTask)
        .join(',');
      draggedTask.classList.add('is-dragging');
      handle.setPointerCapture?.(event.pointerId);
    });

    planningList.addEventListener('pointermove', (event) => {
      if (!draggedTask || event.pointerId !== draggedTaskPointerId) return;
      const target = document.elementFromPoint(event.clientX, event.clientY)?.closest('[data-planning-task]');
      const holder = draggedTask.closest('[data-planning-tasks]');
      if (!target || target === draggedTask || target.closest('[data-planning-tasks]') !== holder) return;
      const box = target.getBoundingClientRect();
      if (event.clientY > box.top + box.height / 2) target.after(draggedTask); else target.before(draggedTask);
    });

    planningList.addEventListener('pointerup', finishTaskDrag);
    planningList.addEventListener('pointercancel', finishTaskDrag);

    // Pfeiltasten und Ziehen loesen mehrere Ereignisse aus; nur die Endlage wird gesichert.
    let orderTimer = null;
    planningList.addEventListener('rows-reordered', (event) => {
      const ids = event.detail.rows
        .map((row) => row.dataset.planningPhase)
        .filter(Boolean);
      if (!ids.length) return;

      const state = stateOf(event.detail.rows[0]);
      window.clearTimeout(orderTimer);
      orderTimer = window.setTimeout(() => {
        saveFragment('/brautpaar/planung/reihenfolge', csrf, state, { 'phase_ids[]': ids });
      }, 400);
    });
  }

  function initTabs(root) {
    root.querySelectorAll('[data-tabs]').forEach((bar) => {
      const tabs = [...bar.querySelectorAll('[data-tab-target]')];
      const activate = (tab) => {
        tabs.forEach((other) => {
          const panel = document.getElementById(other.dataset.tabTarget);
          const active = other === tab;
          other.classList.toggle('is-active', active);
          other.setAttribute('aria-selected', String(active));
          if (panel) panel.hidden = !active;
        });
      };
      bar.addEventListener('click', (event) => {
        const tab = event.target.closest('[data-tab-target]');
        if (tab) activate(tab);
      });
      activate(tabs.find((tab) => tab.getAttribute('aria-selected') === 'true') || tabs[0]);
    });
  }

  function initWallStage(root) {
    const stage = root.querySelector('[data-wall-stage]');
    if (!stage) return;
    const slides = [...stage.querySelectorAll('[data-wall-slide]')];
    const position = stage.querySelector('[data-wall-position]');
    let current = 0;
    const show = (index) => {
      if (!slides.length) return;
      current = (index + slides.length) % slides.length;
      slides.forEach((slide, i) => slide.classList.toggle('is-active', i === current));
      if (position) position.textContent = `${current + 1} / ${slides.length}`;
    };
    stage.querySelector('[data-wall-prev]')?.addEventListener('click', () => show(current - 1));
    stage.querySelector('[data-wall-next]')?.addEventListener('click', () => show(current + 1));
    stage.querySelector('[data-fullscreen]')?.addEventListener('click', () => stage.requestFullscreen?.());
    document.addEventListener('keydown', (event) => {
      if (event.key === 'ArrowLeft') show(current - 1);
      if (event.key === 'ArrowRight' || event.key === ' ') show(current + 1);
    });
    show(0);
  }

  /** Öffnet und schliesst <dialog>-Popups (Escape und Klick auf den Hintergrund schliessen ebenfalls). */
  function initDialogs(root) {
    root.querySelectorAll('[data-dialog-open]').forEach((button) => {
      button.addEventListener('click', () => {
        const dialog = document.getElementById(button.dataset.dialogOpen);
        if (dialog && typeof dialog.showModal === 'function') dialog.showModal();
      });
    });
    root.querySelectorAll('dialog').forEach((dialog) => {
      dialog.addEventListener('click', (event) => {
        if (event.target === dialog || event.target.closest('[data-dialog-close]')) dialog.close();
      });
    });
  }

  /** Bindet alle Verhaltensweisen innerhalb von root; wird initial und nach jedem AJAX-Seitenwechsel aufgerufen. */
  function initMain(root) {
    initCountdown(root);
    initDialogs(root);
    initAttendanceToggle(root);
    initCharCounters(root);
    initCopyButtons(root);
    initRepeatables(root);
    initGeoLinks(root);
    initPackingList(root);
    initBudgetList(root);
    initMusicList(root);
    initWishMeters(root);
    initWishlistAdmin(root);
    initGuestChecklist(root);
    initAutosaveForms(root);
    initActionMenus(root);
    initLocationList(root);
    initPlanningList(root);
    initTabs(root);
    initWallStage(root);
  }

  /** Zeigt eine Rückmeldung an, wenn ein AJAX-Speichern ausserhalb einer Zeile fehlschlägt. */
  function showMainFlash(type, message) {
    const main = document.getElementById('main');
    if (!main) return;
    const el = document.createElement('div');
    el.className = `flash flash-${type}`;
    el.setAttribute('role', 'status');
    el.textContent = message;
    main.prepend(el);
    window.setTimeout(() => el.remove(), 6000);
  }

  /** Lädt eine Seite im Hintergrund und ersetzt nur den Hauptinhalt, damit Formulare ohne Neuladen speichern können. */
  async function navigateTo(targetUrl, { push = true } = {}) {
    const main = document.getElementById('main');
    if (!main) { window.location.assign(targetUrl); return; }
    let response;
    try {
      response = await fetch(targetUrl, { credentials: 'same-origin' });
    } catch (_) {
      window.location.assign(targetUrl);
      return;
    }
    const html = await response.text();
    const parsed = new DOMParser().parseFromString(html, 'text/html');
    const newMain = parsed.getElementById('main');
    // Wechselt der Bereich (Brautpaar/Gast), passen Kopfzeile und Navigation nicht mehr zusammen; dann ganz neu laden.
    if (!response.ok || !newMain || parsed.body.className !== document.body.className) {
      window.location.assign(targetUrl);
      return;
    }

    main.innerHTML = newMain.innerHTML;
    document.title = parsed.title;
    const currentPath = new URL(targetUrl, window.location.href).pathname;
    document.querySelectorAll('.admin-sidebar a[href]').forEach((link) => {
      const isCurrent = link.getAttribute('href') === currentPath;
      link.classList.toggle('is-current', isCurrent);
      if (isCurrent) link.setAttribute('aria-current', 'page'); else link.removeAttribute('aria-current');
    });
    if (push) window.history.pushState({ ajaxNav: true }, '', targetUrl);
    window.scrollTo({ top: 0, behavior: 'auto' });
    initMain(main);
  }

  window.addEventListener('popstate', (event) => {
    // Nur eigene AJAX-Sprünge ohne Neuladen behandeln; alles andere lädt regulär neu.
    if (event.state?.ajaxNav) {
      navigateTo(window.location.href, { push: false });
    } else {
      window.location.reload();
    }
  });

  /** Sendet Formulare im Brautpaar-Bereich per fetch; Erfolg lädt das Ziel nach, ohne die Seite neu zu laden. */
  if (document.body.classList.contains('admin-context')) {
    document.addEventListener('submit', (event) => {
      const form = event.target;
      if (!(form instanceof HTMLFormElement)) return;
      if (form.hasAttribute('data-no-ajax') || form.classList.contains('logout-form')) return;
      if (form.method.toLowerCase() !== 'post') return;
      if (form.hasAttribute('data-confirm') && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
        return;
      }
      event.preventDefault();

      const submitter = event.submitter instanceof HTMLElement ? event.submitter : null;
      const formData = new FormData(form, submitter || undefined);
      const buttons = submitter ? [submitter] : [...form.querySelectorAll('button[type="submit"], button:not([type])')];
      buttons.forEach((button) => { button.disabled = true; });

      fetch(form.action, {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'fetch' },
        credentials: 'same-origin',
      }).then(async (response) => {
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(data.error || 'Speichern fehlgeschlagen.');
        if (data.redirect) await navigateTo(data.redirect);
      }).catch((error) => {
        showMainFlash('error', error.message || 'Speichern fehlgeschlagen.');
      }).finally(() => {
        buttons.forEach((button) => { button.disabled = false; });
      });
    });
  }

  /** Speichert das Formular, in dem gerade gearbeitet wird, sonst das Hauptformular der Seite. */
  document.addEventListener('keydown', (event) => {
    if (event.key !== 's' || !(event.ctrlKey || event.metaKey) || event.altKey) return;

    const isSaveForm = (form) => form
      && !form.hidden
      && !form.classList.contains('logout-form')
      && (form.hasAttribute('data-autosave') || form.querySelector('button[type="submit"], button:not([type])'));

    const forms = [...document.querySelectorAll('#main form')].filter(isSaveForm);
    const active = document.activeElement;
    const form = forms.includes(active?.form) ? active.form
      : forms.find((candidate) => candidate.hasAttribute('data-save-form')) || forms[0];
    if (!form) return;

    event.preventDefault();
    if (form.requestSubmit) form.requestSubmit(); else form.submit();
  });

  /** Pfeil-Button: scrollt ca. 0.75 Seiten nach unten und verschwindet in den letzten 50 px der Seite. */
  function initScrollHint() {
    const hint = document.querySelector('[data-scroll-hint]');
    if (!hint) return;
    const update = () => {
      const scrollable = document.documentElement.scrollHeight - window.innerHeight;
      const remaining = scrollable - window.scrollY;
      // Eine Seite, die nur wegen der ein- oder ausfahrenden URL-Leiste minimal scrollt, bekommt keinen Pfeil.
      const hidden = remaining <= 50 || scrollable < 120;
      hint.hidden = false;
      hint.classList.toggle('is-hidden', hidden);
      hint.tabIndex = hidden ? -1 : 0;
      hint.setAttribute('aria-hidden', hidden ? 'true' : 'false');
    };
    hint.addEventListener('click', () => window.scrollBy({ top: window.innerHeight * 0.75, behavior: 'smooth' }));
    window.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    window.addEventListener('load', update);
    update();
  }

  /** Registriert den Service-Worker (Offline-Lesen, Web-Push) und blendet bei fehlender Verbindung einen Hinweis ein. */
  function initPwa() {
    const banner = document.querySelector('[data-offline-banner]');
    const update = () => {
      document.body.classList.toggle('is-offline', !navigator.onLine);
      if (banner) banner.hidden = navigator.onLine;
    };
    window.addEventListener('online', update);
    window.addEventListener('offline', update);
    update();

    // Absenden ist offline nicht möglich: lieber sofort sagen als eine Fehlerseite zeigen.
    document.addEventListener('submit', (event) => {
      if (navigator.onLine) return;
      event.preventDefault();
      if (banner) { banner.hidden = false; banner.scrollIntoView({ block: 'nearest' }); }
    }, true);

    if (!('serviceWorker' in navigator)) return;
    const version = document.querySelector('meta[name="asset-version"]')?.content || '';
    navigator.serviceWorker.register(`/sw.js?v=${encodeURIComponent(version)}`).catch(() => {});
  }

  /** «Als App speichern»: Install-Button (Chrome/Android), Anleitung für iOS Safari, Hinweis für andere Browser. */
  function initInstall() {
    const card = document.querySelector('[data-install]');
    if (!card) return;
    const standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    if (standalone) return;

    const button = card.querySelector('[data-install-button]');
    const ios = card.querySelector('[data-install-ios]');
    const other = card.querySelector('[data-install-other]');
    const isIos = /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const isAndroid = /Android/.test(navigator.userAgent);
    let deferred = null;

    // Die Karte erscheint nur, wenn sich die Seite wirklich als App speichern lässt: mit Install-Button (Chrome, Edge),
    // per Anleitung auf iOS oder im Menü von Android-Browsern. Desktop-Firefox und -Safari bekommen sie nicht.
    const show = () => {
      card.hidden = !(deferred || isIos || isAndroid);
      if (card.hidden) return;
      button.hidden = !deferred;
      ios.hidden = Boolean(deferred) || !isIos;
      other.hidden = Boolean(deferred) || isIos;
    };

    window.addEventListener('beforeinstallprompt', (event) => { event.preventDefault(); deferred = event; show(); });
    window.addEventListener('appinstalled', () => { deferred = null; card.hidden = true; });
    button.addEventListener('click', async () => {
      if (!deferred) return;
      deferred.prompt();
      await deferred.userChoice.catch(() => {});
      deferred = null;
      show();
    });
    show();
  }

  /** Web-Push: Opt-in pro Gerät (Gäste und Brautpaar), Tafelmajor-Option und Testmeldung. */
  function initPush() {
    const card = document.querySelector('[data-push]');
    if (!card) return;
    const toggle = card.querySelector('[data-push-toggle]');
    const note = card.querySelector('[data-push-note]');
    const rsvpOption = card.querySelector('[data-push-rsvp]');
    const rsvpBox = rsvpOption?.querySelector('input');
    const test = card.querySelector('[data-push-test]');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    const isIos = /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const supported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

    const say = (text) => { note.textContent = text; note.hidden = !text; };
    const post = async (url, fields) => {
      const response = await fetch(url, { method: 'POST', body: new URLSearchParams({ _csrf: csrf, ...fields }), headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' });
      const data = await response.json().catch(() => ({}));
      if (!response.ok) throw new Error(data.error || 'Das hat nicht geklappt.');
      return data;
    };
    const keyBytes = (value) => {
      const padded = value.replace(/-/g, '+').replace(/_/g, '/').padEnd(Math.ceil(value.length / 4) * 4, '=');
      return Uint8Array.from(atob(padded), (c) => c.charCodeAt(0));
    };

    if (!supported) {
      if (isIos && !standalone) {
        card.hidden = false;
        say('Auf dem iPhone zuerst als App speichern.');
      }
      return;
    }

    card.hidden = false;
    let subscription = null;

    const render = async () => {
      toggle.hidden = false;
      toggle.textContent = subscription ? 'Benachrichtigungen ausschalten' : 'Benachrichtigungen aktivieren';
      toggle.classList.toggle('button-secondary', Boolean(subscription));
      toggle.classList.toggle('button-primary', !subscription);
      if (test) test.hidden = !subscription;
      if (rsvpOption) {
        rsvpOption.hidden = !subscription;
        if (subscription) {
          const state = await post('/push/status', { endpoint: subscription.endpoint }).catch(() => ({}));
          rsvpBox.checked = Boolean(state.notify_rsvp);
        }
      }
      if (Notification.permission === 'denied') {
        say('Im Browser blockiert.');
        toggle.hidden = true;
      }
    };

    (async () => {
      const registration = await navigator.serviceWorker.ready;
      subscription = await registration.pushManager.getSubscription();
      if (subscription) {
        const state = await post('/push/status', { endpoint: subscription.endpoint }).catch(() => ({}));
        if (!state.subscribed) {
          // Das Gerät ist abonniert, der Server kennt es aber nicht (mehr): erneut anmelden.
          const json = subscription.toJSON();
          await post('/push/abonnieren', { endpoint: subscription.endpoint, p256dh: json.keys.p256dh, auth: json.keys.auth, notify_rsvp: '0' }).catch(() => {});
        }
      }
      await render();
    })().catch(() => { card.hidden = true; });

    toggle.addEventListener('click', async () => {
      toggle.disabled = true;
      say('');
      try {
        const registration = await navigator.serviceWorker.ready;
        if (subscription) {
          await post('/push/abbestellen', { endpoint: subscription.endpoint });
          await subscription.unsubscribe();
          subscription = null;
        } else {
          const permission = await Notification.requestPermission();
          if (permission !== 'granted') { say('Ohne Erlaubnis nicht möglich.'); return; }
          subscription = await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: keyBytes(card.dataset.pushKey) });
          const json = subscription.toJSON();
          await post('/push/abonnieren', { endpoint: subscription.endpoint, p256dh: json.keys.p256dh, auth: json.keys.auth, notify_rsvp: rsvpBox?.checked ? '1' : '0' });
        }
      } catch (error) {
        say(error.message || 'Das hat nicht geklappt.');
      } finally {
        toggle.disabled = false;
        await render();
      }
    });

    rsvpBox?.addEventListener('change', () => {
      if (subscription) post('/push/rsvp', { endpoint: subscription.endpoint, notify_rsvp: rsvpBox.checked ? '1' : '0' }).catch((error) => say(error.message));
    });

    test?.addEventListener('click', async () => {
      test.disabled = true;
      try {
        const result = await post('/push/test', {});
        say(result.sent > 0 ? `Testmeldung an ${result.sent} Gerät${result.sent === 1 ? '' : 'e'} gesendet.` : 'Nichts zugestellt.');
      } catch (error) { say(error.message); } finally { test.disabled = false; }
    });
  }

  /**
   * Abmelden: Push-Abonnement dieses Geräts mitschicken (der Server löscht es) und die zwischengespeicherten
   * Gästeseiten leeren, auch wenn die Seite nach einem harten Neuladen nicht vom Service-Worker gesteuert wird.
   */
  function initLogout() {
    document.addEventListener('submit', (event) => {
      const form = event.target;
      if (event.defaultPrevented || !(form instanceof HTMLFormElement) || !form.classList.contains('logout-form') || form.dataset.loggingOut) return;
      event.preventDefault();
      form.dataset.loggingOut = '1';
      const submit = () => HTMLFormElement.prototype.submit.call(form);
      const prepare = (async () => {
        if ('caches' in window) await caches.delete('pages').catch(() => {});
        if (!('serviceWorker' in navigator)) return;
        const registration = await navigator.serviceWorker.getRegistration();
        if (!registration) return;
        (registration.active || navigator.serviceWorker.controller)?.postMessage('clear-pages');
        const subscription = await registration.pushManager?.getSubscription();
        if (subscription) {
          const field = document.createElement('input');
          field.type = 'hidden';
          field.name = 'endpoint';
          field.value = subscription.endpoint;
          form.append(field);
          await subscription.unsubscribe().catch(() => {});
        }
      })().catch(() => {});
      // Abmelden darf nie hängen bleiben: spätestens nach zwei Sekunden absenden.
      Promise.race([prepare, new Promise((resolve) => setTimeout(resolve, 2000))]).then(submit);
    });
  }

  initLogout();
  initInstall();
  initPush();
  initPwa();
  initScrollHint();
  initMain(document);
})();
