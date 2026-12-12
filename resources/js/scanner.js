/*
 * Document scanner: camera capture, automatic edge detection, perspective crop,
 * enhancement filters, page ordering, PDF combine and on-device OCR (Bangla + English).
 * Everything runs in the browser, so it works on cheap shared hosting.
 */
import Sortable from 'sortablejs';

const MAX_SIDE = 2400; // longest side kept from the camera
const OUT_MAX = 2000; // longest side of a processed page
const t = (bn, en) => (window.CD && window.CD.locale === 'en' ? en : bn);

function loadImage(src) {
    return new Promise((resolve, reject) => {
        const img = new Image();
        img.onload = () => resolve(img);
        img.onerror = reject;
        img.src = src;
    });
}

function canvasFor(w, h) {
    const c = document.createElement('canvas');
    c.width = w;
    c.height = h;
    return c;
}

/** Downscale any image/video frame to a JPEG data URL. */
function toDataUrl(source, sw, sh, max = MAX_SIDE, quality = 0.92) {
    const ratio = Math.min(1, max / Math.max(sw, sh));
    const c = canvasFor(Math.round(sw * ratio), Math.round(sh * ratio));
    c.getContext('2d').drawImage(source, 0, 0, c.width, c.height);
    return c.toDataURL('image/jpeg', quality);
}

function fullCorners(w, h) {
    return [
        { x: 0, y: 0 },
        { x: w, y: 0 },
        { x: w, y: h },
        { x: 0, y: h },
    ];
}

/**
 * Find the page: Otsu threshold on a small copy, take the largest bright
 * region and use its extreme points as the four corners.
 */
export function detectCorners(img) {
    const W = img.naturalWidth || img.width;
    const H = img.naturalHeight || img.height;
    const ratio = Math.min(1, 360 / Math.max(W, H));
    const w = Math.max(8, Math.round(W * ratio));
    const h = Math.max(8, Math.round(H * ratio));
    const c = canvasFor(w, h);
    const ctx = c.getContext('2d', { willReadFrequently: true });
    ctx.filter = 'blur(2px)';
    ctx.drawImage(img, 0, 0, w, h);
    const px = ctx.getImageData(0, 0, w, h).data;
    const gray = new Uint8Array(w * h);
    const hist = new Array(256).fill(0);
    for (let i = 0; i < w * h; i++) {
        const g = (px[i * 4] * 299 + px[i * 4 + 1] * 587 + px[i * 4 + 2] * 114) / 1000;
        gray[i] = g;
        hist[gray[i]]++;
    }
    // Otsu threshold
    const total = w * h;
    let sum = 0;
    for (let i = 0; i < 256; i++) sum += i * hist[i];
    let sumB = 0;
    let wB = 0;
    let best = 0;
    let threshold = 128;
    for (let i = 0; i < 256; i++) {
        wB += hist[i];
        if (!wB) continue;
        const wF = total - wB;
        if (!wF) break;
        sumB += i * hist[i];
        const mB = sumB / wB;
        const mF = (sum - sumB) / wF;
        const between = wB * wF * (mB - mF) * (mB - mF);
        if (between > best) {
            best = between;
            threshold = i;
        }
    }
    // Largest connected bright region (4-neighbour flood fill)
    const label = new Int32Array(w * h);
    const stack = new Int32Array(w * h);
    let bestLabel = 0;
    let bestSize = 0;
    let next = 0;
    for (let start = 0; start < w * h; start++) {
        if (label[start] || gray[start] <= threshold) continue;
        next++;
        let size = 0;
        let sp = 0;
        stack[sp++] = start;
        label[start] = next;
        while (sp) {
            const p = stack[--sp];
            size++;
            const x = p % w;
            const y = (p - x) / w;
            const nb = [x > 0 ? p - 1 : -1, x < w - 1 ? p + 1 : -1, y > 0 ? p - w : -1, y < h - 1 ? p + w : -1];
            for (const q of nb) {
                if (q >= 0 && !label[q] && gray[q] > threshold) {
                    label[q] = next;
                    stack[sp++] = q;
                }
            }
        }
        if (size > bestSize) {
            bestSize = size;
            bestLabel = next;
        }
    }
    if (bestSize < total * 0.12 || bestSize > total * 0.98) return fullCorners(W, H);
    let tl = [0, 0, Infinity];
    let br = [0, 0, -Infinity];
    let tr = [0, 0, -Infinity];
    let bl = [0, 0, Infinity];
    for (let p = 0; p < w * h; p++) {
        if (label[p] !== bestLabel) continue;
        const x = p % w;
        const y = (p - x) / w;
        const s = x + y;
        const d = x - y;
        if (s < tl[2]) tl = [x, y, s];
        if (s > br[2]) br = [x, y, s];
        if (d > tr[2]) tr = [x, y, d];
        if (d < bl[2]) bl = [x, y, d];
    }
    const up = (p) => ({ x: Math.min(W, Math.max(0, p[0] / ratio)), y: Math.min(H, Math.max(0, p[1] / ratio)) });
    return [up(tl), up(tr), up(br), up(bl)];
}

