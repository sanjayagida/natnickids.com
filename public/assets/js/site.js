document.addEventListener('DOMContentLoaded', () => {
  // Mobile menu toggle
  const toggle = document.querySelector('[data-nav-toggle]');
  const nav = document.querySelector('[data-nav]');
  if (toggle && nav) {
    const closeNav = () => {
      nav.classList.remove('open');
      toggle.setAttribute('aria-expanded', 'false');
      toggle.innerHTML = '&#9776;';
    };
    toggle.addEventListener('click', (e) => {
      e.stopPropagation();
      const open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      toggle.innerHTML = open ? '&times;' : '&#9776;';
    });
    document.addEventListener('click', (e) => {
      if (nav.classList.contains('open') && !nav.contains(e.target) && !toggle.contains(e.target)) {
        closeNav();
      }
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && nav.classList.contains('open')) closeNav();
    });
    nav.querySelectorAll('a').forEach((a) => a.addEventListener('click', closeNav));
  }

  // Book gallery thumbnail switcher
  const mainImg = document.getElementById('gallery-main-img');
  if (mainImg) {
    document.querySelectorAll('[data-thumb]').forEach((btn) => {
      btn.addEventListener('click', () => {
        mainImg.src = btn.dataset.full || btn.dataset.thumb;
        mainImg.removeAttribute('srcset');
        document.querySelectorAll('[data-thumb]').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
      });
    });
  }

  // Saved address selector on Checkout
  document.querySelectorAll('[data-saved-address]').forEach((card) => {
    card.addEventListener('click', () => {
      document.querySelectorAll('[data-saved-address]').forEach((c) => c.classList.remove('selected'));
      card.classList.add('selected');
      const d = JSON.parse(card.dataset.savedAddress || '{}');
      const setVal = (name, val) => {
        const el = document.querySelector(`[name="${name}"]`);
        if (el && val !== undefined) el.value = val;
      };
      setVal('name', d.recipient_name);
      setVal('phone', d.phone);
      setVal('address', d.address_line);
      setVal('district', d.district);
      setVal('city', d.city);
      setVal('province', d.province);
      setVal('postal_code', d.postal_code);
      const saveCb = document.querySelector('[name="save_address"]');
      if (saveCb) saveCb.checked = false;
    });
  });
});
