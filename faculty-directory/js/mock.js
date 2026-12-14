/* Demo back end that lives in the browser. Delete this file (and its <script> tags)
   after the real API is connected. It applies the same rules the server must apply. */
(function () {
  const KEY = 'fsd-mock-v1', SESSION = 'fsd-mock-session', IDLE = 30 * 60 * 1000;

  function seed() {
    const universities = [
      { university_id: 1, name: 'Cairo University', city: 'Giza', website: 'https://cu.edu.eg' },
      { university_id: 2, name: 'Ain Shams University', city: 'Cairo', website: 'https://www.asu.edu.eg' }
    ];
    const departments = [
      { department_id: 1, name: 'Computer Science', university_id: 1 },
      { department_id: 2, name: 'Information Systems', university_id: 1 },
      { department_id: 3, name: 'Computer Science', university_id: 2 }
    ];
    const courses = [
      { course_id: 1, code: 'CS101', name: 'Programming Fundamentals', university_id: 1 },
      { course_id: 2, code: 'CS301', name: 'Software Engineering', university_id: 1 },
      { course_id: 3, code: 'IS201', name: 'Database Systems', university_id: 1 },
      { course_id: 4, code: 'CSC210', name: 'Data Structures', university_id: 2 },
      { course_id: 5, code: 'CSC340', name: 'Artificial Intelligence', university_id: 2 }
    ];
    /* Invented sample people. */
    const names = ['Sample Ahmed Ali', 'Sample Mona Hassan', 'Sample Omar Adel', 'Sample Sara Nabil',
      'Sample Karim Fathy', 'Sample Nour Samir', 'Sample Hany Lotfy', 'Sample Dina Magdy',
      'Sample Tamer Said', 'Sample Rana Ashraf', 'Sample Youssef Amr', 'عينة هبة محمود'];
    const titles = ['Professor', 'Lecturer', 'TA'];
    const areas = ['Software Engineering', 'Databases', 'Artificial Intelligence', 'Networks'];
    const byDept = { 1: [1, 2], 2: [3], 3: [4, 5] };
    const faculty = names.map((n, i) => {
      const department_id = (i % 3) + 1;
      return {
        faculty_id: i + 1, full_name: n, email: `sample${i + 1}@example.edu`, title: titles[i % 3],
        expertise: areas[i % 4], photo_url: null, department_id,
        course_ids: [byDept[department_id][i % byDept[department_id].length]]
      };
    });
    return { universities, departments, courses, faculty };
  }

  let memory = null;
  function load() {
    try { const s = localStorage.getItem(KEY); if (s) return JSON.parse(s); } catch (e) {}
    return memory || seed();
  }
  function save(db) {
    memory = db;
    try { localStorage.setItem(KEY, JSON.stringify(db)); }
    catch (e) { fail(422, 'Browser storage is full. Use a smaller photo.', { photo: ['Use a smaller photo.'] }); }
  }

  function fail(status, message, errors) { throw { status, message, errors: errors || {} }; }
  const invalid = errors => fail(422, 'Please correct the highlighted fields.', errors);
  const same = (a, b) => String(a).trim().toLowerCase() === String(b).trim().toLowerCase();
  const nextId = (rows, key) => rows.reduce((m, r) => Math.max(m, r[key]), 0) + 1;

  function session() {
    try {
      const s = JSON.parse(sessionStorage.getItem(SESSION));
      if (s && Date.now() - s.at < IDLE) {
        sessionStorage.setItem(SESSION, JSON.stringify({ ...s, at: Date.now() }));
        return s;
      }
      sessionStorage.removeItem(SESSION);
    } catch (e) {}
    return null;
  }

  function expand(db, f) {
    const department = db.departments.find(d => d.department_id === f.department_id);
    const university = db.universities.find(u => u.university_id === department.university_id);
    const courses = db.courses.filter(c => f.course_ids.includes(c.course_id));
    const { course_ids, ...rest } = f;
    return { ...rest, department, university, courses };
  }

  function search(db, q) {
    const text = String(q.q || '').trim().toLowerCase();
    const exp = String(q.expertise || '').trim().toLowerCase();
    const rows = db.faculty.map(f => expand(db, f)).filter(f =>
      (!text || f.full_name.toLowerCase().includes(text) ||
        f.courses.some(c => (c.name + ' ' + c.code).toLowerCase().includes(text))) &&
      (!q.university_id || f.university.university_id === +q.university_id) &&
      (!q.department_id || f.department_id === +q.department_id) &&
      (!exp || (f.expertise || '').toLowerCase().includes(exp))
    ).sort((a, b) => a.full_name.localeCompare(b.full_name));
    const last_page = Math.max(1, Math.ceil(rows.length / 10));
    const page = Math.min(Math.max(1, +q.page || 1), last_page);
    return { data: rows.slice((page - 1) * 10, page * 10), current_page: page, last_page, total: rows.length };
  }

  const readFile = file => new Promise((ok, no) => {
    const r = new FileReader();
    r.onload = () => ok(r.result);
    r.onerror = no;
    r.readAsDataURL(file);
  });

  async function saveFaculty(db, id, form) {
    const old = id ? db.faculty.find(f => f.faculty_id === id) : null;
    if (id && !old) fail(404, 'This faculty member no longer exists.');
    const get = k => String(form.get(k) || '').trim();
    const row = {
      faculty_id: id || nextId(db.faculty, 'faculty_id'),
      full_name: get('full_name'), email: get('email'), title: get('title'),
      expertise: get('expertise'), department_id: +get('department_id'),
      course_ids: form.getAll('course_ids[]').map(Number),
      photo_url: old ? old.photo_url : null
    };
    const errors = {};
    const dept = db.departments.find(d => d.department_id === row.department_id);
    if (!row.full_name) errors.full_name = ['Full name is required.'];
    if (!row.email) errors.email = ['Email is required.'];
    else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(row.email)) errors.email = ['Enter a valid email address.'];
    else if (db.faculty.some(f => f.faculty_id !== row.faculty_id && same(f.email, row.email)))
      errors.email = ['This email is already used.'];
    if (!dept) errors.department_id = ['Choose a department.'];
    else if (row.course_ids.some(c => db.courses.find(x => x.course_id === c)?.university_id !== dept.university_id))
      errors.course_ids = ['Courses must belong to the same university.'];
    if (Object.keys(errors).length) invalid(errors);
    if (form.get('remove_photo')) row.photo_url = null;
    const photo = form.get('photo');
    if (photo && photo.size) row.photo_url = await readFile(photo);
    if (old) db.faculty[db.faculty.indexOf(old)] = row; else db.faculty.push(row);
    save(db);
    return expand(db, row);
  }

  const REF = {
    universities: { key: 'university_id', required: ['name'] },
    departments: { key: 'department_id', required: ['name', 'university_id'] },
    courses: { key: 'course_id', required: ['code', 'name', 'university_id'] }
  };

  function reference(db, type, method, id, body, query) {
    const { key, required } = REF[type], rows = db[type];
    if (method === 'GET')
      return rows.filter(r => !query.university_id || r.university_id === +query.university_id)
        .slice().sort((a, b) => a.name.localeCompare(b.name));
    const old = id ? rows.find(r => r[key] === id) : null;
    if (id && !old) fail(404, 'This record no longer exists.');

    if (method === 'DELETE') {
      if (type === 'universities' && (db.departments.some(d => d.university_id === id) || db.courses.some(c => c.university_id === id)))
        fail(409, 'This university still has departments or courses, so it cannot be deleted.');
      if (type === 'departments' && db.faculty.some(f => f.department_id === id))
        fail(409, 'This department still has faculty members, so it cannot be deleted.');
      if (type === 'courses') db.faculty.forEach(f => f.course_ids = f.course_ids.filter(c => c !== id));
      rows.splice(rows.indexOf(old), 1);
      save(db);
      return null;
    }

    const row = { ...old };
    Object.entries(body).forEach(([k, v]) => row[k] = k === 'university_id' ? +v : String(v).trim());
    row[key] = id || nextId(rows, key);
    const errors = {};
    required.forEach(k => { if (!row[k]) errors[k] = ['This field is required.']; });
    const others = rows.filter(r => r[key] !== row[key]);
    if (type === 'universities' && others.some(r => same(r.name, row.name))) errors.name = ['This university already exists.'];
    if (type === 'departments' && others.some(r => r.university_id === row.university_id && same(r.name, row.name)))
      errors.name = ['This university already has a department with this name.'];
    if (type === 'courses' && others.some(r => r.university_id === row.university_id && same(r.code, row.code)))
      errors.code = ['This university already uses this course code.'];
    if (old && old.university_id !== row.university_id) {
      const linked = type === 'departments'
        ? db.faculty.some(f => f.department_id === id && f.course_ids.length)
        : type === 'courses' && db.faculty.some(f => f.course_ids.includes(id));
      if (linked) errors.university_id = ['Remove the course links before moving to another university.'];
    }
    if (Object.keys(errors).length) invalid(errors);
    if (old) rows[rows.indexOf(old)] = row; else rows.push(row);
    save(db);
    return row;
  }

  async function handle(method, path, { query = {}, body } = {}) {
    const [, type, rawId] = path.split('/'), id = rawId ? +rawId : null;
    if (type === 'me') { const s = session(); if (!s) fail(401, 'Please log in.'); return { username: s.username }; }
    if (type === 'login') {
      if (body.username !== 'admin' || body.password !== 'admin123') fail(401, 'Invalid username or password.');
      try { sessionStorage.setItem(SESSION, JSON.stringify({ username: 'admin', at: Date.now() })); } catch (e) {}
      return { username: 'admin' };
    }
    if (type === 'logout') { try { sessionStorage.removeItem(SESSION); } catch (e) {} return null; }
    if (method !== 'GET' && !session()) fail(401, 'Your session has ended. Please log in again.');

    const db = load();
    if (type === 'faculty') {
      if (method === 'GET' && rawId === undefined) return search(db, query);
      if (method === 'GET') {
        const f = db.faculty.find(x => x.faculty_id === id);
        if (!f) fail(404, 'This faculty member no longer exists.');
        return expand(db, f);
      }
      if (method === 'DELETE') {
        const i = db.faculty.findIndex(x => x.faculty_id === id);
        if (i < 0) fail(404, 'This faculty member no longer exists.');
        db.faculty.splice(i, 1); save(db); return null;
      }
      return saveFaculty(db, id, body);
    }
    return reference(db, type, method, id, body, query);
  }

  window.Mock = { handle };
})();
