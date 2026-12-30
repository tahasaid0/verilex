// Rapor deneyimi: tarama animasyonu, mühür, renkli kalem ve paylaşılabilir sonuç kartı.
// Belge metni yalnızca metin düğümleriyle işlenir; hiçbir yere kaydedilmez veya gönderilmez.
const reducedMotion = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
const STAMP_FLAG = 'verilex-stamp'; // Yalnızca "mührü bas" işareti; metin veya skor içermez.
const stampFlag = {
  set() { try { sessionStorage.setItem(STAMP_FLAG, '1'); } catch (e) { /* animasyon isteğe bağlıdır */ } },
  take() {
    try { const on = sessionStorage.getItem(STAMP_FLAG) === '1'; sessionStorage.removeItem(STAMP_FLAG); return on; }
    catch (e) { return false; }
  }
};

// ---- Tarama animasyonu (analiz formu) ----
(() => {
  const form = document.querySelector('form[data-scan]');
  const dialog = document.getElementById('scan-dialog');
  if (!form || !dialog || typeof dialog.showModal !== 'function') return;
  stampFlag.take(); // Hata ile geri dönülen analizden kalan işareti temizle.
  const button = form.querySelector('[data-loading]');
  const buttonContent = Array.from(button.childNodes, node => node.cloneNode(true));
  const steps = Array.from(dialog.querySelectorAll('[data-scan-step]'));
  const state = document.getElementById('scan-state');
  const skip = document.getElementById('scan-skip');
  let timers = [], sent = false;
  const later = (action, delay) => timers.push(setTimeout(action, delay));
  const stop = () => { timers.forEach(clearTimeout); timers = []; };
  const restore = () => {
    stop(); sent = false; if (dialog.open) dialog.close();
    button.disabled = false; button.replaceChildren(...buttonContent.map(node => node.cloneNode(true)));
  };
  const send = () => {
    if (sent) return;
    sent = true; stop(); steps.forEach(step => { step.dataset.state = 'done'; });
    state.textContent = 'Rapor hazırlanıyor…'; skip.disabled = true;
    stampFlag.set(); form.submit();
  };
  form.addEventListener('submit', event => {
    if (event.defaultPrevented || reducedMotion()) return;
    event.preventDefault();
    document.getElementById('scan-text').textContent = document.getElementById('doc-content').value.trim().slice(0, 1100);
    steps.forEach(step => { step.dataset.state = 'idle'; });
    state.textContent = 'Sekiz kontrol sırayla uygulanıyor.'; skip.disabled = false;
    dialog.showModal();
    steps.forEach((step, index) => {
      later(() => { step.dataset.state = 'active'; if (index) steps[index - 1].dataset.state = 'done'; }, 200 + index * 260);
    });
    later(send, 200 + steps.length * 260 + 250);
  });
  skip.addEventListener('click', send);
  // Escape, gönderim başlamadıysa düzenlemeye geri döner.
  dialog.addEventListener('cancel', event => { event.preventDefault(); if (!sent) restore(); });
  addEventListener('pageshow', event => { if (event.persisted) restore(); });
})();

// ---- Mühür basma (rapor) ----
(() => {
  const seal = document.querySelector('.masthead-seal');
  if (!seal || !stampFlag.take() || reducedMotion()) return;
  const label = seal.querySelector('.ring-label strong');
  const ticks = Array.from(seal.querySelectorAll('.tick.on'));
  const score = Number(label.textContent);
  const finish = () => { label.textContent = String(score); ticks.forEach(tick => tick.classList.add('on')); };
  seal.classList.add('stamping');
  ticks.forEach(tick => tick.classList.remove('on'));
  label.textContent = '0';
  const begin = performance.now(), length = 900;
  const guard = setTimeout(finish, length + 600); // Arka plandaki sekmede de doğru skor görünür.
  const frame = now => {
    const progress = Math.min(1, Math.max(0, now - begin) / length), shown = Math.round(score * (1 - (1 - progress) ** 3));
    label.textContent = String(shown);
    ticks.forEach((tick, index) => tick.classList.toggle('on', index < shown));
    if (progress < 1) requestAnimationFrame(frame); else { clearTimeout(guard); finish(); }
  };
  requestAnimationFrame(frame);
})();

