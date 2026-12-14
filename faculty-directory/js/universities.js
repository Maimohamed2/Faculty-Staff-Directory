(async function () {
  const list = $('#unis'), detail = $('#departments');
  try {
    const universities = await Api.universities.list();
    list.innerHTML = universities.length ? universities.map(u =>
      `<button type="button" class="card" data-id="${u.university_id}"><strong dir="auto">${esc(u.name)}</strong>
       <span class="muted" dir="auto">${esc(u.city || '')}</span></button>`).join('')
      : '<p class="empty">No universities yet.</p>';

    list.addEventListener('click', async e => {
      const button = e.target.closest('[data-id]');
      if (!button) return;
      const u = universities.find(x => x.university_id === +button.dataset.id);
      list.querySelectorAll('.card').forEach(c => c.classList.toggle('active', c === button));
      try {
        const departments = await Api.departments.list({ university_id: u.university_id });
        /* Follow the pages so every faculty member of the university is listed. */
        let faculty = [], page = 1, res;
        do {
          res = await Api.faculty.search({ university_id: u.university_id, page: page++ });
          faculty = faculty.concat(res.data);
        } while (res.current_page < res.last_page);

        const site = /^https?:\/\//i.test(u.website || '')
          ? `<p><a href="${esc(u.website)}" target="_blank" rel="noopener">Official website</a></p>` : '';
        detail.innerHTML = `<h2 dir="auto">${esc(u.name)}</h2>${site}` + (departments.length ? departments.map(d => {
          const members = faculty.filter(f => f.department_id === d.department_id);
          return `<h3 dir="auto">${esc(d.name)}</h3><div class="cards">${members.length
            ? members.map(card).join('') : '<p class="muted">No faculty members yet.</p>'}</div>`;
        }).join('') : '<p class="empty">No departments yet.</p>');
      } catch (err) { toast(err.message, 'bad'); }
    });
  } catch (e) { toast(e.message, 'bad'); }
})();
