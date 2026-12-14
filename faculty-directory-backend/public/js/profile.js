(async function () {
  const box = $('#profile');
  try {
    const f = await Api.faculty.get(new URLSearchParams(location.search).get('id') || 0);
    document.title = f.full_name + ' | Faculty Directory';
    box.innerHTML = `<div class="person">${photo(f)}<span>
        <h1 dir="auto">${esc(f.full_name)}</h1><span>${esc(f.title || '')}</span></span></div>
      <dl>
        <dt>Email</dt><dd><a href="mailto:${esc(f.email)}">${esc(f.email)}</a></dd>
        <dt>University</dt><dd dir="auto">${esc(f.university.name)}</dd>
        <dt>Department</dt><dd dir="auto">${esc(f.department.name)}</dd>
        <dt>Expertise</dt><dd dir="auto">${esc(f.expertise || 'Not listed')}</dd>
        <dt>Courses</dt><dd>${f.courses.length
          ? '<ul>' + f.courses.map(c => `<li dir="auto">${esc(c.code)}: ${esc(c.name)}</li>`).join('') + '</ul>'
          : 'No courses listed'}</dd>
      </dl>`;
  } catch (e) {
    box.innerHTML = `<p class="empty">${esc(e.message)}</p>`;
  }
})();