// ---- Renkli kalem (rapor kaynak metni) ----
(() => {
  const source = document.getElementById('report-source-content');
  const toggle = document.getElementById('pen-toggle');
  if (!source || !toggle) return;
  const original = source.textContent;
  const notes = document.getElementById('pen-notes');
  const legend = document.getElementById('pen-legend');
  const tools = document.getElementById('source-evidence-status');
  const names = { found: 'Bulgu var', partial: 'Kısmi bulgu', missing: 'Olumlu kanıt sayılmadı' };
  const rank = { found: 3, partial: 2, missing: 1 };

  // Boşluk farklarını yok sayarak eşleştir, sonra özgün konumlara dön.
  const normalize = text => {
    let value = ''; const starts = [], ends = [];
    for (let i = 0; i < text.length; i++) {
      if (/\s/u.test(text[i])) {
        if (value.endsWith(' ')) { ends[ends.length - 1] = i + 1; continue; }
        value += ' ';
      } else value += text[i];
      starts.push(i); ends.push(i + 1);
    }
    return { value, starts, ends };
  };
  const haystack = normalize(original);
  const ranges = [];
  document.querySelectorAll('#findings-panel .criterion').forEach(criterion => {
    const base = {
      criterion, number: criterion.querySelector('.criterion-number').textContent.trim(),
      title: criterion.querySelector('.criterion-title strong').textContent.trim()
    };
    criterion.querySelectorAll('.criterion-body blockquote').forEach(quote => {
      const needle = normalize(quote.textContent).value.trim();
      const item = { ...base, status: rank[quote.dataset.strength] ? quote.dataset.strength : 'partial' };
      for (let at = needle ? haystack.value.indexOf(needle) : -1; at !== -1; at = haystack.value.indexOf(needle, at + needle.length)) {
        ranges.push({ start: haystack.starts[at], end: haystack.ends[at + needle.length - 1], item });
      }
    });
  });
  const edges = [...new Set([0, original.length, ...ranges.flatMap(range => [range.start, range.end])])].sort((a, b) => a - b);
  const pieces = edges.slice(0, -1).map((start, index) => {
    const end = edges[index + 1];
    const items = [...new Set(ranges.filter(range => range.start <= start && range.end >= end).map(range => range.item))];
    items.sort((a, b) => rank[b.status] - rank[a.status] || a.number.localeCompare(b.number));
    return { text: original.slice(start, end), items };
  });

  const paint = () => {
    const fragment = document.createDocumentFragment();
    pieces.forEach(piece => {
      if (!piece.items.length || !piece.text.trim()) { fragment.append(document.createTextNode(piece.text)); return; }
      const mark = document.createElement('mark');
      mark.className = `pen ${piece.items[0].status}`;
      mark.textContent = piece.text;
      mark.dataset.no = piece.items.map(item => item.number).join('·');
      mark.title = piece.items.map(item => `${item.number} ${item.title}: ${names[item.status]}`).join('\n');
      mark.addEventListener('click', () => {
        if (String(getSelection())) return; // Metin seçerken bulguya atlama.
        document.querySelector('.report-view-switch:not([hidden]) [data-report-pane="findings"]')?.click();
        const target = piece.items[0].criterion;
        target.open = true;
        target.scrollIntoView({ block: 'center', behavior: reducedMotion() ? 'instant' : 'smooth' });
        target.querySelector('summary').focus({ preventScroll: true });
      });
      fragment.append(mark);
    });
    source.replaceChildren(fragment);
  };
  const render = on => {
    toggle.setAttribute('aria-pressed', String(on));
    legend.hidden = !on; if (notes) notes.hidden = !on;
    tools.hidden = true;
    if (on) paint(); else source.textContent = original;
  };
  toggle.hidden = false;
  toggle.addEventListener('click', () => render(toggle.getAttribute('aria-pressed') !== 'true'));
  // Tek kanıt vurgusu kaldırılınca kalem işaretleri geri gelir.
  source.addEventListener('evidence-cleared', () => { if (toggle.getAttribute('aria-pressed') === 'true') paint(); });
  render(true);
})();

