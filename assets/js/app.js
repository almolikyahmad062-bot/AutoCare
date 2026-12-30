document.addEventListener('DOMContentLoaded', () => {
  const sidebar = document.getElementById('sidebar');
  document.getElementById('menuToggle')?.addEventListener('click', () => sidebar?.classList.toggle('open'));
  document.addEventListener('click', (event) => {
    if (sidebar?.classList.contains('open') && !sidebar.contains(event.target) && !event.target.closest('#menuToggle')) sidebar.classList.remove('open');
  });
  document.querySelectorAll('[data-confirm]').forEach((button) => button.addEventListener('click', (event) => {
    if (!window.confirm(button.dataset.confirm || 'هل أنت متأكد؟')) event.preventDefault();
  }));
  document.querySelectorAll('form[data-disable-submit]').forEach((form) => form.addEventListener('submit', () => {
    const button = form.querySelector('[type="submit"]');
    if (button) { button.disabled = true; button.dataset.originalText = button.innerHTML; button.innerHTML = 'جارٍ الحفظ…'; }
  }));
  document.querySelectorAll('[data-customer-select]').forEach((customerSelect) => customerSelect.addEventListener('change', () => {
    const vehicleSelect = document.querySelector(customerSelect.dataset.vehicleTarget);
    if (!vehicleSelect) return;
    [...vehicleSelect.options].forEach((option) => { option.hidden = option.value !== '' && option.dataset.customer !== customerSelect.value; });
    if (vehicleSelect.selectedOptions[0]?.hidden) vehicleSelect.value = '';
  }));
});
