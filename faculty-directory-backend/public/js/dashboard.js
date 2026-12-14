(async function () {
  try { await Api.auth.me(); } catch (e) { location.replace('login.html'); return; }

  const table = $('#table'), editor = $('#editor'), form = $('#form'), filter = $('#filter');
  let tab = 'faculty', page = 1, rows = [], universities = [], departments = [], courses = [], editing = null;

  const KEYS = { faculty: 'faculty_id', universities: 'university_id', departments: 'department_id', courses: 'course_id' };
  const SINGLE = { faculty: 'faculty member', universities: 'university', departments: 'department', courses: 'course' };
  const uniName = id => universities.find(u => u.university_id === id)?.name || '';
  const COLUMNS = {
    faculty: [['Name', r => r.full_name], ['Email', r => r.email], ['Department', r => r.department.name], ['University', r => r.university.name]],
    universities: [['Name', r => r.name], ['City', r => r.city], ['Website', r => r.website]],
    departments: [['Name', r => r.name], ['University', r => uniName(r.university_id)]],
    courses: [['Code', r => r.code], ['Name', r => r.name], ['University', r => uniName(r.university_id)]]
  };

  function handle(e) {
    if (e.status === 401 || e.status === 419) { location.replace('login.html'); return; }
    toast(e.message, 'bad');
  }

  let latest = 0;
  async function refresh() {
    const ticket = ++latest, current = tab;
    try {
      [universities, departments, courses] = await Promise.all(
        [Api.universities.list(), Api.departments.list(), Api.courses.list()]);
      let found, last = 1, at = page;
      if (current === 'faculty') {
        const res = await Api.faculty.search({ q: filter.value, page });
        found = res.data; at = res.current_page; last = res.last_page;
      } else found = { universities, departments, courses }[current];
      const total = (await Api.faculty.search({})).total;
      if (ticket !== latest) return;
      $('#stats').innerHTML = stats([['Faculty members', total], ['Universities', universities.length],
        ['Departments', departments.length], ['Courses', courses.length]]);
      rows = found; page = at;
      pager($('#pager'), page, last, p => { page = p; refresh(); });
      table.innerHTML = '<thead><tr>' + COLUMNS[tab].map(c => `<th>${c[0]}</th>`).join('') + '<th>Actions</th></tr></thead><tbody>' +
        (rows.length ? rows.map(r => '<tr>' + COLUMNS[tab].map(c => `<td dir="auto">${esc(c[1](r))}</td>`).join('') +
          `<td class="row-actions"><button type="button" class="btn ghost" data-edit="${r[KEYS[tab]]}">Edit</button>
           <button type="button" class="btn ghost danger-text" data-delete="${r[KEYS[tab]]}">Delete</button></td></tr>`).join('')
          : `<tr><td colspan="${COLUMNS[tab].length + 1}" class="empty">No records found</td></tr>`) + '</tbody>';
    } catch (e) { handle(e); }
  }

  const field = (label, name, input, hint) =>
    `<label>${label}${input}${hint ? `<small class="muted">${hint}</small>` : ''}<small class="error" data-for="${name}"></small></label>`;
  const text = (name, value, max, type = 'text') =>
    `<input type="${type}" name="${name}" maxlength="${max}" value="${esc(value)}" dir="auto">`;

  function fields(r) {
    const uniSelect = '<select name="university_id"></select>';
    if (tab === 'universities')
      return field('Name *', 'name', text('name', r.name, 150)) + field('City', 'city', text('city', r.city, 100)) +
        field('Website', 'website', text('website', r.website, 200, 'url'), 'Starts with https://');
    if (tab === 'departments')
      return field('Name *', 'name', text('name', r.name, 150)) + field('University *', 'university_id', uniSelect);
    if (tab === 'courses')
      return field('Code *', 'code', text('code', r.code, 20), 'Unique within the university') +
        field('Name *', 'name', text('name', r.name, 150)) + field('University *', 'university_id', uniSelect);
    return field('Full name *', 'full_name', text('full_name', r.full_name, 150)) +
      field('Work email *', 'email', text('email', r.email, 150, 'email')) +
      field('Title', 'title', '<select name="title"><option value="">Not set</option>' +
        ['Professor', 'Lecturer', 'TA'].map(t => `<option ${r.title === t ? 'selected' : ''}>${t}</option>`).join('') + '</select>') +
      field('Department *', 'department_id', '<select name="department_id"></select>') +
      `<fieldset><legend>Courses</legend><div id="courses"></div><small class="error" data-for="course_ids"></small></fieldset>` +
      field('Expertise', 'expertise', `<textarea name="expertise" rows="2" dir="auto">${esc(r.expertise)}</textarea>`) +
      field('Photo', 'photo', '<input type="file" name="photo" accept="image/jpeg,image/png">', 'JPG or PNG, up to 1 MB') +
      (r.photo_url ? '<label class="check"><input type="checkbox" name="remove_photo"> Remove current photo</label>' : '');
  }

  /* BR5: only the courses of the chosen department's university are offered. */
  function courseBoxes(selected) {
    const d = departments.find(x => x.department_id === +form.elements.department_id.value);
    const list = d ? courses.filter(c => c.university_id === d.university_id) : [];
    $('#courses').innerHTML = list.length ? list.map(c =>
      `<label class="check"><input type="checkbox" name="course_ids" value="${c.course_id}" ${selected.includes(c.course_id) ? 'checked' : ''}> ${esc(c.code)}: ${esc(c.name)}</label>`).join('')
      : `<p class="muted">${d ? 'This university has no courses yet.' : 'Choose a department first.'}</p>`;
  }

  function open(r) {
    editing = r;
    const data = r || {};
    form.innerHTML = `<h2>${r ? 'Edit' : 'Add'} ${SINGLE[tab]}</h2>${fields(data)}
      <p class="error" data-for="form" role="alert"></p>
      <div class="actions"><button type="button" class="btn ghost" id="cancel">Cancel</button><button class="btn">Save</button></div>`;
    $('#cancel').onclick = () => editor.close();
    if (tab === 'departments' || tab === 'courses')
      fillSelect(form.elements.university_id, universities, 'university_id', 'Choose a university', data.university_id || '');
    if (tab === 'faculty') {
      fillSelect(form.elements.department_id,
        departments.map(d => ({ ...d, name: `${d.name} (${uniName(d.university_id)})` })),
        'department_id', 'Choose a department', data.department_id || '');
      const selected = (data.courses || []).map(c => c.course_id);
      courseBoxes(selected);
      form.elements.department_id.onchange = () => courseBoxes(selected);
    }
    editor.showModal();
  }

  form.addEventListener('submit', async e => {
    e.preventDefault();
    const data = new FormData(form);
    let body = Object.fromEntries(data);
    if (tab === 'faculty') {
      body.course_ids = data.getAll('course_ids');
      const file = data.get('photo');
      body.photo = file && file.size ? file : null;
      if (body.photo && (!/^image\/(jpeg|png)$/.test(file.type) || file.size > 1024 * 1024))
        return showErrors(form, { photo: 'Choose a JPG or PNG up to 1 MB.' });
    }
    showErrors(form);
    const save = $('button:not([type])', form);
    save.disabled = true;
    try {
      if (editing) await Api[tab].update(editing[KEYS[tab]], body);
      else await Api[tab].create(body);
      editor.close();
      toast('Saved successfully.');
      refresh();
    } catch (err) {
      if (err.status === 422) {
        showErrors(form, err.errors);
        if (!form.querySelector('.error:not(:empty)')) showErrors(form, { form: err.message });
      } else if (err.status === 401 || err.status === 419) handle(err);
      else showErrors(form, { form: err.message });
    }
    save.disabled = false;
  });

  function confirmDelete(name) {
    const d = $('#confirm');
    $('p', d).textContent = `Delete "${name}"? This cannot be undone.`;
    return new Promise(resolve => {
      d.returnValue = '';
      d.querySelectorAll('button').forEach(b => b.onclick = () => d.close(b.value));
      d.addEventListener('close', () => resolve(d.returnValue === 'yes'), { once: true });
      d.showModal();
    });
  }

  table.addEventListener('click', async e => {
    const b = e.target.closest('button');
    if (!b) return;
    const id = +(b.dataset.edit || b.dataset.delete);
    const row = rows.find(r => r[KEYS[tab]] === id);
    if (!row) return;
    if (b.dataset.edit) return open(row);
    if (!await confirmDelete(row.full_name || row.name)) return;
    try {
      await Api[tab].remove(id);
      toast('Deleted successfully.');
    } catch (err) { handle(err); }
    refresh();
  });

  function select(name) {
    tab = name; page = 1; rows = []; table.innerHTML = ''; $('#pager').innerHTML = '';
    document.querySelectorAll('#tabs button').forEach(b => b.setAttribute('aria-selected', b.dataset.tab === name));
    filter.hidden = name !== 'faculty';
    $('#add').textContent = 'Add ' + SINGLE[name];
    refresh();
  }

  $('#tabs').addEventListener('click', e => { if (e.target.dataset.tab) select(e.target.dataset.tab); });
  $('#add').addEventListener('click', () => open(null));
  filter.addEventListener('input', () => { page = 1; refresh(); });
  $('#logout').addEventListener('click', async () => {
    try { await Api.auth.logout(); location.replace('login.html'); } catch (e) { handle(e); }
  });
  select('faculty');
})();
