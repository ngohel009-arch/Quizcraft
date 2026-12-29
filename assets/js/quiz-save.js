(() => {
  const form = document.getElementById('quizForm');
  if (!form) return;
  const status = document.getElementById('saveStatus');
  let saving = false, repeat = false, stopped = false;

  function answers() {
    const result = {};
    form.querySelectorAll('input[type=radio][name^="answers["]').forEach(input => {
      const match = input.name.match(/\[(\d+)\]/);
      if (!match) return;
      const key = match[1];
      if (!(key in result)) result[key] = null;
      if (input.checked) result[key] = input.value; // stable option_a..option_d ID
    });
    return result;
  }

  async function save() {
    if (stopped) return;
    if (saving) { repeat = true; return; }
    saving = true;
    if (status) status.textContent = 'Saving answers…';
    try {
      const tokenField = form.querySelector('input[name="csrf_token"]');
      const res = await fetch(form.dataset.saveUrl, {
        method: 'POST',
        headers: {'Content-Type':'application/json','Accept':'application/json'},
        body: JSON.stringify({
          csrf_token: tokenField ? tokenField.value : '',
          attempt_id: Number(form.dataset.attemptId),
          answers: answers()
        })
      });
      const data = await res.json();
      if (!res.ok || !data.success) throw new Error(data.message || 'Save failed');
      if (status) status.textContent = 'Saved at ' + new Date().toLocaleTimeString();
      if (data.result_id) {
        stopped = true;
        location.replace(form.dataset.resultUrl + '?id=' + data.result_id);
      }
    } catch (error) {
      if (status) status.textContent = 'Answers have not saved. Check your connection; retrying automatically.';
    } finally {
      saving = false;
      if (repeat) { repeat = false; save(); }
    }
  }

  window.qcSaveAnswers = save;
  form.addEventListener('change', save);
  form.addEventListener('submit', () => { stopped = true; });
  window.addEventListener('online', save);
  window.addEventListener('pagehide', () => {
    if (stopped) return;
    const tokenField = form.querySelector('input[name="csrf_token"]');
    const payload = JSON.stringify({
      csrf_token: tokenField ? tokenField.value : '',
      attempt_id: Number(form.dataset.attemptId),
      answers: answers()
    });
    try {
      fetch(form.dataset.saveUrl, {method:'POST',headers:{'Content-Type':'application/json'},body:payload,keepalive:true});
    } catch (e) {}
  });
  setInterval(save, 10000);
  // Preserve the existing selected-answer styling and immediately persist restored answers.
  form.querySelectorAll('input[type=radio]:checked').forEach(input => input.dispatchEvent(new Event('change',{bubbles:true})));
})();
