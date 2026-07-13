/* =========================================================
   ChoraleConnect — player.js
   Lecteur audio avancé pour l'apprentissage des pupitres :
   lecture/pause, barre de progression cliquable, contrôle de vitesse.
   Un seul audio actif à la fois (pause automatique des autres).
   ========================================================= */
(function () {
  const players = document.querySelectorAll('.cc-audio-player');
  if (!players.length) return;
  const storageKey = 'cc-audio-state';

  function readState() {
    try {
      return JSON.parse(localStorage.getItem(storageKey) || '{}');
    } catch (error) {
      return {};
    }
  }

  function writeState(nextState) {
    try {
      localStorage.setItem(storageKey, JSON.stringify(nextState));
    } catch (error) {
      // Ignore storage failures on private browsing or blocked storage.
    }
  }

  const persisted = readState();
  let activeAudio = null;

  function formatTime(sec) {
    if (!isFinite(sec)) return '0:00';
    const m = Math.floor(sec / 60);
    const s = Math.floor(sec % 60).toString().padStart(2, '0');
    return `${m}:${s}`;
  }

  players.forEach(wrap => {
    const audio = wrap.querySelector('.cc-audio-el');
    const playBtn = wrap.querySelector('.cc-play-toggle');
    const backBtn = wrap.querySelector('.cc-skip-back');
    const forwardBtn = wrap.querySelector('.cc-skip-forward');
    const progress = wrap.querySelector('.cc-audio-progress');
    const progressFill = wrap.querySelector('.cc-audio-progress-fill');
    const timeLabel = wrap.querySelector('.cc-time');
    const durationLabel = wrap.querySelector('.cc-duration');
    const speedSelect = wrap.querySelector('.cc-speed');
    const loopBtn = wrap.querySelector('.cc-loop-toggle');
    const volumeRange = wrap.querySelector('.cc-volume');
    const trackId = wrap.dataset.trackId || audio?.src || '';
    const initialDuration = durationLabel?.textContent || 'Chargement…';

    wrap.setAttribute('aria-busy', 'true');
    if (durationLabel) durationLabel.textContent = 'Chargement…';

    function updatePlayState(isPlaying) {
      playBtn.innerHTML = isPlaying ? '<i class="fa-solid fa-pause"></i>' : '<i class="fa-solid fa-play"></i>';
      wrap.dataset.playing = isPlaying ? '1' : '0';
    }

    function persistTrackState() {
      if (!trackId) return;
      const nextState = readState();
      nextState[trackId] = {
        currentTime: audio.currentTime || 0,
        playbackRate: audio.playbackRate || 1,
        volume: typeof audio.volume === 'number' ? audio.volume : 1,
        loop: !!audio.loop,
      };
      writeState(nextState);
    }

    const saved = persisted[trackId];
    if (saved) {
      if (Number.isFinite(saved.playbackRate)) {
        audio.playbackRate = saved.playbackRate;
        if (speedSelect) speedSelect.value = String(saved.playbackRate);
      }
      if (Number.isFinite(saved.volume)) {
        audio.volume = saved.volume;
        if (volumeRange) volumeRange.value = String(Math.round(saved.volume * 100));
      }
      if (saved.loop) {
        audio.loop = true;
        if (loopBtn) loopBtn.classList.add('is-active');
      }
      if (Number.isFinite(saved.currentTime)) {
        audio.addEventListener('loadedmetadata', () => {
          audio.currentTime = Math.min(saved.currentTime, audio.duration || saved.currentTime);
        }, { once: true });
      }
    }

    playBtn.addEventListener('click', () => {
      // Met en pause tous les autres lecteurs de la page
      document.querySelectorAll('.cc-audio-el').forEach(a => {
        if (a !== audio) {
          a.pause();
          const otherWrap = a.closest('.cc-audio-player');
          const otherPlay = otherWrap?.querySelector('.cc-play-toggle');
          if (otherPlay) otherPlay.innerHTML = '<i class="fa-solid fa-play"></i>';
          if (otherWrap) otherWrap.dataset.playing = '0';
        }
      });

      if (audio.paused) {
        audio.play().then(() => {
          activeAudio = audio;
          updatePlayState(true);
        }).catch(() => {});
      } else {
        audio.pause();
        updatePlayState(false);
      }
    });

    backBtn?.addEventListener('click', () => {
      audio.currentTime = Math.max(0, (audio.currentTime || 0) - 10);
      persistTrackState();
    });

    forwardBtn?.addEventListener('click', () => {
      audio.currentTime = Math.min(audio.duration || Infinity, (audio.currentTime || 0) + 10);
      persistTrackState();
    });

    loopBtn?.addEventListener('click', () => {
      audio.loop = !audio.loop;
      loopBtn.classList.toggle('is-active', audio.loop);
      persistTrackState();
    });

    audio.addEventListener('timeupdate', () => {
      const pct = (audio.currentTime / (audio.duration || 1)) * 100;
      progressFill.style.width = pct + '%';
      timeLabel.textContent = formatTime(audio.currentTime);
      persistTrackState();
    });

    audio.addEventListener('loadedmetadata', () => {
      durationLabel.textContent = formatTime(audio.duration);
      wrap.removeAttribute('aria-busy');
    });

    audio.addEventListener('error', () => {
      if (durationLabel) durationLabel.textContent = 'Indisponible';
      if (timeLabel) timeLabel.textContent = initialDuration;
      wrap.removeAttribute('aria-busy');
    });

    audio.addEventListener('play', () => {
      activeAudio = audio;
      updatePlayState(true);
      persistTrackState();
    });

    audio.addEventListener('pause', () => {
      if (activeAudio === audio) activeAudio = null;
      updatePlayState(false);
      persistTrackState();
    });

    audio.addEventListener('ended', () => {
      updatePlayState(false);
      progressFill.style.width = '0%';
      persistTrackState();
    });

    progress.addEventListener('click', (e) => {
      const rect = progress.getBoundingClientRect();
      const ratio = (e.clientX - rect.left) / rect.width;
      if (audio.duration) audio.currentTime = ratio * audio.duration;
    });

    speedSelect.addEventListener('change', () => {
      audio.playbackRate = parseFloat(speedSelect.value);
      persistTrackState();
    });

    volumeRange?.addEventListener('input', () => {
      audio.volume = Math.max(0, Math.min(1, parseInt(volumeRange.value, 10) / 100));
      persistTrackState();
    });
  });
})();
