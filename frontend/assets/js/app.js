document.addEventListener('DOMContentLoaded', () => {
  const submitLabels = new WeakMap();

  if (!document.querySelector('link[rel~="icon"]')) {
    const icon = document.createElement('link');
    icon.rel = 'icon';
    icon.type = 'image/svg+xml';
    icon.href = '/assets/img/favicon.svg';
    document.head.appendChild(icon);
  }
  if (!document.querySelector('meta[name="description"]')) {
    const description = document.createElement('meta');
    description.name = 'description';
    description.content = 'Pharma Cloud enterprise pharmaceutical management workspace.';
    document.head.appendChild(description);
  }

  const progress = document.createElement('div');
  progress.className = 'progress-top';
  document.body.appendChild(progress);
  requestAnimationFrame(() => { progress.style.width = '65%'; });
  setTimeout(() => { progress.style.width = '100%'; }, 260);
  setTimeout(() => progress.remove(), 700);

  const toastStack = document.createElement('div');
  toastStack.className = 'app-toast-stack';
  document.body.appendChild(toastStack);

  const showToast = (message, type = 'success') => {
    const toast = document.createElement('div');
    toast.className = `app-toast ${type}`;
    toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
    const title = document.createElement('div');
    title.className = 'toast-title';
    title.textContent = type === 'error' ? 'Action failed' : type === 'warning' ? 'Attention' : 'Done';
    const body = document.createElement('div');
    body.className = 'toast-body';
    body.textContent = message;
    toast.append(title, body);
    toastStack.appendChild(toast);
    setTimeout(() => {
      toast.style.opacity = '0';
      setTimeout(() => toast.remove(), 200);
    }, 4200);
  };

  const alertTypes = [
    ['alert-success', 'success'],
    ['alert-danger', 'error'],
    ['alert-warning', 'warning'],
  ];
  document.querySelectorAll('main .alert').forEach((alert) => {
    const message = alert.textContent.trim();
    if (!message) return;
    const match = alertTypes.find(([className]) => alert.classList.contains(className));
    showToast(message, match ? match[1] : 'success');
    alert.remove();
  });

  document.querySelectorAll('td.text-muted').forEach((cell) => {
    const message = cell.textContent.trim();
    if (!message || cell.querySelector('.empty-icon')) return;
    const row = cell.closest('tr');
    if (row) row.classList.add('empty-state');
    const icon = document.createElement('span');
    icon.className = 'empty-icon';
    icon.innerHTML = '<i class="bi bi-inbox" aria-hidden="true"></i>';
    const title = document.createElement('span');
    title.className = 'empty-title';
    title.textContent = 'Nothing here yet';
    const detail = document.createElement('span');
    detail.textContent = message;
    cell.replaceChildren(icon, title, detail);
  });

  document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', () => {
      const submit = form.querySelector('button[type="submit"], button:not([type])');
      if (!submit || submit.disabled) return;
      submit.disabled = true;
      submit.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Working...';
    });
  });

  document.querySelectorAll('.sidebar .nav-link').forEach((link) => {
    link.addEventListener('click', () => document.body.classList.remove('sidebar-open'));
  });

  document.querySelectorAll('.edit-row').forEach((button) => {
    button.addEventListener('click', () => {
      let record;
      try {
        record = JSON.parse(button.dataset.record || '{}');
      } catch (e) {
        showToast('This row could not be prepared for editing.', 'error');
        return;
      }
      const idField = document.getElementById('recordId');
      if (!idField) return;
      const form = idField.closest('form');
      if (!form) return;

      const submit = form.querySelector('button[type="submit"]');
      if (submit && !submitLabels.has(submit)) submitLabels.set(submit, submit.textContent);

      idField.value = record.id ?? '';
      const actionField = document.getElementById('recordAction');
      if (actionField) actionField.value = 'update';

      form.querySelectorAll('[name]').forEach((field) => {
        const name = field.name;
        if (name === 'csrf_token' || name === 'id' || name === 'action') return;
        if (!Object.prototype.hasOwnProperty.call(record, name)) return;
        const value = record[name];
        if (field.type === 'checkbox') {
          field.checked = Boolean(value);
          return;
        }
        if (field.tagName === 'SELECT') {
          const option = Array.from(field.options).find((item) => item.value === String(value ?? ''));
          if (option) field.value = option.value;
          return;
        }
        field.value = value === null || value === undefined ? '' : String(value);
      });

      if (submit) submit.textContent = 'Save changes';
      form.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
  });

  document.querySelectorAll('.reset-create').forEach((button) => {
    button.addEventListener('click', () => {
      const idField = document.getElementById('recordId');
      if (!idField) return;
      const form = idField.closest('form');
      if (!form) return;
      form.reset();
      idField.value = '';
      const actionField = document.getElementById('recordAction');
      if (actionField) actionField.value = 'create';
      const submit = form.querySelector('button[type="submit"]');
      if (submit && submitLabels.has(submit)) submit.textContent = submitLabels.get(submit);
    });
  });
});
