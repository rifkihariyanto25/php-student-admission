document.addEventListener('submit', e => {
  const pesan = e.target.dataset.konfirmasi;
  if (pesan && !confirm(pesan)) e.preventDefault();
});
document.querySelectorAll('[data-cetak]').forEach(t => { t.hidden = false; t.addEventListener('click', () => window.print()); });
