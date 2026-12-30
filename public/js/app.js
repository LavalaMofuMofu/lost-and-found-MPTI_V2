// Komponen Alpine: kompresi foto di browser, draf formulir, dan kamera serah-terima.
const LIMIT = 1024 * 1024;
const MAX_INPUT = 15 * LIMIT;

async function decodeImage(source) {
  if (typeof createImageBitmap === 'function') {
    try {
      return await createImageBitmap(source, { imageOrientation: 'from-image' });
    } catch {
      try {
        return await createImageBitmap(source);
      } catch { /* lanjut ke fallback <img> */ }
    }
  }
  const url = URL.createObjectURL(source);
  try {
    return await new Promise((resolve, reject) => {
      const img = new Image();
      img.onload = () => resolve(img);
      img.onerror = () => reject(new Error('Format tidak didukung'));
      img.src = url;
    });
  } finally {
    URL.revokeObjectURL(url);
  }
}

async function compress(source, name = 'foto.jpg') {
  const bitmap = await decodeImage(source);
  const bw = bitmap.width || bitmap.naturalWidth;
  const bh = bitmap.height || bitmap.naturalHeight;
  try {
    for (const [side, quality] of [[1600, 0.82], [1280, 0.75], [1024, 0.68], [800, 0.6], [640, 0.52]]) {
      const ratio = Math.min(1, side / Math.max(bw, bh));
      const canvas = document.createElement('canvas');
      canvas.width = Math.max(1, Math.round(bw * ratio));
      canvas.height = Math.max(1, Math.round(bh * ratio));
      const ctx = canvas.getContext('2d');
      ctx.fillStyle = '#ffffff';
      ctx.fillRect(0, 0, canvas.width, canvas.height);
      ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
      const blob = await new Promise((ok) => canvas.toBlob(ok, 'image/jpeg', quality));
      if (blob && blob.size <= LIMIT) return new File([blob], name, { type: 'image/jpeg' });
    }
  } finally {
    if (typeof bitmap.close === 'function') bitmap.close();
  }
  throw new Error('Foto terlalu besar');
}

function setFile(input, file) {
  if (typeof DataTransfer === 'undefined') return false;
  try {
    const dt = new DataTransfer();
    dt.items.add(file);
    input.files = dt.files;
    return input.files.length > 0;
  } catch {
    return false;
  }
}

const isSupportedUpload = (file) => /^image\/(jpe?g|png|webp)$/i.test(file.type) || /\.(jpe?g|png|webp)$/i.test(file.name || '');
const size = (n) => (n > LIMIT ? `${(n / LIMIT).toFixed(1).replace('.', ',')} MB` : `${Math.max(1, Math.round(n / 1024))} KB`);
const draftKey = (k) => `draf-${k}`;

window.clearDraft = (kind) => { try { localStorage.removeItem(draftKey(kind)); } catch { /* penyimpanan diblokir */ } };