/** Solve the 3x3 homography that maps the unit rectangle (w x h) onto quad q. */
function homography(w, h, q) {
    // Map (0,0),(w,0),(w,h),(0,h) -> q[0..3]
    const src = [
        [0, 0],
        [w, 0],
        [w, h],
        [0, h],
    ];
    const A = [];
    const b = [];
    for (let i = 0; i < 4; i++) {
        const [x, y] = src[i];
        const { x: u, y: v } = q[i];
        A.push([x, y, 1, 0, 0, 0, -u * x, -u * y]);
        b.push(u);
        A.push([0, 0, 0, x, y, 1, -v * x, -v * y]);
        b.push(v);
    }
    // Gaussian elimination
    const n = 8;
    for (let col = 0; col < n; col++) {
        let piv = col;
        for (let r = col + 1; r < n; r++) if (Math.abs(A[r][col]) > Math.abs(A[piv][col])) piv = r;
        [A[col], A[piv]] = [A[piv], A[col]];
        [b[col], b[piv]] = [b[piv], b[col]];
        const d = A[col][col] || 1e-12;
        for (let r = 0; r < n; r++) {
            if (r === col) continue;
            const f = A[r][col] / d;
            if (!f) continue;
            for (let k = col; k < n; k++) A[r][k] -= f * A[col][k];
            b[r] -= f * b[col];
        }
    }
    const hm = b.map((v, i) => v / A[i][i]);
    return [...hm, 1];
}

const dist = (a, b) => Math.hypot(a.x - b.x, a.y - b.y);

/** Straighten the quad from the source image into a flat page canvas. */
export function warp(img, q) {
    const W = img.naturalWidth || img.width;
    const H = img.naturalHeight || img.height;
    let w = Math.max(dist(q[0], q[1]), dist(q[3], q[2]));
    let h = Math.max(dist(q[0], q[3]), dist(q[1], q[2]));
    const r = Math.min(1, OUT_MAX / Math.max(w, h));
    w = Math.max(10, Math.round(w * r));
    h = Math.max(10, Math.round(h * r));
    const srcC = canvasFor(W, H);
    const sctx = srcC.getContext('2d', { willReadFrequently: true });
    sctx.drawImage(img, 0, 0);
    const src = sctx.getImageData(0, 0, W, H).data;
    const out = canvasFor(w, h);
    const octx = out.getContext('2d');
    const dst = octx.createImageData(w, h);
    const m = homography(w, h, q);
    const d = dst.data;
    for (let y = 0; y < h; y++) {
        for (let x = 0; x < w; x++) {
            const den = m[6] * x + m[7] * y + 1;
            let sx = (m[0] * x + m[1] * y + m[2]) / den;
            let sy = (m[3] * x + m[4] * y + m[5]) / den;
            sx = Math.min(W - 1.001, Math.max(0, sx));
            sy = Math.min(H - 1.001, Math.max(0, sy));
            const x0 = sx | 0;
            const y0 = sy | 0;
            const fx = sx - x0;
            const fy = sy - y0;
            const i00 = (y0 * W + x0) * 4;
            const i10 = i00 + 4;
            const i01 = i00 + W * 4;
            const i11 = i01 + 4;
            const o = (y * w + x) * 4;
            for (let c = 0; c < 3; c++) {
                const top = src[i00 + c] * (1 - fx) + src[i10 + c] * fx;
                const bot = src[i01 + c] * (1 - fx) + src[i11 + c] * fx;
                d[o + c] = top * (1 - fy) + bot * fy;
            }
            d[o + 3] = 255;
        }
    }
    octx.putImageData(dst, 0, 0);
    return out;
}

