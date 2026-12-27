(() => {
  const root = document.getElementById('ls-status');
  if (!root) return;
  const search = root.querySelector('input[type=search]');
  const activity = root.querySelector('select');
  const buttons = root.querySelectorAll('button[data-filter]');
  const notice = root.querySelector('[role=status]');
  const copy = root.querySelector('[data-copy]');
  const entries = Array.from(root.querySelectorAll('tr[data-state]')).map(row => ({
    row, name: row.querySelector('span').textContent, ...row.dataset,
  }));
  let current = 'all';
  let visible = [];

  function update() {
    const query = search.value.toLowerCase().trim();
    const totals = {all:0, on:0, off:0, unknown:0};
    visible = [];
    for (const entry of entries) {
      const match = (activity.value === 'all' || activity.value === entry.activity)
        && entry.name.toLowerCase().includes(query);
      if (match) {
        totals.all++;
        totals[entry.state]++;
      }
      entry.row.hidden = !match || (current !== 'all' && entry.state !== current);
      if (!entry.row.hidden) visible.push(entry.name);
    }
    for (const button of buttons) {
      button.setAttribute('aria-pressed', String(current === button.dataset.filter));
      button.querySelector('strong').textContent = String(totals[button.dataset.filter]);
    }
    copy.disabled = !visible.length;
    notice.textContent = !visible.length ? 'Nenhum domínio encontrado.' :
      visible.length === 1 ? '1 domínio' : visible.length + ' domínios';
  }

  for (const button of buttons) {
    button.onclick = () => {
      current = current === button.dataset.filter ? 'all' : button.dataset.filter;
      update();
    };
  }
  search.oninput = activity.onchange = update;
  copy.onclick = async () => {
    const items = visible;
    try {
      await navigator.clipboard.writeText(items.join('\n'));
      if (items === visible) notice.textContent = 'Lista copiada.';
    } catch {
      if (items === visible) notice.textContent = 'A cópia não foi permitida pelo navegador.';
    }
  };
  update();
  root.querySelector('.ls-controls').hidden = false;
})();