document.addEventListener('alpine:init', () => {
  Alpine.data('photoField', () => ({
    preview: null, info: '', error: '',
    async pick(e) {
      const input = e.target;
      const file = input.files[0];
      if (!file) return;
      this.error = ''; this.info = ''; this.preview = null;
      if (file.size > MAX_INPUT) { this.error = 'Ukuran foto maksimal 15 MB.'; input.value = ''; return; }
      try {
        const small = await compress(file);
        if (setFile(input, small)) {
          this.preview = URL.createObjectURL(small);
          this.info = `Foto dikecilkan dari ${size(file.size)} menjadi ${size(small.size)}.`;
        } else if (isSupportedUpload(file)) {
          this.preview = URL.createObjectURL(file);
          this.info = `Foto siap dikirim (${size(file.size)}).`;
        } else {
          input.value = '';
          this.error = 'Format berkas tidak didukung, silakan gunakan foto JPG, PNG, atau WebP.';
        }
      } catch {
        if (isSupportedUpload(file) && file.size <= MAX_INPUT) {
          this.preview = URL.createObjectURL(file);
          this.info = `Foto siap dikirim (${size(file.size)}).`;
        } else {
          input.value = '';
          this.error = 'Format berkas tidak didukung, silakan gunakan foto JPG, PNG, atau WebP.';
        }
      }
    },
  }));

  Alpine.data('reportForm', (kind, { category, valuable }) => ({
    category, busy: false, offline: false,
    get isValuable() { return valuable.includes(String(this.category)); },
    init() {
      let draft = null;
      try { draft = JSON.parse(localStorage.getItem(draftKey(kind))); } catch { /* abaikan */ }
      if (!draft || this.category) return; // isian dari server lebih baru daripada draf
      for (const [name, value] of Object.entries(draft)) {
        const el = this.$root.elements[name];
        if (el && value && el.type !== 'file') el.value = value;
      }
      this.category = draft.category_id || '';
    },
    save() {
      const data = Object.fromEntries([...new FormData(this.$root)].filter(([k, v]) => typeof v === 'string' && !['_token', 'website', 'hidden_attributes'].includes(k)));
      try { localStorage.setItem(draftKey(kind), JSON.stringify(data)); } catch { /* abaikan */ }
    },
    send(e) {
      this.offline = !navigator.onLine;
      if (this.offline) { e.preventDefault(); this.save(); return; }
      this.busy = true;
    },
  }));

  Alpine.data('cameraField', () => ({
    live: false, shot: null, needPhoto: false, stream: null, message: 'Menyalakan kamera…',
    async start() {
      try {
        this.stream = await navigator.mediaDevices.getUserMedia({ video: { width: { ideal: 1280 } }, audio: false });
        this.$refs.video.srcObject = this.stream;
        this.live = true;
      } catch {
        this.message = 'Kamera peramban tidak aktif. Unggah foto dari perangkat.';
      }
    },
    stop() { this.stream?.getTracks().forEach((t) => t.stop()); },
    async use(source) {
      const file = await compress(source, 'serah-terima.jpg');
      setFile(this.$refs.file, file);
      this.shot = URL.createObjectURL(file);
      this.needPhoto = false;
    },
    async snap() {
      const v = this.$refs.video;
      const c = document.createElement('canvas');
      c.width = v.videoWidth; c.height = v.videoHeight;
      c.getContext('2d').drawImage(v, 0, 0);
      await this.use(await new Promise((ok) => c.toBlob(ok, 'image/jpeg', 0.92)));
    },
    async fromFile(e) {
      const file = e.target.files[0];
      if (!file) return;
      if (file.size > MAX_INPUT) { e.target.value = ''; this.message = 'Ukuran foto maksimal 15 MB.'; return; }
      try {
        await this.use(file);
      } catch {
        if (isSupportedUpload(file)) {
          this.shot = URL.createObjectURL(file);
          this.needPhoto = false;
        } else {
          e.target.value = '';
          this.message = 'Foto tidak dapat dibaca. Gunakan JPG, PNG, atau WebP.';
        }
      }
    },
    retake() { this.shot = null; this.$refs.file.value = ''; },
  }));

  Alpine.data('onboardingGuide', (autoOpen, total) => ({
    open: false, step: 0, total, _scrollY: 0, _locked: false,
    init() {
      this.$watch('open', (val) => this.lockScroll(val));
      if (!autoOpen) return;
      try {
        if (!localStorage.getItem('lf_onboarded_v1')) this.open = true;
      } catch {
        this.open = true;
      }
      this.lockScroll(this.open);
    },
    lockScroll(locked) {
      if (locked && !this._locked) {
        this._locked = true;
        this._scrollY = window.scrollY || window.pageYOffset || 0;
        const gap = Math.max(0, window.innerWidth - document.documentElement.clientWidth);
        document.documentElement.style.overflow = 'hidden';
        document.documentElement.style.height = '100%';
        document.body.style.position = 'fixed';
        document.body.style.top = `-${this._scrollY}px`;
        document.body.style.left = '0';
        document.body.style.right = '0';
        document.body.style.width = '100%';
        document.body.style.overflow = 'hidden';
        if (gap) document.body.style.paddingRight = `${gap}px`;
      } else if (!locked && this._locked) {
        this._locked = false;
        const y = this._scrollY;
        document.documentElement.style.overflow = '';
        document.documentElement.style.height = '';
        document.body.style.position = '';
        document.body.style.top = '';
        document.body.style.left = '';
        document.body.style.right = '';
        document.body.style.width = '';
        document.body.style.overflow = '';
        document.body.style.paddingRight = '';
        window.scrollTo(0, y);
      }
    },
    blockBgScroll(e) {
      const card = this.$refs.card;
      if (!card || !card.contains(e.target) || card.scrollHeight <= card.clientHeight + 1) {
        e.preventDefault();
      }
    },
    destroy() { this.lockScroll(false); },
    next() { if (this.step < this.total - 1) this.step++; },
    prev() { if (this.step > 0) this.step--; },
    replay() { this.step = 0; this.open = true; },
    dismiss() {
      this.open = false;
      try { localStorage.setItem('lf_onboarded_v1', '1'); } catch { /* penyimpanan diblokir */ }
    },
  }));
});
