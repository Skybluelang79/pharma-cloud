document.addEventListener('DOMContentLoaded', () => {
  const submitLabels = new WeakMap();

  document.querySelectorAll('.edit-row').forEach((button) => {
    button.addEventListener('click', () => {
      let record;
      try {
        record = JSON.parse(button.dataset.record || '{}');
      } catch (e) {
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
