(() => {
  const form = document.getElementById('quizForm');
  if (!form) return;
  const requireScreenShare = form.dataset.requireScreenShare === '1';
  const gateEl = document.getElementById('qcScreenGate');
  const gateMsgEl = document.getElementById('qcScreenGateMsg');
  const gateBtn = document.getElementById('qcStartScreenShareBtn');
  const workspaceEl = document.getElementById('qcQuizWorkspace');
  const enableButton = document.getElementById('enableScreenCapture');
  const stopButton = document.getElementById('stopScreenCapture');
  const status = document.getElementById('screenCaptureStatus');
  const streamStatus = document.getElementById('screenCaptureState');
  const tokenField = form.querySelector('input[name="csrf_token"]');
  let stream = null;
  let video = null;
  let captureBusy = false;
  let submitBypass = false;
  let submitPending = false;
  const capturedQuestions = new Set();
  const captureUrl = form.dataset.screenshotUrl;
  const eventUrl = form.dataset.eventUrl;
  const attemptId = form.dataset.attemptId;

  function logScreenEvent(eventType) {
    if (!eventUrl || !attemptId) return;
    fetch(eventUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({
        csrf_token: tokenField ? tokenField.value : '',
        attempt_id: Number(attemptId),
        event_type: eventType,
        metadata: { signal: 'screen_share_monitor' }
      })
    }).catch(() => {});
  }

  function unlockWorkspace() {
    if (gateEl) gateEl.classList.add('d-none');
    if (workspaceEl) workspaceEl.classList.remove('d-none');
  }

  function lockWorkspace(msg) {
    if (!requireScreenShare) return;
    if (workspaceEl) workspaceEl.classList.add('d-none');
    if (gateEl) gateEl.classList.remove('d-none');
    if (gateMsgEl && msg) gateMsgEl.textContent = msg;
  }

  function setState(active, message) {
    if (streamStatus) streamStatus.textContent = message;
    if (enableButton) enableButton.classList.toggle('d-none', active);
    if (stopButton) stopButton.classList.toggle('d-none', !active || requireScreenShare);
    if (active) unlockWorkspace();
  }

  async function uploadFrame(stage) {
    if (!stream || !video || !captureUrl) return false;
    while (captureBusy) await new Promise(resolve => setTimeout(resolve, 50));
    const track = stream.getVideoTracks()[0];
    if (!track || track.readyState !== 'live' || video.videoWidth < 1 || video.videoHeight < 1) return false;
    captureBusy = true;
    try {
      const canvas = document.createElement('canvas');
      const maxWidth = 1600;
      const scale = Math.min(1, maxWidth / video.videoWidth);
      canvas.width = Math.max(1, Math.round(video.videoWidth * scale));
      canvas.height = Math.max(1, Math.round(video.videoHeight * scale));
      const context = canvas.getContext('2d', { alpha: false });
      context.drawImage(video, 0, 0, canvas.width, canvas.height);
      const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/png'));
      if (!blob) return false;
      const payload = new FormData();
      payload.append('attempt_id', attemptId);
      payload.append('stage', stage);
      payload.append('csrf_token', tokenField ? tokenField.value : '');
      payload.append('screenshot', blob, `quiz-${stage}.png`);
      const controller = new AbortController();
      const timeoutId = setTimeout(() => controller.abort(), 5000);
      let response;
      try {
        response = await fetch(captureUrl, { method: 'POST', body: payload, credentials: 'same-origin', signal: controller.signal });
      } finally {
        clearTimeout(timeoutId);
      }
      const result = await response.json();
      if (!response.ok || !result.success) throw new Error(result.message || 'Capture upload failed.');
      if (status) status.textContent = `Screenshot saved: ${stage} · ${new Date().toLocaleTimeString()}`;
      const ssCountEl = document.getElementById('qcScreenshotAttemptCount');
      if (ssCountEl) ssCountEl.textContent = String((parseInt(ssCountEl.textContent, 10) || 0) + 1);
      return true;
    } catch (error) {
      if (status) status.textContent = error.message || 'Screenshot could not be saved.';
      return false;
    } finally {
      captureBusy = false;
    }
  }

  async function enableCapture() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getDisplayMedia) {
      if (requireScreenShare) {
        lockWorkspace('Screen sharing is unavailable on this URL/browser. Open QuizCraft using http://localhost/quizcraft-final/ (or HTTPS) on Chrome/Edge/Firefox and try again.');
        if (status) status.textContent = 'Screen sharing is required, but unavailable on this origin.';
      } else if (status) {
        status.textContent = 'This browser does not support screen sharing. The quiz can continue normally.';
      }
      return;
    }
    window.__qcPermissionPromptActive = true;
    try {
      // Browser will display its own screen/window/tab picker. This is always user-initiated.
      stream = await navigator.mediaDevices.getDisplayMedia({ video: { frameRate: 2 }, audio: false });
      video = document.createElement('video');
      video.muted = true;
      video.playsInline = true;
      video.srcObject = stream;
      await video.play();
      setState(true, 'Screen sharing active');
      if (status) status.textContent = 'Screen sharing is active. Screenshots are saved at start, while answering, and on submission.';
      await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
      await uploadFrame('start');
      stream.getVideoTracks()[0].addEventListener('ended', () => {
        stream = null;
        video = null;
        setState(false, 'Screen sharing stopped');
        if (requireScreenShare && !submitBypass && !submitPending) {
          logScreenEvent('screen_share_stopped');
          lockWorkspace('Screen sharing was stopped! Please grant screen-sharing permission again to resume your quiz.');
        }
      }, { once: true });
    } catch (error) {
      stream = null;
      video = null;
      setState(false, 'Screen capture not enabled');
      if (requireScreenShare) {
        logScreenEvent('screen_share_denied');
        lockWorkspace('Screen-sharing permission was denied or cancelled. You must allow screen sharing to take this quiz.');
        if (status) status.textContent = 'Permission denied. Screen sharing is required to continue.';
      } else if (status) {
        status.textContent = 'Screen capture was cancelled or permission was denied. The quiz will continue without screenshots.';
      }
    } finally {
      setTimeout(() => { window.__qcPermissionPromptActive = false; }, 1200);
    }
  }

  function stopCapture() {
    if (stream) stream.getTracks().forEach(track => track.stop());
    stream = null;
    video = null;
    setState(false, 'Screen sharing stopped');
  }

  if (enableButton) enableButton.addEventListener('click', enableCapture);
  if (gateBtn) gateBtn.addEventListener('click', enableCapture);
  if (stopButton) stopButton.addEventListener('click', stopCapture);

  form.querySelectorAll('.qc-option input[type="radio"]').forEach(input => {
    input.addEventListener('change', async () => {
      const match = input.name.match(/^answers\[(\d+)\]$/);
      if (!match || !input.checked || capturedQuestions.has(match[1])) return;
      capturedQuestions.add(match[1]);
      await uploadFrame('attempt');
    });
  });

  form.addEventListener('submit', async event => {
    if (submitBypass) return;
    event.preventDefault();
    if (submitPending) return;
    submitPending = true;
    const submitter = event.submitter || null;
    await uploadFrame('submit'); // A denied/failed capture never blocks the quiz submission.
    stopCapture();
    submitBypass = true;
    if (typeof form.requestSubmit === 'function') {
      // requestSubmit replays the normal submit event chain (QuizCraft's autosave and timer handlers).
      if (submitter && !submitter.disabled) form.requestSubmit(submitter);
      else form.requestSubmit();
    } else {
      form.submit(); // Compatibility fallback for older browsers only.
    }
  });
  setState(false, 'Not enabled');
})();
