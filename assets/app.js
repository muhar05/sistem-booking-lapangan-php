(() => {
  'use strict';

  // 0. Render Lucide SVG icons
  if (window.lucide && typeof window.lucide.createIcons === 'function') {
    window.lucide.createIcons();
  }

  // 1. Mobile navigation drawer toggle
  const menuToggle = document.getElementById('menu-toggle');
  const drawer = document.getElementById('mobile-drawer');
  if (menuToggle && drawer) {
    menuToggle.addEventListener('click', () => {
      const open = drawer.classList.toggle('is-open');
      menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // 2. Show/Hide password toggle
  document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-toggle-password');
      const input = document.getElementById(targetId);
      if (!input) return;
      const showing = input.type === 'text';
      input.type = showing ? 'password' : 'text';
      btn.textContent = showing ? 'Tampilkan' : 'Sembunyikan';
      btn.setAttribute('aria-pressed', showing ? 'false' : 'true');
    });
  });

  // 3. Accessible native <dialog> confirmation for destructive forms
  const confirmDialog = document.getElementById('confirm-dialog');
  const confirmMessageEl = document.getElementById('confirm-dialog-message');
  let pendingForm = null;

  if (confirmDialog && typeof confirmDialog.showModal === 'function') {
    // Fallback light-dismiss for browsers without native closedby support (e.g. Safari)
    if (!('closedBy' in HTMLDialogElement.prototype)) {
      const isOutside = (e, dlg) => {
        const r = dlg.getBoundingClientRect();
        return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
      };
      let pressedOutside = false;
      confirmDialog.addEventListener('pointerdown', (e) => {
        pressedOutside = isOutside(e, confirmDialog);
      });
      confirmDialog.addEventListener('pointerup', (e) => {
        if (pressedOutside && isOutside(e, confirmDialog)) {
          confirmDialog.close();
        }
      });
    }

    confirmDialog.addEventListener('close', () => {
      const choice = confirmDialog.returnValue;
      confirmDialog.returnValue = '';
      if (choice === 'confirm' && pendingForm) {
        const formToSubmit = pendingForm;
        pendingForm = null;
        formToSubmit.dataset.confirmed = 'true';
        formToSubmit.requestSubmit ? formToSubmit.requestSubmit() : formToSubmit.submit();
      } else {
        pendingForm = null;
      }
    });

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
      form.addEventListener('submit', (event) => {
        if (form.dataset.confirmed === 'true') return;
        event.preventDefault();
        pendingForm = form;
        if (confirmMessageEl) {
          confirmMessageEl.textContent = form.getAttribute('data-confirm') || 'Yakin ingin menghapus data ini?';
        }
        confirmDialog.showModal();
      });
    });
  } else {
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
      form.addEventListener('submit', (event) => {
        const message = form.getAttribute('data-confirm') || 'Yakin ingin menghapus data ini?';
        if (!window.confirm(message)) {
          event.preventDefault();
        }
      });
    });
  }

  // 4. In-flight submit guard (keep submit enabled, disable only while submitting)
  document.querySelectorAll('form[method="post"]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (event.defaultPrevented) return;
      const submitBtn = form.querySelector('button[type="submit"]:not([disabled])');
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.dataset.originalText = submitBtn.textContent;
        submitBtn.textContent = 'Memproses...';
      }
    });
  });

  // 5. Synchronize aria-invalid & aria-describedby with :user-invalid
  const linkError = (el, shown) => {
    const errorId = el.dataset.error;
    if (!errorId) return;
    const ids = (el.getAttribute('aria-describedby') || '')
      .split(/\s+/)
      .filter((id) => id && id !== errorId);
    if (shown) ids.push(errorId);
    if (ids.length) el.setAttribute('aria-describedby', ids.join(' '));
    else el.removeAttribute('aria-describedby');
  };

  const supportsUserInvalid = typeof CSS !== 'undefined' && CSS.supports && CSS.supports('selector(:user-invalid)');
  const flagged = new WeakSet();
  const dirtyState = new WeakMap();

  const syncAria = (el) => {
    if (!el || !el.matches || !el.matches('input, select, textarea')) return;
    const invalid = supportsUserInvalid
      ? el.matches(':user-invalid')
      : el.classList.contains('user-invalid-fallback');

    if (invalid) {
      el.setAttribute('aria-invalid', 'true');
      linkError(el, true);
      flagged.add(el);
    } else if (flagged.has(el) || el.getAttribute('aria-invalid') !== 'true') {
      el.setAttribute('aria-invalid', 'false');
      linkError(el, false);
      flagged.delete(el);
    }
  };

  document.querySelectorAll('input, select, textarea').forEach((el) => {
    if (!el.hasAttribute('aria-invalid')) {
      el.setAttribute('aria-invalid', 'false');
    }
  });

  if (supportsUserInvalid) {
    document.addEventListener('blur', (e) => syncAria(e.target), true);
    document.addEventListener('input', (e) => {
      if (e.target.hasAttribute && e.target.hasAttribute('aria-invalid')) syncAria(e.target);
    });
    document.addEventListener('change', (e) => syncAria(e.target), true);
    document.addEventListener('invalid', (e) => syncAria(e.target), true);
  } else {
    const updateFallback = (input) => {
      const valid = input.validity.valid;
      input.classList.toggle('user-invalid-fallback', !valid);
      syncAria(input);
    };
    document.addEventListener('invalid', (e) => {
      if (!e.target.checkValidity) return;
      dirtyState.set(e.target, { interacted: true, blurred: true });
      updateFallback(e.target);
    }, true);
    document.addEventListener('input', (e) => {
      if (!e.target.checkValidity) return;
      const st = dirtyState.get(e.target) || { interacted: false, blurred: false };
      st.interacted = true;
      dirtyState.set(e.target, st);
      if (st.blurred) updateFallback(e.target);
    });
    document.addEventListener('blur', (e) => {
      if (!e.target.checkValidity) return;
      const st = dirtyState.get(e.target) || { interacted: false, blurred: false };
      st.blurred = true;
      dirtyState.set(e.target, st);
      if (st.interacted) updateFallback(e.target);
    }, true);
  }

  // 6. Auto-calculate booking duration & estimated total price
  const fieldSelect = document.getElementById('field_id');
  const startSelect = document.getElementById('start_time');
  const endSelect = document.getElementById('end_time');
  const pricePreview = document.getElementById('booking-price-preview');
  const durationPreview = document.getElementById('booking-duration-preview');

  if (fieldSelect && startSelect && endSelect && pricePreview && durationPreview) {
    const toMinutes = (hhmm) => {
      const parts = (hhmm || '').split(':');
      if (parts.length < 2) return 0;
      return parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10);
    };

    const recalc = () => {
      const opt = fieldSelect.options[fieldSelect.selectedIndex];
      const pricePerHour = opt ? parseInt(opt.dataset.price || '0', 10) : 0;
      const startMin = toMinutes(startSelect.value);
      const endMin = toMinutes(endSelect.value);

      if (pricePerHour > 0 && endMin > startMin) {
        const hours = (endMin - startMin) / 60;
        const total = Math.round(hours * pricePerHour);
        durationPreview.textContent = `${hours} jam`;
        pricePreview.textContent = 'Rp ' + total.toLocaleString('id-ID');
      } else {
        durationPreview.textContent = '-';
        pricePreview.textContent = 'Rp 0';
      }
    };

    fieldSelect.addEventListener('change', recalc);
    startSelect.addEventListener('change', recalc);
    endSelect.addEventListener('change', recalc);
    recalc();
  }

  // 7. Live booked slot availability viewer & quick-pick in booking form
  const slotContainer = document.getElementById('slot-availability');
  const slotGrid = document.getElementById('slot-grid');
  const bookingDateInput = document.getElementById('booking_date');

  if (slotContainer && slotGrid && fieldSelect && bookingDateInput && startSelect && endSelect) {
    const slotsUrl = slotContainer.dataset.slotsUrl || '';
    const excludeId = slotContainer.dataset.excludeId || '0';
    let currentBooked = [];

    const toHourInt = (hhmm) => parseInt((hhmm || '0').split(':')[0], 10);

    const isHourBooked = (hour) => currentBooked.some((b) => {
      const s = toHourInt(b.start);
      const e = toHourInt(b.end);
      return hour >= s && hour < e;
    });

    const renderSlots = () => {
      if (!fieldSelect.value || !bookingDateInput.value) {
        slotGrid.innerHTML = '<span class="muted" style="font-size:0.84rem;">Pilih lapangan dan tanggal untuk melihat slot jam yang tersedia.</span>';
        return;
      }

      const selStart = toHourInt(startSelect.value);
      const selEnd = toHourInt(endSelect.value);
      slotGrid.innerHTML = '';

      for (let h = 6; h <= 22; h++) {
        const label = String(h).padStart(2, '0') + ':00';
        const nextLabel = String(h + 1).padStart(2, '0') + ':00';
        const booked = isHourBooked(h);
        const selected = !booked && selEnd > selStart && h >= selStart && h < selEnd;

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'slot-pill' + (booked ? ' is-booked' : '') + (selected ? ' is-selected' : '');
        btn.disabled = booked;
        btn.textContent = label;
        btn.title = booked ? `${label} – ${nextLabel} sudah terisi` : `Pilih jam mulai ${label}`;

        if (!booked) {
          btn.addEventListener('click', () => {
            startSelect.value = label;
            endSelect.value = nextLabel;
            startSelect.dispatchEvent(new Event('change'));
            endSelect.dispatchEvent(new Event('change'));
            renderSlots();
          });
        }

        slotGrid.appendChild(btn);
      }
    };

    const loadSlots = async () => {
      if (!fieldSelect.value || !bookingDateInput.value || !slotsUrl) {
        currentBooked = [];
        renderSlots();
        return;
      }

      slotGrid.innerHTML = '<span class="muted" style="font-size:0.84rem;">Memuat jadwal tersedia...</span>';
      try {
        const params = new URLSearchParams({
          field_id: fieldSelect.value,
          date: bookingDateInput.value,
          exclude_id: excludeId,
        });
        const res = await fetch(`${slotsUrl}?${params.toString()}`, {
          headers: { 'Accept': 'application/json' },
        });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();
        currentBooked = Array.isArray(data.booked) ? data.booked : [];
      } catch (_) {
        currentBooked = [];
      }
      renderSlots();
    };

    fieldSelect.addEventListener('change', loadSlots);
    bookingDateInput.addEventListener('change', loadSlots);
    startSelect.addEventListener('change', renderSlots);
    endSelect.addEventListener('change', renderSlots);
    loadSlots();
  }

  // 8. Interactive Auth Venue Showcase (100% Vanilla JS + Live PHP DB Data)
  const showcase = document.getElementById('auth-showcase');
  if (showcase) {
    let slides = [];
    try {
      slides = JSON.parse(showcase.dataset.slides || '[]');
    } catch (_) {
      slides = [];
    }

    if (slides.length > 0) {
      const bgEl = document.getElementById('showcase-bg');
      const titleEl = document.getElementById('showcase-title');
      const descEl = document.getElementById('showcase-desc');
      const priceEl = document.getElementById('showcase-price');
      const counterEl = document.getElementById('showcase-counter');
      const progressBar = document.getElementById('showcase-progress-bar');
      const prevBtn = document.getElementById('showcase-prev');
      const nextBtn = document.getElementById('showcase-next');
      const pauseBtn = document.getElementById('showcase-pause');
      const pills = Array.from(showcase.querySelectorAll('[data-slide-index]'));

      const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      const DURATION = 5500;
      let index = 0;
      let userPaused = reducedMotion;
      let hoverOrFocusPaused = false;
      let timerId = null;

      // Preload slide images for crisp transitions
      slides.forEach((s) => {
        const img = new Image();
        img.src = s.image;
      });

      const updatePauseIcon = () => {
        if (!pauseBtn) return;
        const paused = userPaused;
        pauseBtn.setAttribute('aria-pressed', paused ? 'true' : 'false');
        pauseBtn.setAttribute('aria-label', paused ? 'Lanjutkan pergantian otomatis' : 'Jeda pergantian otomatis');
        pauseBtn.innerHTML = `<i data-lucide="${paused ? 'play' : 'pause'}" class="icon icon-sm" aria-hidden="true"></i>`;
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
          window.lucide.createIcons({ nodes: [pauseBtn] });
        }
      };

      const restartProgress = () => {
        if (!progressBar) return;
        progressBar.style.transition = 'none';
        progressBar.style.width = '0%';
        if (userPaused || hoverOrFocusPaused || slides.length <= 1) return;
        void progressBar.offsetWidth;
        progressBar.style.transition = `width ${DURATION}ms linear`;
        progressBar.style.width = '100%';
      };

      const showSlide = (nextIdx) => {
        index = (nextIdx + slides.length) % slides.length;
        const s = slides[index];

        if (bgEl) {
          bgEl.classList.add('is-fading');
          setTimeout(() => {
            bgEl.style.backgroundImage = `url('${s.image}')`;
            bgEl.classList.remove('is-fading');
          }, 140);
        }
        if (titleEl) titleEl.textContent = s.name;
        if (descEl) descEl.textContent = s.desc;
        if (priceEl) priceEl.textContent = s.price;
        if (counterEl) counterEl.textContent = `${index + 1} / ${slides.length}`;

        pills.forEach((pill, i) => {
          const active = i === index;
          pill.classList.toggle('is-active', active);
          pill.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        restartProgress();
      };

      const stopTimer = () => {
        if (timerId) {
          clearInterval(timerId);
          timerId = null;
        }
      };

      const startTimer = () => {
        stopTimer();
        if (userPaused || hoverOrFocusPaused || slides.length <= 1) return;
        restartProgress();
        timerId = setInterval(() => showSlide(index + 1), DURATION);
      };

      pills.forEach((pill) => {
        pill.addEventListener('click', () => {
          showSlide(parseInt(pill.dataset.slideIndex || '0', 10));
          startTimer();
        });
      });

      if (prevBtn) {
        prevBtn.addEventListener('click', () => {
          showSlide(index - 1);
          startTimer();
        });
      }

      if (nextBtn) {
        nextBtn.addEventListener('click', () => {
          showSlide(index + 1);
          startTimer();
        });
      }

      if (pauseBtn) {
        pauseBtn.addEventListener('click', () => {
          userPaused = !userPaused;
          updatePauseIcon();
          if (userPaused) {
            stopTimer();
            restartProgress();
          } else {
            startTimer();
          }
        });
      }

      showcase.addEventListener('mouseenter', () => {
        hoverOrFocusPaused = true;
        stopTimer();
        restartProgress();
      });

      showcase.addEventListener('mouseleave', () => {
        hoverOrFocusPaused = false;
        startTimer();
      });

      showcase.addEventListener('focusin', () => {
        hoverOrFocusPaused = true;
        stopTimer();
        restartProgress();
      });

      showcase.addEventListener('focusout', (e) => {
        if (!showcase.contains(e.relatedTarget)) {
          hoverOrFocusPaused = false;
          startTimer();
        }
      });

      updatePauseIcon();
      startTimer();
    }
  }
})();
