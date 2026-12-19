'use strict';

// Music and effects are generated with the Web Audio API: no sound files to download or licence.
window.Sound = (() => {
  let ctx = null;
  let master = null;
  let music = null;
  let timer = null;
  let step = 0;
  let next = 0;
  let muted = localStorage.getItem('tq_muted') === '1';

  const tone = (freq, at, length, type, volume, out) => {
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.type = type;
    osc.frequency.value = freq;
    gain.gain.setValueAtTime(0.0001, at);
    gain.gain.exponentialRampToValueAtTime(volume, at + 0.01);
    gain.gain.exponentialRampToValueAtTime(0.0001, at + length);
    osc.connect(gain).connect(out || master);
    osc.start(at);
    osc.stop(at + length + 0.05);
  };

  // A light four-chord loop: bass on the beat, arpeggio on top.
  const CHORDS = [[220, 262, 330], [175, 220, 262], [262, 330, 392], [196, 247, 294]];
  const BEAT = 0.16;
  const schedule = () => {
    while (next < ctx.currentTime + 0.3) {
      const chord = CHORDS[Math.floor(step / 16) % CHORDS.length];
      if (step % 8 === 0) tone(chord[0] / 2, next, BEAT * 6, 'triangle', 0.5, music);
      tone(chord[step % 3] * (step % 16 < 8 ? 2 : 4), next, BEAT * 0.9, 'square', 0.08, music);
      step += 1;
      next += BEAT;
    }
  };

  // Browsers only allow sound after the visitor touches the page.
  const start = () => {
    if (!ctx) {
      const Audio = window.AudioContext || window.webkitAudioContext;
      if (!Audio) return;
      ctx = new Audio();
      master = ctx.createGain();
      master.gain.value = muted ? 0 : 0.6;
      master.connect(ctx.destination);
      music = ctx.createGain();
      music.gain.value = 0.25;
      music.connect(master);
      next = ctx.currentTime + 0.05;
      timer = setInterval(schedule, 100);
    }
    if (ctx.state === 'suspended') ctx.resume();
  };

  const play = notes => {
    if (!ctx) return;
    notes.forEach(([freq, delay, length, type = 'triangle', volume = 0.4]) => tone(freq, ctx.currentTime + delay, length, type, volume));
  };

  document.addEventListener('visibilitychange', () => {
    if (ctx) document.hidden ? ctx.suspend() : ctx.resume();
  });

  return {
    start,
    get muted() { return muted; },
    toggle() {
      muted = !muted;
      localStorage.setItem('tq_muted', muted ? '1' : '0');
      if (master) master.gain.value = muted ? 0 : 0.6;
      return muted;
    },
    click: () => play([[660, 0, 0.08, 'square', 0.15]]),
    tick: () => play([[1200, 0, 0.03, 'square', 0.12]]),
    spin: () => play([[180, 0, 0.25, 'sawtooth', 0.2], [360, 0.08, 0.25, 'sawtooth', 0.15]]),
    win: () => play([[523, 0, 0.18], [659, 0.14, 0.18], [784, 0.28, 0.18], [1047, 0.42, 0.6, 'triangle', 0.6]]),
    lose: () => play([[300, 0, 0.2, 'sawtooth', 0.2], [220, 0.18, 0.4, 'sawtooth', 0.2]])
  };
})();
