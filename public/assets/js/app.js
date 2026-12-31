(() => {
  document.querySelectorAll('[data-confirm]').forEach(form => form.addEventListener('submit', event => {
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
  }));

  document.querySelectorAll('.search-strip').forEach(form => {
    const date = form.querySelector('input[name="date"]');
    if (!date) return;
    const today = new Date();
    const todayValue = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;
    date.min = todayValue;
    const submitDate = value => { date.value = value; form.requestSubmit(); };
    form.querySelector('[data-date-today]')?.addEventListener('click', () => submitDate(todayValue));
    form.querySelectorAll('[data-date-step]').forEach(button => button.addEventListener('click', () => {
      const current = new Date(`${date.value || todayValue}T12:00:00`);
      current.setDate(current.getDate() + Number(button.dataset.dateStep));
      const value = `${current.getFullYear()}-${String(current.getMonth() + 1).padStart(2, '0')}-${String(current.getDate()).padStart(2, '0')}`;
      if (value >= todayValue) submitDate(value);
    }));
  });

  const formatTimer = sec => `${String(Math.floor(sec / 60)).padStart(2, '0')}:${String(sec % 60).padStart(2, '0')}`;

  // Checkout sayfası gerçek kilit süresi geri sayımı (FR-28 / FR-29)
  const checkoutTimer = document.querySelector('[data-checkout-timer]');
  if (checkoutTimer) {
    const expiresMs = Date.parse(checkoutTimer.dataset.expiresAt || '');
    const serverMs = Date.parse(checkoutTimer.dataset.serverTime || '');
    const returnUrl = checkoutTimer.dataset.returnUrl || '/';
    const timerEl = checkoutTimer.querySelector('[data-timer]');
    if (!Number.isNaN(expiresMs)) {
      const offsetMs = Number.isNaN(serverMs) ? 0 : (serverMs - Date.now());
      const tickCheckout = () => {
        const remaining = Math.max(0, Math.floor((expiresMs - (Date.now() + offsetMs)) / 1000));
        if (timerEl) timerEl.textContent = formatTimer(remaining);
        if (remaining <= 0) {
          window.alert('Koltuk kilidinizin süresi doldu. Koltuk seçimi ekranına yönlendiriliyorsunuz.');
          window.location.href = returnUrl;
        }
      };
      tickCheckout();
      setInterval(tickCheckout, 1000);
    }
  }

  // Yönetici güzergâh oluşturucu (sıralama + etap ücreti + süre)
  const routeBuilder = document.querySelector('[data-route-builder]');
  if (routeBuilder) {
    const select = routeBuilder.querySelector('#routeCitySelect');
    const list = routeBuilder.querySelector('[data-route-stop-list]');
    const add = routeBuilder.querySelector('[data-add-stop]');
    const stops = [];

    const renderStops = () => {
      list.replaceChildren();
      stops.forEach((stop, index) => {
        const isLast = index === stops.length - 1;
        const row = document.createElement('li');
        row.className = 'route-stop-item flex-wrap';

        const label = document.createElement('span');
        label.textContent = `${index + 1}. ${stop.name}`;

        const hiddenCity = document.createElement('input');
        hiddenCity.type = 'hidden';
        hiddenCity.name = 'city_id[]';
        hiddenCity.value = stop.id;

        const offsetInput = document.createElement('input');
        offsetInput.type = 'number';
        offsetInput.min = '0';
        offsetInput.name = 'offset_minutes[]';
        offsetInput.className = 'form-control form-control-sm';
        offsetInput.style.width = '90px';
        offsetInput.placeholder = 'dk';
        offsetInput.title = 'Kalkıştan itibaren dakika';
        offsetInput.value = index === 0 ? '0' : String(stop.offset);
        if (index === 0) offsetInput.readOnly = true;
        offsetInput.addEventListener('input', () => { stop.offset = Number(offsetInput.value || 0); });

        let fareNode;
        if (!isLast) {
          const fareInput = document.createElement('input');
          fareInput.type = 'number';
          fareInput.min = '1';
          fareInput.step = '0.01';
          fareInput.name = 'segment_fare[]';
          fareInput.className = 'form-control form-control-sm';
          fareInput.style.width = '95px';
          fareInput.placeholder = 'Ücret ₺';
          fareInput.title = 'Sonraki durağa etap ücreti (₺)';
          fareInput.required = true;
          fareInput.value = String(stop.fare);
          fareInput.addEventListener('input', () => { stop.fare = fareInput.value; });
          fareNode = fareInput;
        } else {
          const fareHidden = document.createElement('input');
          fareHidden.type = 'hidden';
          fareHidden.name = 'segment_fare[]';
          fareHidden.value = '0';
          const badge = document.createElement('small');
          badge.className = 'text-secondary';
          badge.textContent = 'Varış';
          fareNode = document.createElement('span');
          fareNode.append(fareHidden, badge);
        }

        const controls = document.createElement('div');
        controls.className = 'd-flex gap-1';
        const up = document.createElement('button');
        up.type = 'button';
        up.className = 'btn btn-sm btn-outline-secondary';
        up.textContent = '↑';
        up.disabled = index === 0;
        up.addEventListener('click', () => {
          [stops[index - 1], stops[index]] = [stops[index], stops[index - 1]];
          renderStops();
        });
        const down = document.createElement('button');
        down.type = 'button';
        down.className = 'btn btn-sm btn-outline-secondary';
        down.textContent = '↓';
        down.disabled = isLast;
        down.addEventListener('click', () => {
          [stops[index + 1], stops[index]] = [stops[index], stops[index + 1]];
          renderStops();
        });
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'btn btn-sm btn-outline-danger';
        remove.textContent = '×';
        remove.addEventListener('click', () => {
          stops.splice(index, 1);
          renderStops();
        });
        controls.append(up, down, remove);

        row.append(label, hiddenCity, offsetInput, fareNode, controls);
        list.append(row);
      });
      if (!stops.length) {
        const empty = document.createElement('li');
        empty.className = 'text-secondary small';
        empty.textContent = 'En az iki durak ekleyin; süre (dk) ve etap ücretini (₺) girin.';
        list.append(empty);
      }
    };

    add.addEventListener('click', () => {
      if (!select.value || stops.some(s => s.id === select.value)) return;
      const option = [...select.options].find(item => item.value === select.value);
      const prevOffset = stops.length ? stops[stops.length - 1].offset : 0;
      stops.push({
        id: select.value,
        name: option ? option.textContent : select.value,
        offset: stops.length === 0 ? 0 : prevOffset + 240,
        fare: '300',
      });
      renderStops();
    });

    routeBuilder.addEventListener('submit', event => {
      if (stops.length < 2) {
        event.preventDefault();
        window.alert('Güzergâh için en az iki durak ekleyin.');
      }
    });
    renderStops();
  }

  // Koltuk haritası, gerçek sunucu geri sayımı, sayfa yenileme kurtarma ve etap güncelleme
  const page = document.querySelector('[data-seat-page]');
  if (!page) return;
  const tripId = page.dataset.tripId;
  const basePath = page.dataset.basePath || '';
  const map = page.querySelector('[data-seat-map]');
  const segment = document.querySelector('#segmentSelect');
  const message = document.querySelector('[data-seat-message]');
  const detailBox = document.querySelector('[data-seat-detail]');
  const link = document.querySelector('[data-checkout]');
  const countdown = document.querySelector('[data-countdown]');
  const timer = document.querySelector('[data-timer]');
  const fareEl = document.querySelector('[data-fare]');
  const segLabelEl = document.querySelector('[data-segment-label]');
  const fromCityEl = document.querySelector('[data-from-city]');
  const toCityEl = document.querySelector('[data-to-city]');
  const token = document.querySelector('meta[name="csrf-token"]').content;

  const selected = new Map();
  let serverOffsetMs = 0;
  let inFlight = false;

  segment.value = `${page.dataset.fromStop}:${page.dataset.toStop}`;
  const getSegment = () => (segment.value || '0:1').split(':').map(Number);

  const earliestExpiryMs = () => {
    let minMs = Infinity;
    for (const expIso of selected.values()) {
      const ms = Date.parse(expIso);
      if (!Number.isNaN(ms) && ms < minMs) minMs = ms;
    }
    return minMs === Infinity ? null : minMs;
  };

  const updateTimerDisplay = () => {
    const expMs = earliestExpiryMs();
    if (!selected.size || expMs === null) {
      countdown.hidden = true;
      return;
    }
    const remaining = Math.max(0, Math.floor((expMs - (Date.now() + serverOffsetMs)) / 1000));
    countdown.hidden = false;
    timer.textContent = formatTimer(remaining);
    if (remaining <= 0) {
      selected.clear();
      countdown.hidden = true;
      message.textContent = 'Koltuk kilidiniz sona erdi. Lütfen yeniden seçin.';
      updateSummary();
      refresh();
    }
  };

  const updateSummary = () => {
    const seats = [...selected.keys()].sort((a, b) => a - b);
    message.textContent = seats.length
      ? `Seçilen koltuklar: ${seats.join(', ')}`
      : 'Koltuk seçmek için boş bir koltuğa dokunun.';
    link.classList.toggle('disabled', seats.length === 0);
    if (seats.length) {
      const [from, to] = getSegment();
      link.href = `${basePath}/trips/${tripId}/checkout?seats=${seats.join(',')}&from_stop=${from}&to_stop=${to}`;
      updateTimerDisplay();
    } else {
      link.href = '#';
      countdown.hidden = true;
    }
  };

  const showSeatDetail = item => {
    if (!detailBox) return;
    if (item.occupied_segments && item.occupied_segments.length) {
      detailBox.textContent = `Koltuk ${item.number} ayrıntısı: Dolu etaplar → ${item.occupied_segments.join(', ')}. Diğer etaplarda müsait.`;
    } else if (item.status === 'locked') {
      detailBox.textContent = `Koltuk ${item.number} ayrıntısı: Başka bir yolcu tarafından geçici olarak kilitli.`;
    } else if (item.status === 'selected') {
      detailBox.textContent = `Koltuk ${item.number} ayrıntısı: Sizin tarafınızdan seçili ve geçici olarak kilitli.`;
    } else {
      detailBox.textContent = `Koltuk ${item.number} ayrıntısı: Tüm ara durak etaplarında müsait.`;
    }
  };

  const refresh = async () => {
    if (inFlight) return;
    inFlight = true;
    try {
      const [from, to] = getSegment();
      const response = await fetch(`${basePath}/api/trips/${tripId}/seats?from_stop=${from}&to_stop=${to}`, {
        headers: { Accept: 'application/json' },
        cache: 'no-store',
      });
      if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
      }
      const data = await response.json();
      const srvMs = Date.parse(data.server_time || '');
      if (!Number.isNaN(srvMs)) {
        serverOffsetMs = srvMs - Date.now();
      }

      // Ücret ve başlık bilgilerini seçili etaba göre senkronize et
      if (fareEl && data.fare_formatted) fareEl.textContent = data.fare_formatted;
      if (fromCityEl && data.from_city) fromCityEl.textContent = data.from_city;
      if (toCityEl && data.to_city) toCityEl.textContent = data.to_city;
      if (segLabelEl && data.from_city && data.to_city) segLabelEl.textContent = `${data.from_city} → ${data.to_city}`;

      // Sayfa yenileme sonrası dâhil sunucudaki kendi aktif kilitlerimizi geri yükle
      const serverSelected = new Map();
      for (const item of data.seats) {
        if (item.status === 'selected' && item.expires_at) {
          serverSelected.set(item.number, item.expires_at);
        }
      }
      selected.clear();
      for (const [num, exp] of serverSelected.entries()) {
        selected.set(num, exp);
      }

      map.replaceChildren();
      const perRow = map.dataset.layout === '2+1' ? 3 : 4;
      for (let start = 0; start < data.seats.length; start += perRow) {
        const row = document.createElement('div');
        row.className = 'seat-row';
        data.seats.slice(start, start + perRow).forEach((item, index) => {
          if (index === 2) {
            const aisle = document.createElement('span');
            aisle.className = 'seat-aisle';
            aisle.textContent = '·';
            row.append(aisle);
          }
          const button = document.createElement('button');
          button.type = 'button';
          button.className = 'seat';
          button.textContent = item.number;
          button.dataset.status = selected.has(item.number) ? 'selected' : item.status;
          if (item.status === 'occupied' && item.gender) button.dataset.gender = item.gender;
          const segInfo = item.occupied_segments?.length ? ` (Dolu: ${item.occupied_segments.join(', ')})` : '';
          button.title = `Koltuk ${item.number}${segInfo}`;
          button.setAttribute('aria-label', `Koltuk ${item.number}: ${button.dataset.status}${segInfo}`);
          if (item.status === 'occupied' || item.status === 'locked') button.disabled = true;
          if (selected.has(item.number)) button.disabled = false;
          button.addEventListener('mouseenter', () => showSeatDetail(item));
          button.addEventListener('focus', () => showSeatDetail(item));
          button.addEventListener('click', () => {
            showSeatDetail(item);
            toggle(item.number, button);
          });
          row.append(button);
        });
        map.append(row);
      }
      updateSummary();
    } finally {
      inFlight = false;
    }
  };

  const toggle = async (number, button) => {
    if (selected.has(number)) {
      selected.delete(number);
      const body = new FormData();
      body.set('_csrf', token);
      body.set('seat_number', number);
      await fetch(`${basePath}/api/trips/${tripId}/locks/release`, { method: 'POST', body });
      button.dataset.status = 'available';
      updateSummary();
      return;
    }
    if (selected.size >= 5) {
      message.textContent = 'Bir işlemde en fazla 5 koltuk seçebilirsiniz.';
      return;
    }
    const [from, to] = getSegment();
    const body = new FormData();
    body.set('_csrf', token);
    body.set('seat_number', number);
    body.set('from_stop', from);
    body.set('to_stop', to);
    const response = await fetch(`${basePath}/api/trips/${tripId}/locks`, {
      method: 'POST',
      body,
      headers: { Accept: 'application/json' },
    });
    const result = await response.json();
    if (!result.ok) {
      message.textContent = result.message;
      await refresh();
      return;
    }
    selected.set(number, result.expires_at);
    button.dataset.status = 'selected';
    updateSummary();
  };

  segment.addEventListener('change', async () => {
    const seats = [...selected.keys()];
    await Promise.all(seats.map(number => {
      const body = new FormData();
      body.set('_csrf', token);
      body.set('seat_number', number);
      return fetch(`${basePath}/api/trips/${tripId}/locks/release`, { method: 'POST', body });
    }));
    selected.clear();
    countdown.hidden = true;
    const [from, to] = getSegment();
    const nextUrl = `${window.location.pathname}?from_stop=${from}&to_stop=${to}`;
    window.history.replaceState(null, '', nextUrl);
    await refresh();
  });

  setInterval(updateTimerDisplay, 1000);
  // NFR-09: Koltuk durumu 1 saniyeden kısa aralıkla (900 ms) sunucudan senkronize edilir
  setInterval(() => {
    if (!document.hidden) {
      refresh().catch(() => {});
    }
  }, 900);

  refresh().catch(() => {
    message.textContent = 'Koltuk durumu yüklenemedi. Sayfayı yenileyin.';
  });
})();
