'use strict';

// Screens and animation only. The server picks every spin result and makes the code.
(() => {
  const base = document.querySelector('meta[name=base-path]').content;
  const csrf = document.querySelector('meta[name=csrf-token]').content;
  const $ = id => document.getElementById(id);
  const form = {};
  const TITLES = { student: 'School name', undergraduate: 'University name', worker: 'Workplace name' };
  const SEGMENTS = [20, 40, 60, 0, 80, 100];
  const COLOURS = ['#FF6A00', '#192633', '#ff8a33', '#4a5a6b', '#e85d00', '#20B879'];
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let game = null;
  let angle = 0;
  let spinning = false;

  // ----- device id and server calls -----------------------------------------
  const randomId = () => Array.from(crypto.getRandomValues(new Uint8Array(16)), b => b.toString(16).padStart(2, '0')).join('');
  let device = localStorage.getItem('tq_did') || '';

  // Screen, system and graphics details. Not a hardware id: browsers do not give one.
  const fingerprint = () => {
    let gpu = '';
    const gl = document.createElement('canvas').getContext('webgl');
    if (gl) {
      const info = gl.getExtension('WEBGL_debug_renderer_info');
      gpu = gl.getParameter(info ? info.UNMASKED_RENDERER_WEBGL : gl.RENDERER);
    }
    return [screen.width, screen.height, window.devicePixelRatio, screen.colorDepth, navigator.platform, navigator.hardwareConcurrency,
      navigator.deviceMemory, navigator.maxTouchPoints, Intl.DateTimeFormat().resolvedOptions().timeZone, navigator.language, gpu].join('|').slice(0, 200);
  };

  const api = async (path, data = {}) => {
    const response = await fetch(base + path, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
      body: JSON.stringify({ ...data, device, fingerprint: fingerprint() })
    });
    const reply = await response.json().catch(() => ({ ok: false, error: 'No answer from the server. Check your connection.' }));
    if (!reply.ok) throw new Error(reply.error);
    return reply;
  };

  const show = name => {
    document.querySelectorAll('[data-screen]').forEach(s => { s.hidden = s.dataset.screen !== name; });
    $('error').hidden = true;
    window.scrollTo(0, 0);
  };
  const fail = error => {
    $('error').textContent = error.message;
    $('error').hidden = false;
    window.scrollTo(0, 0);
  };
  const logo = shop => `${base}/assets/images/logos/${shop}.png`;
  const label = percent => (percent === 0 ? 'Try again' : percent === 100 ? '100% FREE' : percent + '%');

  // ----- wheel ----------------------------------------------------------------
  const SVG = 'http://www.w3.org/2000/svg';
  const node = (name, attrs, text) => {
    const n = document.createElementNS(SVG, name);
    Object.entries(attrs).forEach(([k, v]) => n.setAttribute(k, v));
    if (text) n.textContent = text;
    return n;
  };
  const drawWheel = () => {
    const rotor = node('g', { id: 'rotor' });
    const size = 360 / SEGMENTS.length;
    const point = (deg, r) => [r * Math.sin(deg * Math.PI / 180), -r * Math.cos(deg * Math.PI / 180)];
    SEGMENTS.forEach((percent, i) => {
      const [x1, y1] = point(i * size, 100);
      const [x2, y2] = point((i + 1) * size, 100);
      rotor.append(node('path', { d: `M0 0L${x1} ${y1}A100 100 0 0 1 ${x2} ${y2}Z`, fill: COLOURS[i], stroke: '#fff', 'stroke-width': 1 }));
      const g = node('g', { transform: `rotate(${(i + 0.5) * size})` });
      if (percent === 0) {
        g.append(node('text', { y: -70, class: 'seg small-seg' }, 'TRY'), node('text', { y: -58, class: 'seg small-seg' }, 'AGAIN'));
      } else {
        g.append(node('text', { y: -68, class: 'seg' }, percent + '%'));
        if (percent === 100) g.append(node('text', { y: -55, class: 'seg small-seg' }, 'FREE'));
      }
      rotor.append(g);
    });
    $('wheel').append(node('circle', { r: 104, fill: '#fff' }), rotor, node('circle', { r: 17, fill: '#101820', stroke: '#fff', 'stroke-width': 3 }));
  };

  // Turns the wheel so the given result stops under the pointer, ticking on each segment.
  const spinTo = percent => new Promise(resolve => {
    const size = 360 / SEGMENTS.length;
    const index = SEGMENTS.indexOf(percent);
    const jitter = (Math.random() - 0.5) * size * 0.7;
    const stop = (360 - (index + 0.5) * size + jitter + 360) % 360;
    const from = angle;
    const to = from + 360 * 6 + ((stop - from % 360) + 360) % 360;
    const duration = reduced ? 300 : 4500;
    const begin = performance.now();
    let last = Math.floor(from / size);
    const frame = now => {
      const t = Math.min(1, (now - begin) / duration);
      angle = from + (to - from) * (1 - Math.pow(1 - t, 4));
      $('rotor').setAttribute('transform', `rotate(${angle})`);
      const passed = Math.floor(angle / size);
      if (passed !== last) { last = passed; Sound.tick(); }
      if (t < 1) requestAnimationFrame(frame);
      else resolve();
    };
    requestAnimationFrame(frame);
  });

  const confetti = () => {
    if (reduced) return;
    const canvas = $('confetti');
    const c = canvas.getContext('2d');
    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;
    const bits = Array.from({ length: 140 }, () => ({
      x: Math.random() * canvas.width, y: -Math.random() * canvas.height, s: 4 + Math.random() * 7,
      v: 2 + Math.random() * 4, d: Math.random() * 2 - 1, c: COLOURS[Math.floor(Math.random() * 6)] || '#fff'
    }));
    const end = performance.now() + 4000;
    const frame = now => {
      c.clearRect(0, 0, canvas.width, canvas.height);
      if (now > end) return;
      bits.forEach(b => { b.y += b.v; b.x += b.d; c.fillStyle = b.c === '#192633' ? '#fff' : b.c; c.fillRect(b.x, b.y, b.s, b.s * 0.6); });
      requestAnimationFrame(frame);
    };
    requestAnimationFrame(frame);
  };

  // ----- screens ---------------------------------------------------------------
  const listSpins = () => {
    const total = game.spins.length + game.spins_left;
    $('spin-list').replaceChildren(...Array.from({ length: total }, (_, i) => {
      const li = document.createElement('li');
      li.textContent = i < game.spins.length ? label(game.spins[i]) : 'Spin ' + (i + 1);
      if (i < game.spins.length) li.className = game.spins[i] ? 'won' : 'lost';
      return li;
    }));
    $('spin').textContent = `SPIN (${game.spins_left} left)`;
    $('spin').disabled = game.spins_left < 1;
  };

  const showResult = () => {
    show('result');
    $('result-logo').src = logo(game.shop);
    $('result-logo').alt = game.shop_name;
    $('result-title').textContent = game.best ? 'Congratulations! You won' : 'Sorry, no prize this time';
    $('result-percent').textContent = game.best ? (game.best === 100 ? '100% FREE' : game.best + '% OFF') : '';
    $('result-code').textContent = game.code;
    $('result-code').hidden = $('copy').hidden = !game.code;
    $('result-help').textContent = game.code
      ? `Show this code to ${game.shop_name} before ${game.expires}.${game.phone ? ' Call ' + game.phone + '.' : ''} Take a screenshot to keep it.`
      : '';
    $('result-terms').textContent = game.code ? game.terms : '';
    $('again').hidden = !game.test;
  };

  const showWheel = () => {
    show('wheel');
    $('shop-logo').src = logo(game.shop);
    $('shop-logo').alt = game.shop_name;
    $('spin-message').textContent = '';
    listSpins();
  };

  const busy = async (button, work) => {
    button.disabled = true;
    try { await work(); } catch (error) { fail(error); } finally { button.disabled = false; }
  };

  document.querySelectorAll('[data-type]').forEach(b => b.addEventListener('click', () => {
    Sound.start();
    Sound.click();
    form.type = b.dataset.type;
    $('org-title').textContent = TITLES[form.type];
    show('org');
  }));

  $('org-form').addEventListener('submit', event => {
    event.preventDefault();
    Sound.click();
    form.organisation = event.target.organisation.value;
    show('details');
  });

  $('details-form').addEventListener('submit', event => {
    event.preventDefault();
    Sound.click();
    const f = event.target;
    Object.assign(form, { name: f.elements.name.value, mobile: f.mobile.value, email: f.email.value, consent: f.consent.checked ? '1' : '' });
    show('shop');
  });

  document.querySelectorAll('[data-shop]').forEach(b => b.addEventListener('click', () => {
    Sound.click();
    busy(b, async () => {
      const reply = await api('/api/register', { ...form, shop: b.dataset.shop });
      game = reply.game;
      showWheel();
    }).then(() => {
      // If something was wrong with the details, let the player correct them.
      if (!game) { const message = $('error').textContent; show('details'); fail(new Error(message)); }
    });
  }));

  $('spin').addEventListener('click', async () => {
    if (spinning) return;
    spinning = true;
    Sound.start();
    $('spin').disabled = true;
    $('spin-message').textContent = '';
    try {
      const reply = await api('/api/spin');
      Sound.spin();
      await spinTo(reply.game.percent);
      game = reply.game;
      listSpins();
      if (game.percent) { Sound.win(); confetti(); } else { Sound.lose(); }
      $('spin-message').textContent = game.percent ? `You landed on ${label(game.percent)}!` : 'Try again!';
      if (game.finished) {
        $('spin').disabled = true;
        setTimeout(() => { showResult(); if (game.code) { Sound.win(); confetti(); } }, 2200);
      }
    } catch (error) {
      fail(error);
      $('spin').disabled = false;
    }
    spinning = false;
  });

  $('again').addEventListener('click', async () => {
    try {
      await api('/api/again');
      window.location.reload();
    } catch (error) {
      fail(error);
    }
  });

  $('copy').addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(game.code);
      $('copy').textContent = 'Copied ✓';
    } catch (error) {
      $('copy').textContent = 'Press and hold the code to copy it';
    }
  });

  const soundIcon = () => {
    $('sound').textContent = Sound.muted ? '🔇' : '🔊';
    $('sound').setAttribute('aria-pressed', String(!Sound.muted));
    $('sound').setAttribute('aria-label', Sound.muted ? 'Turn sound on' : 'Turn sound off');
  };
  $('sound').addEventListener('click', () => { Sound.start(); Sound.toggle(); soundIcon(); });
  document.addEventListener('pointerdown', () => Sound.start(), { once: true });

  drawWheel();
  soundIcon();
  (async () => {
    try {
      const reply = await api('/api/state');
      device = device || reply.device || randomId();
      localStorage.setItem('tq_did', device);
      if (reply.step === 'wheel') {
        game = reply.game;
        if (game.finished) showResult(); else showWheel();
        return;
      }
      if (reply.step === 'closed') {
        $('closed-message').textContent = reply.message;
        show('closed');
      } else {
        show('who');
      }
    } catch (error) {
      show('loading');
      fail(error);
    }
  })();
})();
