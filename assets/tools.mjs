// Metin Oluşturucu ve KVKK Akademi. Akademi yanıtları ve belge adı tarayıcıdan çıkmaz.
const save = (blob, name) => {
  const link = document.createElement('a'); link.href = URL.createObjectURL(blob); link.download = name; link.click();
  setTimeout(() => URL.revokeObjectURL(link.href), 10000);
};

(() => {
  const form = document.querySelector('.generator-form');
  if (!form) return;
  const sync = () => {
    const shares = form.querySelector('[name=transfer][value=yes]').checked;
    form.querySelector('.recipient-list').hidden = !shares;
    form.querySelectorAll('.purpose-row').forEach(row => { row.querySelector('select').disabled = !row.querySelector('input').checked; });
  };
  form.addEventListener('change', sync); sync();

  const text = document.getElementById('draft-text');
  if (!text) return;
  const feedback = document.getElementById('draft-feedback');
  document.getElementById('draft').focus();
  document.getElementById('draft-copy').addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(text.value); feedback.textContent = 'Metin panoya kopyalandı.'; }
    catch (e) { text.select(); feedback.textContent = 'Metin seçildi. Ctrl+C ile kopyalayın.'; }
  });
  document.getElementById('draft-download').addEventListener('click', () => {
    save(new Blob(['\ufeff' + text.value.replace(/\r?\n/g, '\r\n')], { type: 'text/plain;charset=utf-8' }), 'aydinlatma-metni-taslagi.txt');
    feedback.textContent = 'Taslak indirildi.';
  });
})();

