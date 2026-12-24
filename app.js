document.addEventListener('submit', e => {
  const pesan = e.target.dataset.konfirmasi;
  if (pesan && !confirm(pesan)) e.preventDefault();
});
document.querySelectorAll('[data-cetak]').forEach(t => { t.hidden = false; t.addEventListener('click', () => window.print()); });

// Tombol mode terang dan gelap.
const akar = document.documentElement;
document.querySelectorAll('[data-tema]').forEach(tombol => {
  const tulis = () => { tombol.textContent = akar.getAttribute('data-bs-theme') === 'dark' ? 'Mode terang' : 'Mode gelap'; };
  tombol.hidden = false;
  tulis();
  tombol.addEventListener('click', () => {
    const baru = akar.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
    akar.setAttribute('data-bs-theme', baru);
    try { localStorage.setItem('tema', baru); } catch (e) {}
    document.querySelectorAll('[data-tema]').forEach(t => { t.textContent = baru === 'dark' ? 'Mode terang' : 'Mode gelap'; });
  });
});

// Formulir panjang dibagi per bagian. Tanpa JavaScript semua bagian tetap tampil.
document.querySelectorAll('form[data-bertahap]').forEach(form => {
  const bagian = [...form.querySelectorAll('fieldset')];
  const kirim = form.querySelector('button[type=submit]');
  const penanda = document.createElement('ol');
  penanda.className = 'tahapan';
  bagian.forEach((f, i) => {
    const li = document.createElement('li');
    const n = document.createElement('span');
    n.textContent = i + 1;
    li.append(n, f.querySelector('legend').textContent);
    penanda.append(li);
  });
  const navigasi = document.createElement('div');
  navigasi.className = 'navigasi-tahap';
  const buat = (teks, kelas) => {
    const b = document.createElement('button');
    b.type = 'button'; b.className = 'btn ' + kelas; b.textContent = teks;
    return b;
  };
  const kembali = buat('Kembali', 'btn-garis');
  const lanjut = buat('Lanjut', '');
  navigasi.append(kembali, lanjut, kirim);
  bagian[0].before(penanda);
  form.append(navigasi);

  let kini = 0;
  const tampil = (i, fokus) => {
    kini = i;
    bagian.forEach((f, n) => { f.hidden = n !== i; });
    [...penanda.children].forEach((li, n) => {
      li.className = n < i ? 'selesai' : n === i ? 'kini' : '';
      n === i ? li.setAttribute('aria-current', 'step') : li.removeAttribute('aria-current');
    });
    kembali.hidden = i === 0;
    lanjut.hidden = i === bagian.length - 1;
    kirim.hidden = i !== bagian.length - 1;
    if (fokus) { bagian[i].querySelector('input, select, textarea').focus(); form.scrollIntoView(); }
  };
  const sahkan = () => {
    const salah = [...bagian[kini].querySelectorAll('input, select, textarea')].find(el => !el.checkValidity());
    if (salah) salah.reportValidity();
    return !salah;
  };
  lanjut.addEventListener('click', () => { if (sahkan()) tampil(kini + 1, true); });
  kembali.addEventListener('click', () => tampil(kini - 1, true));
  form.addEventListener('keydown', e => {
    if (e.key === 'Enter' && e.target.matches('input') && !lanjut.hidden) { e.preventDefault(); lanjut.click(); }
  });
  const galat = form.querySelector('fieldset .error');
  tampil(galat ? bagian.indexOf(galat.closest('fieldset')) : 0, false);
});

// Pilihan untuk melihat password yang sedang diketik.
document.querySelectorAll('form').forEach(form => {
  const isian = [...form.querySelectorAll('input[type=password]')];
  if (!isian.length) return;
  const label = document.createElement('label');
  label.className = 'lihat-sandi';
  const kotak = document.createElement('input');
  kotak.type = 'checkbox';
  kotak.addEventListener('change', () => isian.forEach(i => { i.type = kotak.checked ? 'text' : 'password'; }));
  label.append(kotak, ' Tampilkan password');
  isian[isian.length - 1].after(label);
});

// Centang semua baris dalam formulir yang sama.
document.querySelectorAll('[data-semua]').forEach(semua => {
  semua.closest('label').hidden = false;
  semua.addEventListener('change', () => [...semua.form.elements].filter(k => k.name === 'id[]').forEach(k => { k.checked = semua.checked; }));
});
