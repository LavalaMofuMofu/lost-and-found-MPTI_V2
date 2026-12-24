// Komponen Alpine: kompresi foto di browser, draf formulir, dan kamera serah-terima.
const LIMIT = 1024 * 1024;

async function compress(source, name = 'foto.jpg') {
  const bitmap = await createImageBitmap(source, { imageOrientation: 'from-image' });
  for (const [side, quality] of [[1600, 0.82], [1280, 0.75], [1024, 0.68], [800, 0.6]]) {
    const ratio = Math.min(1, side / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(bitmap.width * ratio);
    canvas.height = Math.round(bitmap.height * ratio);
    canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    const blob = await new Promise((ok) => canvas.toBlob(ok, 'image/jpeg', quality));
    if (blob && blob.size <= LIMIT) return new File([blob], name, { type: 'image/jpeg' });
  }
  throw new Error('Foto terlalu besar');
}

function setFile(input, file) {
  const dt = new DataTransfer();
  dt.items.add(file);
  input.files = dt.files;
}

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
      if (file.size > 5 * LIMIT) { this.error = 'Ukuran foto maksimal 5 MB.'; input.value = ''; return; }
      try {
        const small = await compress(file);
        setFile(input, small);
        this.preview = URL.createObjectURL(small);
        this.info = `Foto dikecilkan dari ${size(file.size)} menjadi ${size(small.size)}.`;
      } catch {
        input.value = '';
        this.error = 'Format berkas tidak didukung, silakan gunakan foto JPG atau PNG.';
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
        this.message = 'Kamera peramban tidak aktif. Unggah foto dari ponsel dinas.';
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
      try { await this.use(file); } catch { e.target.value = ''; this.message = 'Foto tidak dapat dibaca. Gunakan JPG atau PNG.'; }
    },
    retake() { this.shot = null; this.$refs.file.value = ''; },
  }));
});
