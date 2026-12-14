/* Shared helpers. Always pass server text through esc() before putting it in HTML. */
const $ = (s, el = document) => el.querySelector(s);
const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

const DEFAULT_PHOTO = 'data:image/svg+xml,' + encodeURIComponent(
  '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 80"><rect width="80" height="80" fill="#dfe5ee"/><circle cx="40" cy="31" r="15" fill="#8d9bb0"/><path d="M12 80c2-21 14-30 28-30s26 9 28 30" fill="#8d9bb0"/></svg>');
/* FR8: default picture with the person's initials when there is no photo. */
function initials(name, id) {
  const words = String(name).trim().split(/\s+/);
  const text = [words[0], words.length > 1 ? words[words.length - 1] : ''].map(w => [...w][0] || '').join('').toUpperCase();
  const hue = [222, 258, 190, 160, 330, 28][id % 6];
  return 'data:image/svg+xml,' + encodeURIComponent(
    `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 80"><rect width="80" height="80" fill="hsl(${hue},55%,46%)"/><text x="40" y="50" text-anchor="middle" font-family="system-ui,sans-serif" font-size="28" font-weight="700" fill="#fff">${esc(text)}</text></svg>`);
}
const photo = f => `<img class="avatar" src="${esc(f.photo_url || initials(f.full_name, f.faculty_id))}" alt="" onerror="this.onerror=null;this.src=DEFAULT_PHOTO">`;

function toast(message, type = 'ok') {
  const t = $('#toast');
  t.textContent = message;
  t.className = 'show ' + type;
  clearTimeout(t._timer);
  t._timer = setTimeout(() => t.className = '', 4000);
}

/* Shows each error next to its field. Accepts Laravel's {field: [messages]} shape. */
function showErrors(form, errors = {}) {
  form.querySelectorAll('[data-for]').forEach(el => {
    const key = el.dataset.for;
    const list = errors[key] || (key === 'course_ids' && Object.entries(errors).find(([k]) => k.startsWith('course_ids'))?.[1]);
    el.textContent = list ? [].concat(list)[0] : '';
  });
}

function fillSelect(select, rows, key, first, selected = '') {
  select.innerHTML = `<option value="">${esc(first)}</option>` +
    rows.map(r => `<option value="${r[key]}">${esc(r.name)}</option>`).join('');
  select.value = String(selected);
}

function pager(el, page, last, go) {
  el.innerHTML = '';
  if (last < 2) return;
  const button = (label, target, off) => {
    const b = document.createElement('button');
    b.type = 'button'; b.className = 'btn ghost'; b.textContent = label; b.disabled = off;
    b.onclick = () => go(target);
    return b;
  };
  el.append(button('Previous', page - 1, page <= 1), `Page ${page} of ${last}`, button('Next', page + 1, page >= last));
}

const card = f => `<a class="card person" href="profile.html?id=${f.faculty_id}">${photo(f)}<span>
  <strong dir="auto">${esc(f.full_name)}</strong>
  <span class="muted" dir="auto">${esc(f.university.name)}</span>
  <span class="chips">${f.title ? `<span class="chip">${esc(f.title)}</span>` : ''}<span class="chip soft" dir="auto">${esc(f.department.name)}</span></span></span></a>`;

const stats = items => items.map(([label, value]) => `<div class="stat"><b>${value}</b><span>${label}</span></div>`).join('');

$('#theme').addEventListener('click', () => {
  const root = document.documentElement;
  const dark = root.dataset.theme ? root.dataset.theme === 'dark' : matchMedia('(prefers-color-scheme: dark)').matches;
  root.dataset.theme = dark ? 'light' : 'dark';
  try { localStorage.setItem('fsd-theme', root.dataset.theme); } catch (e) {}
});

document.querySelectorAll('nav a').forEach(a => {
  if (location.pathname.endsWith('/' + a.getAttribute('href'))) a.setAttribute('aria-current', 'page');
});
