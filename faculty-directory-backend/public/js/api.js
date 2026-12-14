/* The only file that talks to the back end. Pages call Api.* and nothing else.
   In mock mode every call is answered by mock.js with the same data shapes. */
(function () {
  function cookie(name) {
    const m = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
    return m ? decodeURIComponent(m[1]) : '';
  }

  async function http(method, path, { query, body } = {}) {
    let url = CONFIG.API_BASE + path;
    if (query) {
      const p = new URLSearchParams();
      Object.entries(query).forEach(([k, v]) => { if (v !== '' && v != null) p.set(k, v); });
      if ([...p].length) url += '?' + p;
    }
    const headers = { Accept: 'application/json' };
    const token = cookie('XSRF-TOKEN');
    if (token) headers['X-XSRF-TOKEN'] = token;
    if (body && !(body instanceof FormData)) {
      headers['Content-Type'] = 'application/json';
      body = JSON.stringify(body);
    }
    let res;
    try {
      res = await fetch(url, { method, headers, body, credentials: 'same-origin' });
    } catch (e) {
      throw { status: 0, message: 'Cannot reach the server. Check your connection.' };
    }
    const data = res.status === 204 ? null : await res.json().catch(() => null);
    if (!res.ok) {
      throw {
        status: res.status,
        message: (data && data.message) || 'Something went wrong. Please try again.',
        errors: (data && data.errors) || {}
      };
    }
    return data;
  }

  function send(method, path, opts) {
    return CONFIG.USE_MOCK ? Mock.handle(method, path, opts || {}) : http(method, path, opts);
  }

  /* Faculty is sent as multipart because of the photo. PHP only reads files on POST,
     so updates use Laravel's _method=PUT. */
  function facultyForm(d, isUpdate) {
    const f = new FormData();
    ['full_name', 'email', 'title', 'expertise', 'department_id'].forEach(k => f.append(k, d[k] ?? ''));
    (d.course_ids || []).forEach(id => f.append('course_ids[]', id));
    if (d.photo) f.append('photo', d.photo);
    if (d.remove_photo) f.append('remove_photo', '1');
    if (isUpdate) f.append('_method', 'PUT');
    return f;
  }

  const crud = name => ({
    list: query => send('GET', '/' + name, { query }),
    create: body => send('POST', '/' + name, { body }),
    update: (id, body) => send('PUT', `/${name}/${id}`, { body }),
    remove: id => send('DELETE', `/${name}/${id}`)
  });

  window.Api = {
    universities: crud('universities'),
    departments: crud('departments'),
    courses: crud('courses'),
    faculty: {
      search: query => send('GET', '/faculty', { query }),
      get: id => send('GET', '/faculty/' + encodeURIComponent(id)),
      create: d => send('POST', '/faculty', { body: facultyForm(d, false) }),
      update: (id, d) => send('POST', '/faculty/' + id, { body: facultyForm(d, true) }),
      remove: id => send('DELETE', '/faculty/' + id)
    },
    auth: {
      me: () => send('GET', '/me'),
      login: body => send('POST', '/login', { body }),
      logout: () => send('POST', '/logout')
    }
  };
})();
