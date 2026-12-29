(() => {
'use strict';
for (const form of document.querySelectorAll('.ql-form')) {
  form.addEventListener('submit', () => {
    const b = form.querySelector('button[type=submit]');
    if (b) { b.disabled = true; b.textContent = 'Saving…'; }
  });
}

const box = document.querySelector('[data-practice],[data-live]');
if (!box) return;

const live = box.hasAttribute('data-live');
const staff = box.dataset.staff === '1';
const id = Number(box.dataset.live || box.dataset.practice);
const api = box.dataset.api;

const content = document.getElementById('practice-content');
const progress = document.getElementById('practice-progress');
const message = document.getElementById('practice-message');
const timerPill = document.getElementById('live-timer-pill');
const timerBarWrap = document.getElementById('live-timer-bar-wrap');
const timerBar = document.getElementById('live-timer-bar');
const headerMemberCount = document.getElementById('headerMemberCount');
const roomStateBadge = document.getElementById('roomStateBadge');
const ctrlPrimaryBtn = document.getElementById('ctrlPrimaryBtn');
const ctrlActionInput = document.getElementById('ctrlActionInput');
const ctrlExpectedIndex = document.getElementById('ctrlExpectedIndex');
const teacherControlHint = document.getElementById('teacherControlHint');

let state = null;
let busy = false;
let lastKey = '';
let serverOffset = 0;

const element = (tag, text, cls) => {
  const e = document.createElement(tag);
  if (text !== undefined) e.textContent = text;
  if (cls) e.className = cls;
  return e;
};

async function request(payload, post = false) {
  const response = await fetch(
    post ? api : api + '?' + new URLSearchParams(payload),
    post
      ? { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(payload) }
      : { headers: { Accept: 'application/json' } }
  );
  let json;
  try {
    json = await response.json();
  } catch (e) {
    throw new Error('Session unavailable. Sign in again, then reopen this page.');
  }
  if (!response.ok || !json.success) {
    throw new Error(json.message || 'Unable to save. Retry.');
  }
  return json.data;
}

function syncHeaderAndControls(next, remaining) {
  if (headerMemberCount && live) {
    headerMemberCount.textContent = String(next.members || 0);
  }
  if (roomStateBadge && live) {
    roomStateBadge.className = 'badge text-uppercase px-2 py-1 ' + (
      next.state === 'active' ? 'bg-success' :
      next.state === 'waiting' ? 'bg-warning text-dark' :
      'bg-secondary'
    );
    roomStateBadge.textContent = next.state === 'active' ? 'Live Now' : (next.state === 'waiting' ? 'Waiting' : 'Closed');
  }
  if (live && staff && ctrlPrimaryBtn && ctrlActionInput && ctrlExpectedIndex) {
    ctrlExpectedIndex.value = String(next.index || 0);
    if (next.state === 'waiting') {
      ctrlActionInput.value = 'start';
      ctrlPrimaryBtn.disabled = false;
      ctrlPrimaryBtn.innerHTML = '<i class="bi bi-play-fill me-1"></i>Start First Question';
      if (teacherControlHint) teacherControlHint.textContent = `${next.members || 0} student(s) ready. Click Start when ready.`;
    } else if (next.state === 'active') {
      ctrlActionInput.value = 'next';
      const isLast = (next.index + 1) >= next.count;
      const canAdvance = (remaining !== null && remaining <= 0) || !!next.all_answered;
      ctrlPrimaryBtn.disabled = !canAdvance;
      ctrlPrimaryBtn.innerHTML = isLast
        ? '<i class="bi bi-flag-fill me-1"></i>Finish Classroom'
        : '<i class="bi bi-skip-forward-fill me-1"></i>Next Question';
      if (teacherControlHint) {
        if (next.all_answered) {
          teacherControlHint.textContent = 'All students answered! You can advance now.';
        } else if (remaining !== null && remaining <= 0) {
          teacherControlHint.textContent = 'Time is up! Click to advance.';
        } else {
          teacherControlHint.textContent = `${next.answered_count || 0} / ${next.members || 0} answered. Wait for timer or all responses.`;
        }
      }
    } else {
      const card = document.getElementById('teacherControlsCard');
      if (card) card.classList.add('d-none');
    }
  }
}

function renderTeacherInsights(next) {
  const host = document.getElementById('live-teacher-insights');
  if (!host || !live || !staff) return;
  host.replaceChildren();

  const pend = next.pending_requests || [];
  if (pend.length) {
    const alertBox = element(
      'div',
      `Pending join request(s): ${pend.map(p => p.name + (p.class ? ' (' + p.class + ')' : '')).join(', ')}. `,
      'alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2'
    );
    const refBtn = element('button', 'Review & Approve', 'btn btn-sm btn-warning text-dark fw-bold');
    refBtn.type = 'button';
    refBtn.onclick = () => location.reload();
    alertBox.append(refBtn);
    host.append(alertBox);
  }

  const joined = next.joined_students || [];
  const head = element('div', undefined, 'qc-qstudio-card-head');
  const title = element('h5', undefined, 'qc-qstudio-card-title');
  const icon = element('span', undefined, 'qc-qstudio-card-icon is-teal');
  icon.innerHTML = '<i class="bi bi-people-fill"></i>';
  title.append(icon, document.createTextNode(`Joined Students (${joined.length})`));
  head.append(title);
  host.append(head);

  if (!joined.length) {
    host.append(element('p', 'No students have joined yet. Share the join code above.', 'text-muted small mb-0'));
  } else {
    const grid = element('div', undefined, 'row g-2 mb-3');
    for (const s of joined) {
      const col = element('div', undefined, 'col-12 col-sm-6 col-xl-4');
      const card = element('div', undefined, 'p-2 px-3 rounded-3 bg-surface-2 border');
      card.append(element('div', s.name, 'fw-semibold small'));
      card.append(element('div', `${s.class || 'Student'}${s.email ? ' · ' + s.email : ''}`, 'text-muted small text-truncate'));
      col.append(card);
      grid.append(col);
    }
    host.append(grid);
  }

  if (next.state === 'active') {
    const responses = next.question_responses || [];
    const answeredCount = responses.filter(r => r.choice !== null).length;
    const pct = responses.length ? Math.round((answeredCount / responses.length) * 100) : 0;

    const rHead = element('div', undefined, 'd-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 mb-2');
    rHead.append(element('h6', `Live Responses · Question ${next.index + 1}`, 'fw-bold mb-0'));
    rHead.append(element('span', `${answeredCount} / ${responses.length} answered (${pct}%)`, 'badge bg-primary-subtle text-primary'));
    host.append(rHead);

    const pWrap = element('div', undefined, 'progress mb-3');
    pWrap.style.height = '7px';
    const pBar = element('div', undefined, 'progress-bar bg-success');
    pBar.style.width = `${pct}%`;
    pWrap.append(pBar);
    host.append(pWrap);

    if (!responses.length) {
      host.append(element('p', 'Waiting for students to join this classroom.', 'text-muted small mb-0'));
    } else {
      const rGrid = element('div', undefined, 'd-flex flex-column gap-2');
      for (const r of responses) {
        const row = element('div', undefined, 'p-2 px-3 rounded-3 bg-surface-2 border d-flex flex-wrap justify-content-between align-items-center gap-2');
        const left = element('div');
        left.append(element('span', r.name, 'fw-semibold small me-2'));
        left.append(element('span', r.choice ? `Option ${r.choice}` : 'Waiting…', 'small text-muted'));
        const badge = r.choice
          ? element('span', Number(r.is_correct) === 1 ? 'Correct' : 'Wrong', Number(r.is_correct) === 1 ? 'badge bg-success' : 'badge bg-danger')
          : element('span', 'Pending', 'badge bg-secondary');
        row.append(left, badge);
        rGrid.append(row);
      }
      host.append(rGrid);
    }
  }
}

function render(next) {
  state = next;
  if (next.server_time) serverOffset = next.server_time - Date.now();
  const remNow = next.deadline ? Math.max(0, Math.ceil((next.deadline - Date.now() - serverOffset) / 1000)) : null;
  syncHeaderAndControls(next, remNow);

  const key = JSON.stringify([next.state, next.question?.id, next.answered, next.score, next.total, next.scores, next.joined_students, next.question_responses, next.pending_requests]);
  if (key === lastKey) return;
  lastKey = key;

  renderTeacherInsights(next);
  content.replaceChildren();

  if (next.state === 'waiting') {
    const wrap = element('div', undefined, 'text-center py-4');
    const ic = element('div', undefined, 'qc-qstudio-kpi-icon is-amber mx-auto mb-3');
    ic.style.width = '64px'; ic.style.height = '64px'; ic.style.fontSize = '1.8rem';
    ic.innerHTML = '<i class="bi bi-hourglass-split"></i>';
    wrap.append(ic);
    wrap.append(element('h4', staff ? 'Waiting for students to join' : 'Waiting for your teacher to start', 'fw-bold mb-2'));
    wrap.append(element(
      'p',
      staff
        ? 'Share the 6-character join code above. Once students join, click "Start First Question" below.'
        : 'Keep this screen open — the first question will appear automatically when your teacher starts!',
      'text-muted mb-0'
    ));
    content.append(wrap);
    return;
  }

  if (next.state === 'expired') {
    content.append(element('h4', 'Practice time has expired', 'fw-bold mb-2'));
    content.append(element('p', 'Start a new daily practice tomorrow.', 'text-muted'));
    return;
  }

  if (next.state === 'completed' || next.state === 'closed') {
    const header = element('div', undefined, 'text-center mb-4');
    header.append(element('h4', live ? 'Classroom Finished!' : `Practice Complete: ${next.score} / ${next.total}`, 'fw-bold mb-2'));

    if (live) {
      if (staff) {
        const passed = next.passed_students || [];
        const failed = next.failed_students || [];
        header.append(element('p', `Pass mark: ${next.pass_percentage ?? 40}% · Passed: ${passed.length} · Failed: ${failed.length}`, 'text-muted mb-0'));
        content.append(header);

        const buildList = (title, items, badgeCls, badgeText) => {
          content.append(element('h6', `${title} (${items.length})`, 'fw-bold mt-3 mb-2'));
          if (!items.length) {
            content.append(element('p', 'None', 'text-muted small'));
            return;
          }
          const list = element('div', undefined, 'd-flex flex-column gap-2 mb-3');
          for (const r of items) {
            const row = element('div', undefined, 'p-2 px-3 rounded-3 bg-surface-2 border d-flex flex-wrap justify-content-between align-items-center gap-2');
            row.append(element('span', r.name, 'fw-semibold small'));
            const right = element('div', undefined, 'd-flex align-items-center gap-2');
            right.append(element('span', `${r.score} / ${next.count} (${r.percentage}%)`, 'small text-muted'));
            right.append(element('span', badgeText, `badge ${badgeCls}`));
            row.append(right);
            list.append(row);
          }
          content.append(list);
        };
        buildList('Passed Students', passed, 'bg-success', 'PASS');
        buildList('Failed Students', failed, 'bg-danger', 'FAIL');
      } else {
        content.append(header);
        const s = (next.scores && next.scores[0]) ? next.scores[0] : { score: 0, percentage: 0, status: 'FAIL' };
        const boxRes = element('div', undefined, 'p-4 rounded-4 bg-surface-2 border text-center mb-4');
        boxRes.append(element('div', `${s.score} / ${next.count}`, 'display-5 fw-bold text-amber mb-1'));
        boxRes.append(element('div', `${s.percentage ?? 0}% Accuracy`, 'small text-muted mb-2'));
        boxRes.append(element('span', s.status === 'PASS' ? 'PASSED' : 'NEEDS PRACTICE', `badge fs-6 px-3 py-2 ${s.status === 'PASS' ? 'bg-success' : 'bg-secondary'}`));
        content.append(boxRes);
      }
    } else {
      content.append(header);
      for (const r of next.review || []) {
        const card = element('div', undefined, 'p-3 rounded-3 bg-surface-2 border mb-2');
        card.append(element('h6', r.question, 'fw-bold mb-1'));
        card.append(element('p', `Your choice: ${r.choice} · Correct option: ${r.correct}`, 'small mb-1'));
        card.append(element('p', r.explanation || 'Ask your teacher for an explanation.', 'small text-muted mb-0'));
        content.append(card);
      }
    }

    const foot = element('div', undefined, 'text-center mt-3');
    const back = element('a', live ? 'Back to Live Classrooms' : 'Back to Learning Plan', 'btn qc-btn');
    back.href = live ? 'index.php?tab=live' : 'index.php';
    foot.append(back);
    content.append(foot);
    return;
  }

  const q = next.question;
  if (!q) return;

  const form = element('form');
  const fieldset = element('fieldset');
  const legend = element('legend', q.question_text, 'fw-bold fs-5 mb-3');
  fieldset.append(legend);
  content.append(element('small', `Question ${next.index + 1} of ${next.count} · Practice #${q.id}`, 'text-muted d-block mb-2'));

  for (const letter of ['A', 'B', 'C', 'D']) {
    const label = element('label', undefined, 'ql-choice');
    const radio = document.createElement('input');
    radio.type = 'radio';
    radio.name = 'choice';
    radio.value = letter;
    radio.disabled = staff || next.answered;
    label.append(radio, element('span', `${letter}. ${q['option_' + letter.toLowerCase()]}`));
    fieldset.append(label);
  }
  form.append(fieldset);

  if (!staff && !next.answered) {
    const actions = element('div', undefined, 'd-flex flex-wrap gap-2 mt-3');
    const submit = element('button', live ? 'Submit Answer' : 'Save & Continue', 'btn qc-btn px-4');
    submit.type = 'submit';
    actions.append(submit);
    if (!live) {
      const skip = element('button', 'Skip this question', 'btn qc-btn-ghost');
      skip.type = 'button';
      skip.onclick = () => send('-');
      actions.append(skip);
    }
    form.append(actions);
    form.onsubmit = e => {
      e.preventDefault();
      const value = new FormData(form).get('choice');
      if (!value) {
        message.textContent = 'Select an answer option first.';
        return;
      }
      send(value);
    };
  } else if (next.answered) {
    const savedNote = element('div', undefined, 'alert alert-success py-2 px-3 small mt-3 mb-0');
    savedNote.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>Answer saved! Waiting for the next question…';
    form.append(savedNote);
  } else if (staff) {
    const staffNote = element('div', undefined, 'alert alert-info py-2 px-3 small mt-3 mb-0');
    staffNote.innerHTML = '<i class="bi bi-eye me-1"></i>Host view — students see interactive answer choices below.';
    form.append(staffNote);
  }

  content.append(form);
}

async function send(choice) {
  if (busy) return;
  busy = true;
  message.textContent = 'Saving…';
  for (const b of content.querySelectorAll('button')) b.disabled = true;
  try {
    const payload = { action: live ? 'live_answer' : 'practice_answer', id, choice };
    if (live) payload.index = state.index;
    else payload.question = state.question.id;
    render(await request(payload, true));
    message.textContent = 'Saved!';
  } catch (e) {
    message.textContent = e.message;
    lastKey = '';
    await refresh();
  } finally {
    busy = false;
    for (const b of content.querySelectorAll('button')) b.disabled = false;
  }
}

async function refresh() {
  try {
    render(await request({ action: live ? 'live_state' : 'practice_state', id }));
  } catch (e) {
    message.textContent = e.message;
  }
}

setInterval(() => {
  if (!state) return;
  const remaining = state.deadline ? Math.max(0, Math.ceil((state.deadline - Date.now() - serverOffset) / 1000)) : null;

  if (live) {
    progress.textContent = `${state.members} student(s) · Question ${state.index + 1} of ${state.count}`;
    syncHeaderAndControls(state, remaining);

    if (state.state === 'active' && remaining !== null) {
      const totalSec = Math.max(1, Number(state.seconds_per_question || 45));
      const pct = Math.max(0, Math.min(100, Math.round((remaining / totalSec) * 100)));
      if (timerPill) {
        timerPill.classList.remove('d-none', 'bg-secondary', 'bg-success', 'bg-warning', 'bg-danger', 'text-dark');
        timerPill.textContent = `${remaining}s`;
        if (remaining <= 10) timerPill.classList.add('bg-danger');
        else if (remaining <= Math.ceil(totalSec * 0.4)) timerPill.classList.add('bg-warning', 'text-dark');
        else timerPill.classList.add('bg-success');
      }
      if (timerBarWrap && timerBar) {
        timerBarWrap.classList.remove('d-none');
        timerBar.style.width = `${pct}%`;
        timerBar.className = 'progress-bar ' + (remaining <= 10 ? 'bg-danger' : remaining <= Math.ceil(totalSec * 0.4) ? 'bg-warning' : 'bg-success');
      }
      if (remaining === 0) {
        for (const b of content.querySelectorAll('button')) b.disabled = true;
        if (!staff) message.textContent = 'Time is up! Waiting for your teacher to show the next question.';
      }
    } else {
      if (timerPill) timerPill.classList.add('d-none');
      if (timerBarWrap) timerBarWrap.classList.add('d-none');
    }
  } else {
    progress.textContent = `${state.total} / ${state.limit} answered${state.state === 'active' && remaining !== null ? ' · ' + Math.floor(remaining / 60) + ':' + String(remaining % 60).padStart(2, '0') + ' remaining' : ''}`;
    if (state.state === 'active' && remaining === 0) {
      for (const b of content.querySelectorAll('button')) b.disabled = true;
    }
  }
}, 1000);

refresh();
setInterval(() => { if (!busy && !document.hidden) refresh(); }, live ? 2500 : 10000);
})();