/** Enhancement filters: magic colour, grayscale, black & white (adaptive). */
export function applyFilter(canvas, filter) {
    if (filter === 'original') return canvas;
    const w = canvas.width;
    const h = canvas.height;
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    const img = ctx.getImageData(0, 0, w, h);
    const d = img.data;
    const n = w * h;
    const lum = new Uint8ClampedArray(n);
    const hist = new Array(256).fill(0);
    for (let i = 0; i < n; i++) {
        lum[i] = (d[i * 4] * 299 + d[i * 4 + 1] * 587 + d[i * 4 + 2] * 114) / 1000;
        hist[lum[i]]++;
    }
    const pct = (p) => {
        let acc = 0;
        for (let i = 0; i < 256; i++) {
            acc += hist[i];
            if (acc >= n * p) return i;
        }
        return 255;
    };
    if (filter === 'bw') {
        // Bradley adaptive threshold with an integral image
        const integral = new Float64Array((w + 1) * (h + 1));
        for (let y = 1; y <= h; y++) {
            let row = 0;
            for (let x = 1; x <= w; x++) {
                row += lum[(y - 1) * w + (x - 1)];
                integral[y * (w + 1) + x] = integral[(y - 1) * (w + 1) + x] + row;
            }
        }
        const s = Math.max(8, Math.round(w / 16));
        const half = s >> 1;
        for (let y = 0; y < h; y++) {
            const y1 = Math.max(0, y - half);
            const y2 = Math.min(h, y + half + 1);
            for (let x = 0; x < w; x++) {
                const x1 = Math.max(0, x - half);
                const x2 = Math.min(w, x + half + 1);
                const count = (x2 - x1) * (y2 - y1);
                const sum = integral[y2 * (w + 1) + x2] - integral[y1 * (w + 1) + x2] - integral[y2 * (w + 1) + x1] + integral[y1 * (w + 1) + x1];
                const v = lum[y * w + x] * count < sum * 0.88 ? 0 : 255;
                const o = (y * w + x) * 4;
                d[o] = d[o + 1] = d[o + 2] = v;
            }
        }
    } else {
        const lo = pct(0.02);
        const hi = Math.max(lo + 20, pct(0.9));
        const scale = 255 / (hi - lo);
        for (let i = 0; i < n; i++) {
            const o = i * 4;
            if (filter === 'gray') {
                const v = (lum[i] - lo) * scale;
                d[o] = d[o + 1] = d[o + 2] = v;
            } else {
                // magic: stretch levels, push paper to white, keep a little more colour
                for (let c = 0; c < 3; c++) d[o + c] = (d[o + c] - lo) * scale;
                const avg = (d[o] + d[o + 1] + d[o + 2]) / 3;
                for (let c = 0; c < 3; c++) d[o + c] = avg + (d[o + c] - avg) * 1.25;
            }
        }
    }
    ctx.putImageData(img, 0, 0);
    return canvas;
}

