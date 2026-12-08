/* Validation, multi-step quote, drag-and-drop files, AJAX submit with graceful fallback. */
import { $, $$, esc } from './utils.js';
import { lenis } from './motion.js';

const ACCEPT = /\.(jpe?g|png|webp|heic|pdf|dwg|dxf)$/i;

function fieldError(field, msg) {
  const wrap = field.closest('.field') || field.closest('fieldset');
  if (!wrap) return;
  wrap.classList.toggle('has-error', !!msg);
  let e = $('.err', wrap);
  if (msg) {
    if (!e) { e = document.createElement('span'); e.className = 'err'; e.id = (field.id || field.name) + '-err'; wrap.appendChild(e); }
    e.textContent = msg;
    field.setAttribute('aria-invalid', 'true');
    field.setAttribute('aria-describedby', e.id);
  } else {
    e?.remove();
    field.removeAttribute('aria-invalid');
  }
}

function validate(scope) {
  let first = null;
  $$('input, select, textarea', scope).forEach((f) => {
    if (f.type === 'hidden' || f.closest('.hp')) return;
    let msg = '';
    if (f.type === 'radio') {
      if (f.required && !$$(`input[name="${f.name}"]`, scope).some((r) => r.checked)) msg = 'Please choose one option.';
      if (f !== $$(`input[name="${f.name}"]`, scope)[0]) return;
    } else if (f.type === 'checkbox') {
      if (f.required && !f.checked) msg = 'Please confirm to continue.';
    } else if (f.required && !f.value.trim()) msg = 'This field is required.';
    else if (f.type === 'email' && f.value && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(f.value)) msg = 'Please enter a valid e-mail.';
    fieldError(f, msg);
    if (msg && !first) first = f;
  });
  if (first) first.focus({ preventScroll: false });
  return !first;
}

function initSteps(form) {
  const panels = $$('[data-step-panel]', form);
  const nav = $$('[data-steps-nav] li', form);
  const prev = $('[data-prev]', form), next = $('[data-next]', form), submit = $('[data-submit]', form);
  let cur = 0;
  const show = (i) => {
    cur = i;
    panels.forEach((p, k) => p.classList.toggle('is-active', k === i));
    nav.forEach((n, k) => { n.classList.toggle('done', k < i); k === i ? n.setAttribute('aria-current', 'step') : n.removeAttribute('aria-current'); });
    prev.hidden = i === 0;
    next.hidden = i === panels.length - 1;
    submit.hidden = i !== panels.length - 1;
    const top = form.getBoundingClientRect().top + scrollY - 120;
    if (scrollY > top) (lenis ? lenis.scrollTo(top) : scrollTo({ top, behavior: 'smooth' }));
  };
  next.addEventListener('click', () => { if (validate(panels[cur])) show(cur + 1); });
  prev.addEventListener('click', () => show(cur - 1));
  // Auto-advance when a project type chip is chosen on step 1.
  $$('input[name="project_type"]', form).forEach((r) => r.addEventListener('change', () => fieldError(r, '')));
  show(0);
  return { show };
}

function initDrop(form) {
  const drop = $('[data-drop]', form);
  if (!drop) return;
  const input = $('input[type=file]', drop);
  const list = $('[data-drop-list]', form);
  const max = (window.NMD?.maxMb || 10) * 1048576;
  let files = [];
  const sync = () => {
    const dt = new DataTransfer();
    files.forEach((f) => dt.items.add(f));
    input.files = dt.files;
    list.innerHTML = files.map((f, i) => {
      const bad = !ACCEPT.test(f.name) ? 'Not accepted' : f.size > max ? 'Too large' : '';
      return `<li class="${bad ? 'bad' : ''}"><span>${esc(f.name)}</span><span class="mono">${bad || (f.size / 1048576).toFixed(1) + ' MB'} <button type="button" data-rm="${i}" aria-label="Remove ${esc(f.name)}">✕</button></span></li>`;
    }).join('');
  };
  const add = (fl) => { files = [...files, ...fl].slice(0, 6); sync(); };
  input.addEventListener('change', () => add([...input.files].filter((f) => !files.some((x) => x.name === f.name && x.size === f.size))));
  ['dragenter', 'dragover'].forEach((ev) => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.add('is-over'); }));
  ['dragleave', 'drop'].forEach((ev) => drop.addEventListener(ev, () => drop.classList.remove('is-over')));
  drop.addEventListener('drop', (e) => { e.preventDefault(); add([...e.dataTransfer.files]); });
  list.addEventListener('click', (e) => { const b = e.target.closest('[data-rm]'); if (b) { files.splice(+b.dataset.rm, 1); sync(); } });
  form.addEventListener('nmd:validate-files', (e) => {
    const bad = files.find((f) => !ACCEPT.test(f.name) || f.size > max);
    if (bad) e.detail.error = `“${bad.name}” can’t be sent (type or size).`;
  });
}