// ---- Paylaşılabilir sonuç kartı ----
(() => {
  const open = document.getElementById('open-share-card');
  const dialog = document.getElementById('share-dialog');
  if (!open || !dialog) return;
  const canvas = document.getElementById('share-canvas');
  const showTitle = document.getElementById('share-title');
  const feedback = document.getElementById('share-feedback');
  const shareButton = document.getElementById('share-send');
  const data = JSON.parse(open.dataset.card);
  const W = canvas.width, H = canvas.height;
  const color = { petrol: '#0f3940', line: 'rgba(255,255,255,.06)', gold: '#e3b862', soft: '#a3c0ba', sheet: '#ffffff', ink: '#13262b', rule: '#d5dfdb', found: '#1b7547', partial: '#9a5306', missing: '#b0213a' };
  const tone = { good: '#5cc792', medium: '#e3b862', low: '#ff9aa6' }[data.tone];
  const font = (weight, size) => `${weight} ${size}px Manrope, "Segoe UI", sans-serif`;

  const lines = (g, text, width, max) => {
    const out = []; let line = '';
    // Çok uzun tek kelimeler de karttan taşmamalı.
    const words = text.split(/\s+/).flatMap(word => g.measureText(word).width > width ? word.match(/.{1,18}/gu) : [word]);
    words.forEach(word => {
      const next = line ? `${line} ${word}` : word;
      if (line && g.measureText(next).width > width) { out.push(line); line = word; } else line = next;
    });
    if (line) out.push(line);
    if (out.length > max) {
      out.length = max;
      while (g.measureText(out[max - 1] + '…').width > width) out[max - 1] = out[max - 1].slice(0, -1);
      out[max - 1] = out[max - 1].trimEnd() + '…';
    }
    return out;
  };
  const statusMark = (g, status, x, y) => {
    g.lineWidth = 3; g.lineCap = 'round'; g.lineJoin = 'round';
    g.beginPath(); g.arc(x, y, 16, 0, Math.PI * 2);
    g.fillStyle = g.strokeStyle = color[status];
    if (status === 'found') { g.fill(); g.strokeStyle = '#fff'; } else g.stroke();
    g.beginPath();
    if (status === 'found') { g.moveTo(x - 7, y); g.lineTo(x - 2, y + 6); g.lineTo(x + 7, y - 6); }
    else if (status === 'partial') { g.moveTo(x - 7, y); g.lineTo(x + 7, y); }
    else { g.moveTo(x - 5, y - 5); g.lineTo(x + 5, y + 5); g.moveTo(x + 5, y - 5); g.lineTo(x - 5, y + 5); }
    g.stroke();
  };
  const draw = () => {
    const g = canvas.getContext('2d');
    g.textBaseline = 'alphabetic'; g.textAlign = 'left';
    g.fillStyle = color.petrol; g.fillRect(0, 0, W, H);
    g.strokeStyle = color.line; g.lineWidth = 2;
    for (let r = 40; r < 900; r += 14) { g.beginPath(); g.arc(W + 60, 180, r, 0, Math.PI * 2); g.stroke(); }

    g.save(); g.translate(68, 60); g.scale(1.7, 1.7);
    [['M9 2h16l11 11v22a3 3 0 0 1-3 3H9a3 3 0 0 1-3-3V5a3 3 0 0 1 3-3Z', '#2e7f8a'], ['M25 2l11 11h-8a3 3 0 0 1-3-3V2Z', '#0a2a2f'], ['M11.5 16.5h5.2l3.3 8.4 3.3-8.4h5.2L22.6 31h-5.2Z', '#fff']]
      .forEach(([path, fill]) => { g.fillStyle = fill; g.fill(new Path2D(path)); });
    g.restore();
    g.font = font(800, 46); g.fillStyle = '#fff'; g.fillText('Veri', 152, 110);
    const brand = g.measureText('Veri').width; g.fillStyle = color.gold; g.fillText('Lex', 152 + brand, 110);
    g.font = font(600, 26); g.fillStyle = color.soft; g.textAlign = 'right'; g.fillText(data.date, W - 72, 106); g.textAlign = 'left';

    g.fillStyle = color.soft; g.font = font(600, 28); g.fillText('KVKK aydınlatma metni ön denetimi', 72, 208);
    g.fillStyle = '#fff'; g.font = font(750, 46);
    lines(g, showTitle.checked ? data.title : 'Aydınlatma metni raporu', W - 144, 2).forEach((line, index) => g.fillText(line, 72, 268 + index * 56));

    const cx = 232, cy = 510;
    g.lineCap = 'round';
    for (let i = 0; i < 100; i++) {
      const angle = i / 100 * Math.PI * 2 - Math.PI / 2, inner = i % 10 ? 132 : 126;
      g.strokeStyle = i < data.score ? tone : 'rgba(255,255,255,.18)'; g.lineWidth = i < data.score ? 5 : 3;
      g.beginPath(); g.moveTo(cx + inner * Math.cos(angle), cy + inner * Math.sin(angle)); g.lineTo(cx + 150 * Math.cos(angle), cy + 150 * Math.sin(angle)); g.stroke();
    }
    g.textAlign = 'center'; g.fillStyle = '#fff'; g.font = font(800, 104); g.fillText(String(data.score), cx, cy + 28);
    g.fillStyle = color.soft; g.font = font(600, 28); g.fillText('/100', cx, cy + 74); g.textAlign = 'left';
    g.fillStyle = color.soft; g.font = font(600, 28); g.fillText('Kapsam skoru', 440, 444);
    g.fillStyle = tone; g.font = font(800, 50); g.fillText(data.label, 440, 504);
    const count = status => data.criteria.filter(item => item.status === status).length;
    g.fillStyle = '#fff'; g.font = font(600, 28);
    g.fillText(`${count('found')} bulgu var · ${count('partial')} kısmi · ${count('missing')} bulgu yok`, 440, 562);

    g.fillStyle = color.sheet; g.beginPath(); g.roundRect(56, 704, W - 112, 528, 20); g.fill();
    const labels = { found: 'Bulgu var', partial: 'Kısmi', missing: 'Bulgu yok' };
    data.criteria.forEach((item, index) => {
      const y = 737 + index * 66;
      if (index) { g.strokeStyle = color.rule; g.lineWidth = 2; g.beginPath(); g.moveTo(88, y - 33); g.lineTo(W - 88, y - 33); g.stroke(); }
      statusMark(g, item.status, 108, y);
      g.fillStyle = color.ink; g.font = font(650, 28); g.fillText(item.title, 146, y + 10);
      g.fillStyle = color[item.status]; g.font = font(700, 26); g.textAlign = 'right'; g.fillText(labels[item.status], W - 90, y + 9); g.textAlign = 'left';
    });
    g.textAlign = 'center'; g.fillStyle = color.soft; g.font = font(600, 24);
    g.fillText('Otomatik ön kontroldür; hukuki görüş veya uyumluluk belgesi değildir.', W / 2, 1294); g.textAlign = 'left';
    canvas.setAttribute('aria-label', `Sonuç kartı önizlemesi: ${showTitle.checked ? data.title + ', ' : ''}kapsam skoru ${data.score}/100, ${data.label}.`);
  };
  const toFile = () => new Promise((resolve, reject) => canvas.toBlob(blob => blob ? resolve(new File([blob], 'verilex-sonuc-karti.png', { type: 'image/png' })) : reject(new Error('blob')), 'image/png'));
  const canShare = () => {
    try { return !!navigator.canShare?.({ files: [new File([''], 'kart.png', { type: 'image/png' })] }); } catch (e) { return false; }
  };

  open.addEventListener('click', async () => {
    feedback.textContent = ''; shareButton.hidden = !canShare(); dialog.showModal();
    // Kanvas, sayfada kullanılmamış yazı ağırlıklarını kendiliğinden yüklemez.
    try { await Promise.all([600, 650, 700, 750, 800].map(weight => document.fonts.load(font(weight, 28), 'ığşİ'))); } catch (e) { /* sistem yazı tipi kullanılır */ }
    draw();
  });
  showTitle.addEventListener('change', draw);
  dialog.querySelector('[data-close-share]').addEventListener('click', () => dialog.close());
  document.getElementById('share-download').addEventListener('click', async () => {
    try {
      const file = await toFile(), link = document.createElement('a');
      link.href = URL.createObjectURL(file); link.download = file.name; link.click();
      setTimeout(() => URL.revokeObjectURL(link.href), 10000);
      feedback.textContent = 'Görsel indirildi. WhatsApp veya Instagram’dan paylaşabilirsiniz.';
    } catch (e) { feedback.textContent = 'Görsel hazırlanamadı. Sayfayı yenileyip tekrar deneyin.'; }
  });
  shareButton.addEventListener('click', async () => {
    try { await navigator.share({ files: [await toFile()], title: 'VeriLex sonuç kartı' }); }
    catch (e) { if (e.name !== 'AbortError') feedback.textContent = 'Paylaşım açılamadı. Görseli indirip elle paylaşabilirsiniz.'; }
  });
})();
