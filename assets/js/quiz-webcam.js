(() => {
  const form = document.getElementById('quizForm');
  if (!form || form.dataset.webcamEnabled !== '1') return;

  const video = document.getElementById('webcamPreview');
  const statusEl = document.getElementById('webcamStatus');
  const btn = document.getElementById('enableWebcamBtn');
  const attemptId = form.dataset.attemptId || '';
  const saveUrl = form.dataset.screenshotUrl || '';
  const eventUrl = form.dataset.eventUrl || '';
  const csrfInput = form.querySelector('input[name="csrf_token"]');
  const csrfToken = csrfInput ? csrfInput.value : '';

  let stream = null;
  let periodicId = null;
  let motionTimerId = null;
  let startSent = false;
  let prevGray = null;
  let consecutiveMotionHits = 0;
  let lastMotionCaptureAt = 0;
  let motionCount = 0;

  // Offscreen 80x60 canvas for lightweight frame-to-frame motion detection
  const motionCanvas = document.createElement('canvas');
  motionCanvas.width = 80;
  motionCanvas.height = 60;
  const motionCtx = motionCanvas.getContext('2d', { willReadFrequently: true });

  const setStatus = (text, cls = 'text-muted') => {
    if (!statusEl) return;
    statusEl.textContent = text;
    statusEl.className = 'small ' + cls;
  };

  const logWebcamEvent = (eventType) => {
    if (!eventUrl || !attemptId) return;
    fetch(eventUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
      body: JSON.stringify({
        attempt_id: attemptId,
        event_type: eventType,
        csrf_token: csrfToken,
        metadata: { signal: 'webcam_monitor' }
      })
    }).catch(() => {});
  };

  const captureSnapshot = (stage, reasonLabel) => {
    if (!stream || !video || !video.videoWidth || !saveUrl) return;
    const canvas = document.createElement('canvas');
    canvas.width = 320;
    canvas.height = Math.round((video.videoHeight / video.videoWidth) * 320) || 240;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
    canvas.toBlob((blob) => {
      if (!blob) return;
      const fd = new FormData();
      fd.append('csrf_token', csrfToken);
      fd.append('attempt_id', attemptId);
      fd.append('stage', stage);
      fd.append('screenshot', blob, 'webcam_' + stage + '.png');
      fetch(saveUrl, { method: 'POST', body: fd })
        .then(r => r.json().catch(() => null))
        .then(res => {
          if (res && res.success) {
            const ssEl = document.getElementById('qcScreenshotAttemptCount');
            if (ssEl) ssEl.textContent = String((parseInt(ssEl.textContent, 10) || 0) + 1);
            if (reasonLabel) {
              setStatus(reasonLabel, 'text-warning fw-semibold');
            }
          }
        })
        .catch(() => {});
    }, 'image/png');
  };

  const sampleMotion = () => {
    if (!stream || !video || !video.videoWidth || !motionCtx) return;
    motionCtx.drawImage(video, 0, 0, 80, 60);
    const data = motionCtx.getImageData(0, 0, 80, 60).data;
    const totalPixels = 80 * 60;
    const currGray = new Uint8Array(totalPixels);

    for (let i = 0, p = 0; i < data.length; i += 4, p++) {
      // Fast luminance approximation
      currGray[p] = (data[i] * 3 + data[i + 1] * 6 + data[i + 2]) / 10;
    }

    if (prevGray) {
      let changed = 0;
      for (let p = 0; p < totalPixels; p++) {
        if (Math.abs(currGray[p] - prevGray[p]) > 28) {
          changed++;
        }
      }
      const changedPct = (changed / totalPixels) * 100;
      const now = Date.now();

      // Trigger on strong spike (>22%) or sustained movement (>12% for 2 consecutive checks)
      if (changedPct > 22 || (changedPct > 12 && ++consecutiveMotionHits >= 2)) {
        if (now - lastMotionCaptureAt > 12000) {
          lastMotionCaptureAt = now;
          consecutiveMotionHits = 0;
          motionCount++;
          captureSnapshot('attempt', `Motion detected (${motionCount}) · Auto photo captured at ${new Date().toLocaleTimeString()}`);
          logWebcamEvent('webcam_motion');
        }
      } else if (changedPct <= 12) {
        consecutiveMotionHits = 0;
      }
    }
    prevGray = currGray;
  };

  const stopTimers = () => {
    if (periodicId) { clearInterval(periodicId); periodicId = null; }
    if (motionTimerId) { clearInterval(motionTimerId); motionTimerId = null; }
    prevGray = null;
  };

  const startWebcam = async () => {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      setStatus('Webcam API unavailable (requires HTTPS or localhost).', 'text-warning');
      logWebcamEvent('webcam_denied');
      return;
    }
    window.__qcPermissionPromptActive = true;
    try {
      stream = await navigator.mediaDevices.getUserMedia({
        video: { width: { ideal: 320 }, height: { ideal: 240 }, facingMode: 'user' },
        audio: false
      });
      if (video) {
        video.srcObject = stream;
        video.classList.remove('d-none');
      }
      if (btn) btn.classList.add('d-none');
      setStatus('Camera active · Motion detection & auto photo capture enabled', 'text-success fw-semibold');

      const track = stream.getVideoTracks()[0];
      if (track) {
        track.addEventListener('ended', () => {
          setStatus('Camera disconnected!', 'text-danger fw-semibold');
          if (btn) btn.classList.remove('d-none');
          logWebcamEvent('webcam_stopped');
          stopTimers();
        });
      }

      setTimeout(() => {
        if (!startSent) {
          startSent = true;
          captureSnapshot('start');
        }
      }, 1200);

      if (!periodicId) {
        periodicId = setInterval(() => captureSnapshot('attempt'), 45000);
      }
      if (!motionTimerId) {
        motionTimerId = setInterval(sampleMotion, 1500);
      }
    } catch (err) {
      setStatus('Camera permission denied or unavailable.', 'text-danger fw-semibold');
      if (btn) btn.classList.remove('d-none');
      logWebcamEvent('webcam_denied');
    } finally {
      setTimeout(() => { window.__qcPermissionPromptActive = false; }, 1200);
    }
  };

  if (btn) btn.addEventListener('click', startWebcam);
  form.addEventListener('submit', () => {
    captureSnapshot('submit');
    stopTimers();
  });

  startWebcam();
})();
