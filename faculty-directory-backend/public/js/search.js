(async function () {
  const form = $('#search'), results = $('#results');
  const uni = form.elements.university_id, dep = form.elements.department_id;
  const params = new URLSearchParams(location.search);

  try {
    const [universities, departments] = await Promise.all([Api.universities.list(), Api.departments.list()]);
    const uniName = id => universities.find(u => u.university_id === id)?.name;
    const loadDepartments = selected => {
      const rows = departments.filter(d => !uni.value || d.university_id === +uni.value)
        .map(d => ({ ...d, name: uni.value ? d.name : `${d.name} (${uniName(d.university_id)})` }));
      fillSelect(dep, rows, 'department_id', 'All departments', selected);
    };
    fillSelect(uni, universities, 'university_id', 'All universities', params.get('university_id') || '');
    loadDepartments(params.get('department_id') || '');
    form.elements.q.value = params.get('q') || '';
    form.elements.expertise.value = params.get('expertise') || '';
    uni.addEventListener('change', () => loadDepartments(''));
  } catch (e) { toast(e.message, 'bad'); }

  if (!results) return; // home page: the form just opens results.html

  let latest = 0;
  async function run(page) {
    const query = Object.fromEntries(new FormData(form));
    query.page = page;
    const url = new URLSearchParams(Object.entries(query).filter(([, v]) => v));
    try { history.replaceState(null, '', '?' + url); } catch (e) {}
    const ticket = ++latest;
    try {
      const res = await Api.faculty.search(query);
      if (ticket !== latest) return;
      $('#count').textContent = res.total ? `${res.total} result${res.total > 1 ? 's' : ''}` : '';
      results.innerHTML = res.data.length ? res.data.map(card).join('') : '<p class="empty">No results found</p>';
      pager($('#pager'), res.current_page, res.last_page, run);
    } catch (e) { toast(e.message, 'bad'); }
  }

  form.addEventListener('submit', e => { e.preventDefault(); run(1); });
  form.addEventListener('change', () => run(1));
  run(+params.get('page') || 1);
})();
