import Cropper from 'cropperjs';
import 'cropperjs/dist/cropper.css';
import * as pdfjsLib from 'pdfjs-dist';

pdfjsLib.GlobalWorkerOptions.workerSrc = `${typeof baseUrl !== 'undefined' ? baseUrl : '/'}assets/vendor/pdfjs/pdf.worker.min.js`;

/**
 * استوديو معالجة واقتصاص الصور وملفات PDF في صفحة السائقين قبل الحفظ (بصيغة WebP).
 */
export function initDriverDocumentStudio() {
  const modalEl = document.getElementById('driverDocumentStudioModal');
  if (!modalEl) return;

  const $modal = $(modalEl);
  const imgEl = document.getElementById('studio-crop-image');
  const pdfBar = document.getElementById('studio-pdf-bar');
  const pdfPagesEl = document.getElementById('studio-pdf-pages');
  const pdfCountEl = document.getElementById('studio-pdf-count');
  const pdfActiveBadge = document.getElementById('studio-pdf-active-badge');
  const loadingEl = document.getElementById('studio-loading');

  let cropper = null;
  let activeInput = null;
  let originalFile = null;
  let activePdfDoc = null;
  let scaleX = 1;
  let scaleY = 1;
  let confirmedAction = false;
  let previousFileBackup = null;

  // Store original selected files per input so user can re-open Studio anytime
  const inputOriginalFiles = new WeakMap();

  function destroyCropper() {
    if (cropper) {
      cropper.destroy();
      cropper = null;
    }
    scaleX = 1;
    scaleY = 1;
  }

  function showLoading(show) {
    loadingEl.classList.toggle('d-none', !show);
  }

  function loadImageIntoCropper(src) {
    destroyCropper();
    imgEl.onload = () => {
      showLoading(false);
      cropper = new Cropper(imgEl, {
        viewMode: 1,
        dragMode: 'move',
        autoCropArea: 0.9,
        restore: false,
        guides: true,
        center: true,
        highlight: true,
        cropBoxMovable: true,
        cropBoxResizable: true,
        toggleDragModeOnDblclick: true,
        responsive: true,
      });
    };
    imgEl.src = src;
  }

  async function renderPdfPageToCropper(pageNum) {
    if (!activePdfDoc) return;
    showLoading(true);
    pdfActiveBadge.textContent = `صفحة ${pageNum} من ${activePdfDoc.numPages}`;
    $(pdfPagesEl).find('.studio-pdf-thumb').removeClass('border-primary border-2').addClass('border');
    $(pdfPagesEl).find(`.studio-pdf-thumb[data-page="${pageNum}"]`).removeClass('border').addClass('border-primary border-2');

    const page = await activePdfDoc.getPage(pageNum);
    const viewport = page.getViewport({ scale: 2.2 });
    const canvas = document.createElement('canvas');
    canvas.width = viewport.width;
    canvas.height = viewport.height;
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);

    await page.render({ canvasContext: ctx, viewport }).promise;
    loadImageIntoCropper(canvas.toDataURL('image/png'));
  }

  async function openPdfInStudio(arrayBuffer) {
    showLoading(true);
    pdfBar.classList.remove('d-none');
    pdfPagesEl.innerHTML = '';

    const loadingTask = pdfjsLib.getDocument({ data: arrayBuffer });
    activePdfDoc = await loadingTask.promise;
    pdfCountEl.textContent = activePdfDoc.numPages;

    for (let i = 1; i <= activePdfDoc.numPages; i++) {
      const page = await activePdfDoc.getPage(i);
      const vp = page.getViewport({ scale: 0.25 });
      const thumbCanvas = document.createElement('canvas');
      thumbCanvas.width = vp.width;
      thumbCanvas.height = vp.height;
      const tCtx = thumbCanvas.getContext('2d');
      tCtx.fillStyle = '#ffffff';
      tCtx.fillRect(0, 0, thumbCanvas.width, thumbCanvas.height);
      await page.render({ canvasContext: tCtx, viewport: vp }).promise;

      const wrapper = document.createElement('div');
      wrapper.className = 'studio-pdf-thumb border rounded p-1 bg-white text-center flex-shrink-0';
      wrapper.style.cursor = 'pointer';
      wrapper.dataset.page = String(i);
      wrapper.innerHTML = `
        <img src="${thumbCanvas.toDataURL('image/webp', 0.8)}" style="height: 76px; width: auto; display: block; margin: 0 auto;">
        <div class="small text-muted mt-1" style="font-size: 11px;">صفحة ${i}</div>
      `;
      wrapper.addEventListener('click', () => renderPdfPageToCropper(i));
      pdfPagesEl.appendChild(wrapper);
    }

    await renderPdfPageToCropper(1);
  }

  async function openStudioWithFile(inputEl, file, isFromExisting = false) {
    activeInput = inputEl;
    originalFile = file;
    confirmedAction = false;
    activePdfDoc = null;
    pdfBar.classList.add('d-none');
    pdfPagesEl.innerHTML = '';

    const labelText = $(inputEl).closest('.mb-3, .col-md-6, .col-12').find('label').first().text().trim() || 'مستند السائق';
    $('#studio-field-title').text(`الحقل: ${labelText} — صيغة الإخراج: WebP`);
    $('.studio-ratio-btn').removeClass('active');
    $('.studio-ratio-btn[data-ratio="NaN"]').addClass('active');

    $('#studio-use-original').toggleClass('d-none', isFromExisting);

    $modal.modal('show');
    showLoading(true);

    try {
      const isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name);
      if (isPdf) {
        const buf = await file.arrayBuffer();
        await openPdfInStudio(buf);
      } else {
        const reader = new FileReader();
        reader.onload = e => loadImageIntoCropper(e.target.result);
        reader.readAsDataURL(file);
      }
    } catch (err) {
      showLoading(false);
      console.error('Document Studio error:', err);
      Swal.fire({
        title: 'تعذر فتح الملف في الاستوديو',
        text: 'يمكنك استخدام الملف الأصلي مباشرة أو اختيار ملف آخر.',
        icon: 'warning',
      });
    }
  }

  function normalizeDigits(str) {
    return String(str)
      .replace(/[٠-٩]/g, d => '0123456789'['٠١٢٣٤٥٦٧٨٩'.indexOf(d)])
      .replace(/[۰-۹]/g, d => '0123456789'['۰۱۲۳۴۵۶۷۸۹'.indexOf(d)]);
  }

  function normalizeDateForInput(rawVal) {
    if (rawVal === null || rawVal === undefined) return '';
    const cleaned = normalizeDigits(rawVal).trim();
    if (!cleaned) return '';

    const pad = n => String(n).padStart(2, '0');

    // YYYY-MM-DD or YYYY/MM/DD or YYYY.MM.DD
    let m = cleaned.match(/^(\d{4})[\/\-\.](\d{1,2})[\/\-\.](\d{1,2})$/);
    if (m) {
      return `${m[1]}-${pad(m[2])}-${pad(m[3])}`;
    }

    // DD-MM-YYYY or DD/MM/YYYY or DD.MM.YYYY
    m = cleaned.match(/^(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{4})$/);
    if (m) {
      let day = parseInt(m[1], 10);
      let month = parseInt(m[2], 10);
      const year = m[3];
      if (month > 12 && day <= 12) {
        [day, month] = [month, day];
      }
      return `${year}-${pad(month)}-${pad(day)}`;
    }

    // Fallback: textual date (e.g. "19 Sep 2028" or ISO timestamp)
    const parsed = new Date(cleaned);
    if (!Number.isNaN(parsed.getTime())) {
      return `${parsed.getFullYear()}-${pad(parsed.getMonth() + 1)}-${pad(parsed.getDate())}`;
    }

    return cleaned;
  }

  function runAiOcrExtraction(inputEl, imageFile) {
    if (!inputEl || inputEl.dataset.hasOcr !== '1' || !inputEl.dataset.fieldId) return;
    if (!imageFile || !imageFile.type.startsWith('image/')) return;

    const $input = $(inputEl);
    let $status = $input.siblings('.studio-ocr-status');
    if (!$status.length) {
      $status = $('<div class="studio-ocr-status mt-1"></div>');
      const $preview = $input.siblings('.studio-field-preview');
      if ($preview.length) $preview.after($status);
      else $input.after($status);
    }

    $status.html(`
      <div class="alert alert-info py-1 px-2 mb-0 small d-flex align-items-center gap-2">
        <span class="spinner-border spinner-border-sm"></span>
        <span>جاري قراءة بيانات الوثيقة بالذكاء الاصطناعي...</span>
      </div>
    `);

    const formData = new FormData();
    formData.append('image', imageFile);
    formData.append('field_id', inputEl.dataset.fieldId);

    fetch(`${baseUrl}admin/ocr/extract`, {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
        Accept: 'application/json',
      },
      body: formData,
    })
      .then(r => r.json().then(j => ({ ok: r.ok, j })))
      .then(({ ok, j }) => {
        if (!ok || !j.success || !j.data) {
          const msg = (j && j.message) ? j.message : 'تعذر استخراج البيانات من الصورة.';
          $status.html(`
            <div class="alert alert-warning py-1 px-2 mb-0 small d-flex align-items-center justify-content-between gap-2">
              <span><i class="ti ti-alert-triangle me-1"></i>${$('<div>').text(msg).html()}</span>
              <button type="button" class="btn btn-xs btn-outline-warning studio-retry-ocr-btn">إعادة المسح</button>
            </div>
          `);
          return;
        }

        let filledCount = 0;
        const $fieldWrapper = $input.closest('.mb-3, .col-md-6, .col-12');

        Object.entries(j.data).forEach(([key, val]) => {
          if (val === null || val === undefined || String(val).trim() === '') return;

          let $target = $(`#additional-form [name="additional_fields[${key}]"]`);
          if (!$target.length && /^(expiration|expiry_date|expiration_date)$/i.test(key)) {
            $target = $fieldWrapper.find('input[type="date"]').first();
          }

          if ($target.length) {
            let finalVal = normalizeDigits(String(val).trim());
            if ($target.attr('type') === 'date') {
              finalVal = normalizeDateForInput(finalVal);
            }
            if (!finalVal) return;

            $target.val(finalVal).trigger('change');
            $target.addClass('is-valid');
            setTimeout(() => $target.removeClass('is-valid'), 3500);
            filledCount++;
          }
        });

        $status.html(`
          <div class="alert alert-success py-1 px-2 mb-0 small">
            <i class="ti ti-sparkles me-1"></i>تمت قراءة الوثيقة وتعبئة ${filledCount} حقل تلقائياً بالذكاء الاصطناعي.
          </div>
        `);
      })
      .catch(err => {
        console.error('OCR fetch error:', err);
        $status.html(`
          <div class="alert alert-danger py-1 px-2 mb-0 small d-flex align-items-center justify-content-between">
            <span>تعذر الاتصال بخدمة الذكاء الاصطناعي.</span>
            <button type="button" class="btn btn-xs btn-outline-danger studio-retry-ocr-btn">إعادة المحاولة</button>
          </div>
        `);
      });
  }

  function renderFieldPreview(inputEl, file, isCroppedWebp) {
    const $input = $(inputEl);
    let $preview = $input.siblings('.studio-field-preview');
    if (!$preview.length) {
      $preview = $('<div class="studio-field-preview mt-2"></div>');
      $input.after($preview);
    }

    const sizeKb = Math.max(1, Math.round(file.size / 1024));
    const isImg = file.type.startsWith('image/');
    const url = isImg ? URL.createObjectURL(file) : null;
    const hasOcr = inputEl.dataset.hasOcr === '1' && isImg;

    $preview.html(`
      <div class="d-flex align-items-center justify-content-between gap-2 p-2 border rounded bg-white">
        <div class="d-flex align-items-center gap-2 overflow-hidden">
          ${url ? `<img src="${url}" style="width: 44px; height: 44px; object-fit: cover; border-radius: 6px; border: 1px solid #cbd5e1;">` : '<i class="ti ti-file-type-pdf fs-2 text-danger"></i>'}
          <div class="overflow-hidden">
            <div class="small fw-semibold text-truncate" style="max-width: 220px;">${$('<div>').text(file.name).html()}</div>
            <div class="text-muted" style="font-size: 11px;">
              ${isCroppedWebp ? '<span class="badge bg-label-success me-1">تم القص (WebP)</span>' : '<span class="badge bg-label-secondary me-1">ملف أصلي</span>'}
              ${sizeKb} KB
            </div>
          </div>
        </div>
        <div class="d-flex gap-1 flex-shrink-0">
          ${hasOcr ? '<button type="button" class="btn btn-xs btn-outline-success studio-retry-ocr-btn" title="قراءة بالذكاء الاصطناعي"><i class="ti ti-sparkles me-1"></i>مسح AI</button>' : ''}
          <button type="button" class="btn btn-xs btn-outline-primary studio-reopen-btn" title="فتح في الاستوديو">
            <i class="ti ti-crop me-1"></i>تعديل / قص
          </button>
          <button type="button" class="btn btn-xs btn-outline-danger studio-clear-btn" title="إزالة الملف">
            <i class="ti ti-x"></i>
          </button>
        </div>
      </div>
    `);
  }

  // Listen to file selection inside #additional-form on drivers page
  $(document).on('change', '#additional-form input[type="file"]', function () {
    if (this.dataset.studioSkip === '1') {
      this.dataset.studioSkip = '0';
      return;
    }

    const file = this.files && this.files[0];
    if (!file) return;

    const isSupported = file.type.startsWith('image/') || file.type === 'application/pdf' || /\.(jpg|jpeg|png|webp|gif|pdf)$/i.test(file.name);
    if (!isSupported) return;

    inputOriginalFiles.set(this, file);
    previousFileBackup = null;
    openStudioWithFile(this, file, false);
  });

  // Re-open Studio from preview card
  $(document).on('click', '.studio-reopen-btn', function () {
    const $input = $(this).closest('.studio-field-preview').siblings('input[type="file"]');
    const inputEl = $input[0];
    if (!inputEl) return;

    const file = inputOriginalFiles.get(inputEl) || (inputEl.files && inputEl.files[0]);
    if (file) {
      previousFileBackup = inputEl.files && inputEl.files[0] ? inputEl.files[0] : null;
      openStudioWithFile(inputEl, file, false);
    }
  });

  // Clear file from preview card
  $(document).on('click', '.studio-clear-btn', function () {
    const $preview = $(this).closest('.studio-field-preview');
    const $input = $preview.siblings('input[type="file"]');
    if ($input[0]) {
      $input[0].value = '';
      inputOriginalFiles.delete($input[0]);
    }
    $preview.siblings('.studio-ocr-status').remove();
    $preview.remove();
  });

  // Trigger / retry AI OCR on current field file
  $(document).on('click', '.studio-retry-ocr-btn', function () {
    const $container = $(this).closest('.studio-field-preview, .studio-ocr-status');
    const inputEl = $container.siblings('input[type="file"]')[0];
    if (inputEl && inputEl.files && inputEl.files[0]) {
      runAiOcrExtraction(inputEl, inputEl.files[0]);
    }
  });

  // Studio toolbar controls
  $('#studio-rotate-left').on('click', () => cropper && cropper.rotate(-90));
  $('#studio-rotate-right').on('click', () => cropper && cropper.rotate(90));
  $('#studio-flip-h').on('click', () => {
    if (!cropper) return;
    scaleX = -scaleX;
    cropper.scaleX(scaleX);
  });
  $('#studio-flip-v').on('click', () => {
    if (!cropper) return;
    scaleY = -scaleY;
    cropper.scaleY(scaleY);
  });
  $('#studio-zoom-in').on('click', () => cropper && cropper.zoom(0.1));
  $('#studio-zoom-out').on('click', () => cropper && cropper.zoom(-0.1));
  $('#studio-reset').on('click', () => {
    if (!cropper) return;
    scaleX = 1;
    scaleY = 1;
    cropper.reset();
  });

  $(document).on('click', '.studio-ratio-btn', function () {
    $('.studio-ratio-btn').removeClass('active');
    $(this).addClass('active');
    const ratio = parseFloat($(this).data('ratio'));
    if (cropper) {
      cropper.setAspectRatio(Number.isNaN(ratio) ? NaN : ratio);
    }
  });

  // Apply crop & export as WebP
  $('#studio-apply-crop').on('click', function () {
    if (!cropper || !activeInput || !originalFile) return;

    const quality = parseFloat($('#studio-webp-quality').val() || '0.88');
    const $btn = $(this);
    $btn.prop('disabled', true);

    const canvas = cropper.getCroppedCanvas({
      maxWidth: 2200,
      maxHeight: 2200,
      fillColor: '#ffffff',
      imageSmoothingEnabled: true,
      imageSmoothingQuality: 'high',
    });

    canvas.toBlob(
      blob => {
        $btn.prop('disabled', false);
        if (!blob) {
          Swal.fire({ title: 'خطأ', text: 'تعذر تحويل الصورة إلى WebP.', icon: 'error' });
          return;
        }

        const baseName = originalFile.name.replace(/\.[^.]+$/, '') || 'document';
        const webpFile = new File([blob], `${baseName}.webp`, {
          type: 'image/webp',
          lastModified: Date.now(),
        });

        const dt = new DataTransfer();
        dt.items.add(webpFile);
        activeInput.dataset.studioSkip = '1';
        activeInput.files = dt.files;

        const targetInput = activeInput;
        renderFieldPreview(targetInput, webpFile, true);
        confirmedAction = true;
        $modal.modal('hide');
        runAiOcrExtraction(targetInput, webpFile);
      },
      'image/webp',
      quality
    );
  });

  // Keep original file as-is
  $('#studio-use-original').on('click', function () {
    const targetInput = activeInput;
    const orig = originalFile;
    if (targetInput && orig) {
      renderFieldPreview(targetInput, orig, false);
    }
    confirmedAction = true;
    $modal.modal('hide');
    if (targetInput && orig && orig.type.startsWith('image/')) {
      runAiOcrExtraction(targetInput, orig);
    }
  });

  // Restore stacked #submitModal state when Studio closes
  $modal.on('hidden.bs.modal', function () {
    destroyCropper();
    imgEl.src = '';
    activePdfDoc = null;

    if (!confirmedAction && activeInput) {
      if (previousFileBackup) {
        const dt = new DataTransfer();
        dt.items.add(previousFileBackup);
        activeInput.dataset.studioSkip = '1';
        activeInput.files = dt.files;
      } else {
        activeInput.value = '';
        $(activeInput).siblings('.studio-field-preview').remove();
      }
    }

    activeInput = null;
    originalFile = null;
    previousFileBackup = null;

    if ($('#submitModal').hasClass('show')) {
      $('body').addClass('modal-open');
    }
  });
}
