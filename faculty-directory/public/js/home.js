(async function () {
  $('#topics').innerHTML = ['Software Engineering', 'Databases', 'Artificial Intelligence', 'Networks']
    .map(t => `<a class="chip link" href="results.html?expertise=${encodeURIComponent(t)}">${t}</a>`).join('');
  try {
    const [universities, departments, courses, faculty] = await Promise.all(
      [Api.universities.list(), Api.departments.list(), Api.courses.list(), Api.faculty.search({})]);
    $('#stats').innerHTML = stats([['Universities', universities.length], ['Departments', departments.length],
      ['Courses', courses.length], ['Faculty members', faculty.total]]);
    $('#home-unis').innerHTML = universities.slice(0, 6).map(u => {
      const count = departments.filter(d => d.university_id === u.university_id).length;
      return `<a class="card" href="results.html?university_id=${u.university_id}"><strong dir="auto">${esc(u.name)}</strong>
        <span class="muted" dir="auto">${esc(u.city || '')}</span><span class="chips"><span class="chip soft">${count} department${count === 1 ? '' : 's'}</span></span></a>`;
    }).join('') || '<p class="empty">No universities yet.</p>';
  } catch (e) { toast(e.message, 'bad'); }
})();