async function processPage(page) {
    const img = await loadImage(page.original);
    const out = applyFilter(warp(img, page.corners), page.filter);
    page.width = out.width;
    page.height = out.height;
    page.processed = out.toDataURL('image/jpeg', page.filter === 'bw' ? 0.8 : 0.85);
    return page;
}

let seq = 0;

export function scanner({ uploadUrl, caseId }) {
    return {
        step: 'capture',
        streaming: false,
        cameraError: '',
        pages: [],
        editing: null,
        editingIndex: -1,
        returnTo: 'capture',
        corners: [],
        scale: 1,
        cropReady: false,
        filter: 'magic',
        busy: false,
        progress: 0,
        message: '',
        error: '',
        ocr: false,
        title: '',
        folder: 'General',
        tags: '',
        shared: false,
        stream: null,
        dragging: -1,

        init() {
            Sortable.create(this.$refs.pageList, {
                animation: 150,
                draggable: '[data-id]',
                delay: 150,
                delayOnTouchOnly: true,
                onEnd: (evt) => {
                    const from = evt.oldDraggableIndex;
                    const to = evt.newDraggableIndex;
                    if (from === to) return;
                    // Put the DOM back; Alpine re-renders from the array.
                    const parent = evt.from;
                    parent.removeChild(evt.item);
                    const ref = parent.querySelectorAll('[data-id]')[from];
                    parent.insertBefore(evt.item, ref || null);
                    const [moved] = this.pages.splice(from, 1);
                    this.pages.splice(to, 0, moved);
                },
            });
            window.addEventListener('pointermove', (e) => this.dragMove(e));
            window.addEventListener('pointerup', () => (this.dragging = -1));
            window.addEventListener('resize', () => this.step === 'edit' && this.layoutCrop());
            window.addEventListener('beforeunload', () => this.stopCamera());
        },

        async startCamera() {
            this.cameraError = '';
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                this.cameraError = t('এই ব্রাউজারে ক্যামেরা খোলা যাচ্ছে না। "ছবি বাছাই করুন" ব্যবহার করুন।', 'This browser cannot open the camera. Use "Choose photos".');
                return;
            }
            try {
                this.stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: 'environment' }, width: { ideal: 2560 }, height: { ideal: 1920 } },
                    audio: false,
                });
                this.$refs.video.srcObject = this.stream;
                await this.$refs.video.play().catch(() => {});
                this.streaming = true;
            } catch (e) {
                this.cameraError = t('ক্যামেরা চালু হয়নি। অনুমতি দিন অথবা "ছবি বাছাই করুন" ব্যবহার করুন।', 'Camera did not start. Allow camera access or use "Choose photos".');
            }
        },

        stopCamera() {
            if (this.stream) this.stream.getTracks().forEach((tr) => tr.stop());
            this.stream = null;
            this.streaming = false;
        },

        async newPageFrom(dataUrl) {
            const img = await loadImage(dataUrl);
            return { id: ++seq, original: dataUrl, processed: '', corners: detectCorners(img), filter: 'magic', width: 0, height: 0 };
        },

        async snap() {
            const v = this.$refs.video;
            if (!v.videoWidth) return;
            this.busy = true;
            this.message = t('ছবি প্রস্তুত হচ্ছে…', 'Preparing photo…');
            const page = await this.newPageFrom(toDataUrl(v, v.videoWidth, v.videoHeight));
            this.busy = false;
            this.openEditor(page, -1, 'capture');
        },

        async fromFiles(e) {
            const files = [...(e.target.files || [])].filter((f) => f.type.startsWith('image/'));
            e.target.value = '';
            if (!files.length) return;
            this.busy = true;
            for (let i = 0; i < files.length; i++) {
                this.message = t(`ছবি ${window.cdNum(i + 1)}/${window.cdNum(files.length)} প্রস্তুত হচ্ছে…`, `Preparing photo ${i + 1}/${files.length}…`);
                const url = URL.createObjectURL(files[i]);
                try {
                    const img = await loadImage(url);
                    const page = await this.newPageFrom(toDataUrl(img, img.naturalWidth, img.naturalHeight));
                    await processPage(page);
                    this.pages.push(page);
                } catch (err) {
                    this.error = t('একটি ছবি পড়া যায়নি।', 'One photo could not be read.');
                } finally {
                    URL.revokeObjectURL(url);
                }
            }
            this.busy = false;
            this.stopCamera();
            this.step = 'review';
        },

        openEditor(page, index, returnTo) {
            this.editing = { ...page, corners: page.corners.map((c) => ({ ...c })) };
            this.editingIndex = index;
            this.returnTo = returnTo;
            this.filter = page.filter;
            this.cropReady = false;
            this.step = 'edit';
            this.$nextTick(() => this.layoutCrop());
        },

        layoutCrop() {
            const img = this.$refs.cropImg;
            if (!img || !img.naturalWidth || !this.editing) return;
            this.scale = img.clientWidth / img.naturalWidth;
            this.corners = this.editing.corners;
            this.cropReady = this.scale > 0;
        },

        polyPoints() {
            return this.corners.map((p) => `${p.x * this.scale},${p.y * this.scale}`).join(' ');
        },

        dragStart(i, e) {
            this.dragging = i;
            if (e.target.setPointerCapture) {
                try {
                    e.target.setPointerCapture(e.pointerId);
                } catch (err) {}
            }
        },

        dragMove(e) {
            if (this.dragging < 0 || !this.editing) return;
            const rect = this.$refs.cropBox.getBoundingClientRect();
            const img = this.$refs.cropImg;
            const x = Math.min(img.naturalWidth, Math.max(0, (e.clientX - rect.left) / this.scale));
            const y = Math.min(img.naturalHeight, Math.max(0, (e.clientY - rect.top) / this.scale));
            this.corners[this.dragging] = { x, y };
        },

        async autoDetect() {
            const img = this.$refs.cropImg;
            if (!img.naturalWidth) return;
            this.corners = detectCorners(img);
            this.editing.corners = this.corners;
        },

        resetCorners() {
            const img = this.$refs.cropImg;
            this.corners = fullCorners(img.naturalWidth, img.naturalHeight);
            this.editing.corners = this.corners;
        },

        async rotateEditing() {
            const img = await loadImage(this.editing.original);
            const c = canvasFor(img.naturalHeight, img.naturalWidth);
            const ctx = c.getContext('2d');
            ctx.translate(c.width, 0);
            ctx.rotate(Math.PI / 2);
            ctx.drawImage(img, 0, 0);
            this.editing.original = c.toDataURL('image/jpeg', 0.92);
            const rotated = await loadImage(this.editing.original);
            this.editing.corners = detectCorners(rotated);
            this.cropReady = false;
            // the <img> @load handler re-runs layoutCrop()
        },

        cancelEdit() {
            this.editing = null;
            this.step = this.returnTo === 'capture' ? 'capture' : 'review';
        },

        async applyEdit() {
            this.busy = true;
            this.message = t('পাতা সোজা ও পরিষ্কার করা হচ্ছে…', 'Straightening and cleaning the page…');
            await new Promise((r) => setTimeout(r, 30));
            try {
                const page = { ...this.editing, corners: this.corners.map((c) => ({ ...c })), filter: this.filter };
                await processPage(page);
                if (this.editingIndex >= 0) this.pages.splice(this.editingIndex, 1, page);
                else this.pages.push(page);
                this.editing = null;
                this.step = this.returnTo === 'capture' && this.streaming ? 'capture' : 'review';
            } catch (e) {
                this.error = e.message;
            }
            this.busy = false;
        },

        editPage(i) {
            this.openEditor(this.pages[i], i, 'review');
        },

        removePage(i) {
            this.pages.splice(i, 1);
        },

        async runOcr() {
            const { createWorker } = await import('tesseract.js');
            let current = 0;
            const worker = await createWorker(['ben', 'eng'], 1, {
                logger: (m) => {
                    if (m.status === 'recognizing text') {
                        this.progress = Math.round(((current + m.progress) / this.pages.length) * 70);
                        this.message = t(`লেখা পড়া হচ্ছে: পাতা ${window.cdNum(current + 1)}/${window.cdNum(this.pages.length)}`, `Reading text: page ${current + 1}/${this.pages.length}`);
                    } else if (m.status && m.status.includes('loading')) {
                        this.message = t('লেখা পড়ার ফাইল নামানো হচ্ছে (প্রথমবার একটু সময় লাগে)…', 'Downloading text-reading files (first time takes a while)…');
                    }
                },
            });
            const texts = [];
            for (current = 0; current < this.pages.length; current++) {
                const { data } = await worker.recognize(this.pages[current].processed);
                texts.push(data.text.trim());
            }
            await worker.terminate();
            return texts.map((tx, i) => `--- ${i + 1} ---\n${tx}`).join('\n\n');
        },

        async buildPdf() {
            const { jsPDF } = await import('jspdf');
            let doc = null;
            for (let i = 0; i < this.pages.length; i++) {
                const p = this.pages[i];
                const wPt = 595.28; // A4 width
                const hPt = (wPt * p.height) / p.width;
                const orientation = hPt >= wPt ? 'p' : 'l';
                if (!doc) doc = new jsPDF({ unit: 'pt', format: [wPt, hPt], orientation, compress: true });
                else doc.addPage([wPt, hPt], orientation);
                doc.addImage(p.processed, 'JPEG', 0, 0, wPt, hPt, undefined, 'FAST');
                this.progress = 70 + Math.round(((i + 1) / this.pages.length) * 15);
            }
            return doc.output('blob');
        },

        async save() {
            if (!this.pages.length || this.busy) return;
            this.busy = true;
            this.error = '';
            this.progress = 0;
            try {
                let ocrText = '';
                if (this.ocr) {
                    try {
                        ocrText = await this.runOcr();
                    } catch (e) {
                        ocrText = '';
                        this.message = t('লেখা পড়া যায়নি, শুধু PDF সংরক্ষণ হচ্ছে।', 'Text reading failed; saving the PDF only.');
                    }
                }
                this.message = t('PDF তৈরি হচ্ছে…', 'Making the PDF…');
                const blob = await this.buildPdf();
                this.message = t('আপলোড হচ্ছে…', 'Uploading…');
                const fd = new FormData();
                const name = (this.title || 'scan').replace(/[^\p{L}\p{N}\-_ ]/gu, '').trim() || 'scan';
                fd.append('files[]', blob, name + '.pdf');
                fd.append('title', this.title);
                fd.append('folder', this.folder || 'General');
                fd.append('tags', this.tags);
                fd.append('shared_with_client', this.shared ? '1' : '0');
                if (ocrText) fd.append('ocr_text', ocrText);
                const caseInput = this.$root.querySelector('input[name="scan_case_id"]');
                const legalCaseId = (caseInput && caseInput.value) || caseId || '';
                if (legalCaseId) fd.append('legal_case_id', legalCaseId);
                const res = await fetch(uploadUrl, {
                    method: 'POST',
                    body: fd,
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': window.CD.csrf, 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const first = data.errors ? Object.values(data.errors)[0][0] : null;
                    throw new Error(first || data.message || 'HTTP ' + res.status);
                }
                this.progress = 100;
                this.message = t('সংরক্ষণ হয়েছে।', 'Saved.');
                window.location.href = data.url;
            } catch (e) {
                this.error = e.message;
                this.busy = false;
            }
        },
    };
}