async function refreshToken(form) {
  if (window.NMD?.demo) return;
  try {
    const r = await fetch(window.NMD.rest + 'token', { credentials: 'same-origin' });
    const j = await r.json();
    if (j.t) $('input[name=nmd_t]', form).value = j.t;
  } catch (e) { /* keep server token */ }
}

export function initForms() {
  $$('[data-form]').forEach((form) => {
    const status = $('[data-form-status]', form);
    const steps = form.hasAttribute('data-steps') ? initSteps(form) : null;
    initDrop(form);
    // Pages may be cached for hours: refresh the anti-spam token after load.
    setTimeout(() => refreshToken(form), 4000);
    if (window.NMD?.turnstile && $('.cf-turnstile', form)) {
      const s = document.createElement('script'); s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js'; s.async = true; document.head.appendChild(s);
    }
    $$('input, select, textarea', form).forEach((f) => f.addEventListener('input', () => f.closest('.has-error') && fieldError(f, '')));

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!validate(form)) {
        if (steps) { const bad = $('[aria-invalid=true]', form); const p = bad?.closest('[data-step-panel]'); if (p) { steps.show(+p.dataset.stepPanel); bad.focus(); } }
        return;
      }
      const ev = new CustomEvent('nmd:validate-files', { detail: {} });
      form.dispatchEvent(ev);
      if (ev.detail.error) { status.hidden = false; status.className = 'form-status bad'; status.textContent = ev.detail.error; return; }
      const btn = $('[data-submit]', form);
      btn.classList.add('is-loading');
      status.hidden = true;
      if (window.NMD?.demo) {
        // Static preview: no server. Show the real success state without sending anything.
        await new Promise((r) => setTimeout(r, 700));
        btn.classList.remove('is-loading');
        status.hidden = false; status.className = 'form-status ok';
        status.textContent = 'Preview mode — nothing was sent. On the live site this request goes straight to the shop and you get a confirmation email.';
        form.classList.add('is-sent');
        return;
      }
      try {
        const res = await fetch(window.NMD.rest + 'lead', { method: 'POST', body: new FormData(form), credentials: 'same-origin' });
        const j = await res.json().catch(() => ({}));
        if (!res.ok) {
          status.hidden = false; status.className = 'form-status bad';
          status.textContent = j.message || 'Something went wrong. Please call us.';
          Object.keys(j.data?.fields || {}).forEach((k) => { const f = form.elements[k] || form.elements[k + '[]']; if (f && f.nodeType) fieldError(f, 'Please check this field.'); });
          if (j.code === 'nmd_token') await refreshToken(form);
        } else {
          status.hidden = false; status.className = 'form-status ok';
          status.textContent = j.message || 'Thank you — we received your request.';
          form.classList.add('is-sent');
          status.focus?.();
          window.gtag?.('event', 'generate_lead', { form: form.querySelector('[name=kind]').value });
          window.fbq?.('track', 'Lead');
          const top = form.getBoundingClientRect().top + scrollY - 140;
          lenis ? lenis.scrollTo(top) : scrollTo({ top, behavior: 'smooth' });
        }
      } catch (err) {
        // Network/REST blocked: fall back to a normal POST.
        form.submit();
        return;
      } finally {
        btn.classList.remove('is-loading');
      }
    });
  });
}