(() => {
  const form = document.getElementById('quiz-form');
  if (!form) return;
  const KEY = 'verilex-academy';
  let state = { lessons: [], passed: 0 };
  try {
    const stored = JSON.parse(localStorage.getItem(KEY));
    if (stored && Array.isArray(stored.lessons)) state = { lessons: stored.lessons, passed: Number(stored.passed) || 0 };
  } catch (e) { /* bozuk veya kapalı depolama: baştan başla */ }
  const store = () => { try { localStorage.setItem(KEY, JSON.stringify(state)); } catch (e) { /* yalnızca bu ziyaret */ } };

  const lessons = [...document.querySelectorAll('[data-lesson]')];
  const show = () => {
    lessons.forEach((lesson, index) => {
      const done = state.lessons.includes(index);
      lesson.classList.toggle('done', done);
      lesson.querySelector('.lesson-state').textContent = done ? ' · okundu' : '';
      const button = lesson.querySelector('[data-finish-lesson]'); button.hidden = done;
    });
    document.getElementById('lesson-progress').textContent = `${lessons.filter((_, i) => state.lessons.includes(i)).length}/${lessons.length} ders okundu`;
  };
  lessons.forEach((lesson, index) => lesson.querySelector('[data-finish-lesson]').addEventListener('click', () => {
    state.lessons.push(index); store(); show(); lesson.open = false;
    const next = lessons.find((_, i) => !state.lessons.includes(i));
    if (next) { next.open = true; next.querySelector('summary').focus(); }
    else { document.getElementById('quiz').scrollIntoView(); form.querySelector('input').focus({ preventScroll: true }); }
  }));
  show();

  const items = [...form.querySelectorAll('.quiz-item')], pass = Number(form.dataset.pass);
  const result = document.getElementById('quiz-result'), submit = form.querySelector('[type=submit]');
  const panel = document.getElementById('certificate');
  let finished = false;
  form.addEventListener('submit', event => {
    event.preventDefault();
    if (finished) {
      finished = false; form.reset(); submit.textContent = 'Testi bitir'; result.textContent = 'Yanıtlarınız sunucuya gönderilmez.';
      items.forEach(item => { item.classList.remove('right', 'wrong'); item.querySelector('.quiz-why').hidden = true; item.querySelectorAll('input').forEach(input => { input.disabled = false; }); });
      items[0].querySelector('input').focus(); return;
    }
    let score = 0;
    items.forEach(item => {
      const right = item.querySelector('input:checked').value === item.dataset.answer; score += right;
      item.classList.add(right ? 'right' : 'wrong');
      const why = item.querySelector('.quiz-why'); why.hidden = false;
      why.querySelector('strong').textContent = right ? 'Doğru.' : `Yanlış. Doğru yanıt: ${item.querySelectorAll('label')[item.dataset.answer].textContent.trim()}.`;
      item.querySelectorAll('input').forEach(input => { input.disabled = true; });
    });
    finished = true; submit.textContent = 'Tekrar çöz';
    result.textContent = score >= pass ? `${score}/${items.length} doğru. Tebrikler, belgeniz hazır.` : `${score}/${items.length} doğru. Belge için en az ${pass} doğru gerekiyor.`;
    if (score >= pass) { state.passed = Math.max(state.passed, score); store(); openCertificate(); panel.scrollIntoView(); document.getElementById('certificate-name').focus({ preventScroll: true }); }
    else result.focus();
  });

  const canvas = document.getElementById('certificate-canvas'), name = document.getElementById('certificate-name');
  const feedback = document.getElementById('certificate-feedback');
  const font = (weight, size) => `${weight} ${size}px Manrope, "Segoe UI", sans-serif`;
  const draw = () => {
    const g = canvas.getContext('2d'), W = canvas.width, H = canvas.height;
    g.fillStyle = '#fff'; g.fillRect(0, 0, W, H);
    g.save(); g.beginPath(); g.rect(40, 40, W - 80, H - 80); g.clip(); g.strokeStyle = 'rgba(15,57,64,.07)'; g.lineWidth = 2;
    [[W, 0], [0, H]].forEach(([x, y]) => { for (let r = 60; r < 460; r += 12) { g.beginPath(); g.arc(x, y, r, 0, Math.PI * 2); g.stroke(); } });
    g.restore();
    g.strokeStyle = '#0f3940'; g.lineWidth = 10; g.strokeRect(40, 40, W - 80, H - 80);
    g.strokeStyle = '#d2a246'; g.lineWidth = 3; g.strokeRect(60, 60, W - 120, H - 120);
    g.textAlign = 'center';
    const line = (value, y, weight, size, color) => { g.font = font(weight, size); g.fillStyle = color; g.fillText(value, W / 2, y); };
    line('VeriLex · KVKK Akademi', 190, 700, 38, '#0f3940');
    line('Katılım Belgesi', 320, 800, 92, '#0f3940');
    line('Bu belge', 440, 500, 32, '#4d6266');
    const person = name.value.trim() || 'Ad Soyad';
    let size = 76; do { g.font = font(800, size); } while (g.measureText(person).width > W - 320 && (size -= 4) > 30);
    line(person, 550, 800, size, '#13262b');
    g.strokeStyle = '#d2a246'; g.lineWidth = 4; g.beginPath(); g.moveTo(W / 2 - 260, 590); g.lineTo(W / 2 + 260, 590); g.stroke();
    line('adlı katılımcının KVKK temel bilgiler testini', 670, 500, 32, '#4d6266');
    line(`${state.passed}/${items.length} doğru yanıtla tamamladığını gösterir.`, 720, 500, 32, '#4d6266');
    line(new Date().toLocaleDateString('tr-TR', { day: 'numeric', month: 'long', year: 'numeric' }), 840, 700, 34, '#0f3940');
    line('Bilgilendirme amaçlıdır; resmî sertifika veya mesleki yeterlilik belgesi değildir. Ad katılımcı tarafından yazılmıştır.', 1010, 500, 24, '#4d6266');
    canvas.setAttribute('aria-label', `Katılım belgesi önizlemesi: ${person}, ${state.passed}/${items.length} doğru`);
  };
  async function openCertificate() {
    panel.hidden = false;
    try { await Promise.all([500, 700, 800].map(weight => document.fonts.load(font(weight, 32), 'ığşİ'))); } catch (e) { /* sistem yazı tipi */ }
    draw();
  }
  name.addEventListener('input', draw);
  document.getElementById('certificate-download').addEventListener('click', () => {
    if (name.value.trim().length < 3) { feedback.textContent = 'Önce adınızı yazın.'; name.focus(); return; }
    draw();
    canvas.toBlob(blob => {
      if (!blob) { feedback.textContent = 'Belge hazırlanamadı. Tekrar deneyin.'; return; }
      save(blob, 'verilex-kvkk-akademi-belgesi.png'); feedback.textContent = 'Belge indirildi.';
    }, 'image/png');
  });
  if (state.passed >= pass) openCertificate();
})();
