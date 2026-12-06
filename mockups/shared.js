document.addEventListener('DOMContentLoaded', () => {
  const body = document.body;
  const menuButton = document.querySelector('[data-menu]');
  const menu = document.querySelector('[data-menu-panel]');
  const bag = document.querySelector('[data-bag]');
  const bagPanel = document.querySelector('[data-bag-panel]');
  const bagClose = document.querySelector('[data-bag-close]');
  const bagCount = document.querySelectorAll('[data-bag-count]');
  const toast = document.querySelector('[data-toast]');
  let count = 0;

  const setPanel = (panel, open, trigger) => {
    if (!panel) return;
    panel.classList.toggle('is-open', open);
    panel.setAttribute('aria-hidden', String(!open));
    trigger?.setAttribute('aria-expanded', String(open));
    body.classList.toggle('panel-open', open);
  };

  menuButton?.addEventListener('click', () => {
    setPanel(menu, !menu.classList.contains('is-open'), menuButton);
  });

  bag?.addEventListener('click', () => setPanel(bagPanel, true, bag));
  bagClose?.addEventListener('click', () => setPanel(bagPanel, false, bag));

  document.querySelectorAll('[data-add]').forEach((button) => {
    button.addEventListener('click', () => {
      count += 1;
      bagCount.forEach((item) => item.textContent = String(count));
      if (toast) {
        toast.querySelector('span').textContent = button.dataset.add;
        toast.classList.add('is-visible');
        window.setTimeout(() => toast.classList.remove('is-visible'), 2600);
      }
      button.textContent = 'Added';
      window.setTimeout(() => button.textContent = button.dataset.label || 'Add to bag', 1500);
    });
  });

  document.querySelectorAll('[data-filter]').forEach((button) => {
    button.addEventListener('click', () => {
      document.querySelectorAll('[data-filter]').forEach((item) => item.classList.remove('is-active'));
      button.classList.add('is-active');
      const filter = button.dataset.filter;
      document.querySelectorAll('[data-medium]').forEach((item) => {
        item.hidden = filter !== 'all' && item.dataset.medium !== filter;
      });
    });
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    setPanel(menu, false, menuButton);
    setPanel(bagPanel, false, bag);
  });
});
