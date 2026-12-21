document.addEventListener('DOMContentLoaded', () => {
  initDateSteppers();
  initCategoryGrids();
  initAutoOcrUpload();
  initCalendarView();
});

function escapeHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function isoToVN(iso) {
  if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return '';
  const [y, m, d] = iso.split('-');
  return `${d}/${m}/${y}`;
}

function vnToIso(vn) {
  const m = (vn || '').trim().match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
  if (!m) return '';
  return `${m[3]}-${m[2].padStart(2, '0')}-${m[1].padStart(2, '0')}`;
}

function initDateSteppers() {
  document.querySelectorAll('.date-stepper').forEach((wrap) => {
    const display = wrap.querySelector('.js-date-vn');
    const hidden = wrap.querySelector('.js-date-iso');
    const prevBtn = wrap.querySelector('.js-date-prev');
    const nextBtn = wrap.querySelector('.js-date-next');
    if (!display || !hidden) return;

    const setIso = (iso) => {
      hidden.value = iso;
      display.value = isoToVN(iso);
    };
    if (hidden.value) display.value = isoToVN(hidden.value);

    display.addEventListener('input', () => {
      const iso = vnToIso(display.value);
      hidden.value = iso || display.value.trim();
    });

    const shift = (delta) => {
      const base = /^\d{4}-\d{2}-\d{2}$/.test(hidden.value)
        ? new Date(hidden.value + 'T00:00:00')
        : new Date();
      base.setDate(base.getDate() + delta);
      const y = base.getFullYear();
      const m = String(base.getMonth() + 1).padStart(2, '0');
      const d = String(base.getDate()).padStart(2, '0');
      setIso(`${y}-${m}-${d}`);
    };

    prevBtn?.addEventListener('click', () => shift(-1));
    nextBtn?.addEventListener('click', () => shift(1));
    wrap._setIsoDate = setIso;
  });
}

function initCategoryGrids() {
  document.querySelectorAll('.js-category-grid').forEach((grid) => {
    const targetInput = document.getElementById(grid.dataset.target);
    if (!targetInput) return;
    grid.querySelectorAll('.category-tile').forEach((tile) => {
      tile.addEventListener('click', () => {
        grid.querySelectorAll('.category-tile').forEach((t) => t.classList.remove('active'));
        tile.classList.add('active');
        targetInput.value = tile.dataset.id;
      });
    });
  });
}

function initAutoOcrUpload() {
  const dropzone = document.getElementById('ocrDropzone');
  const fileInput = document.getElementById('receiptImageInput');
  if (!dropzone || !fileInput) return;

  const previewImg = document.getElementById('receiptPreview');
  const placeholder = document.getElementById('dropPlaceholder');
  const scanOverlay = document.getElementById('scanOverlay');
  const statusBox = document.getElementById('ocrStatusBox');
  const modelBadge = document.getElementById('ocrModelBadge');
  const submitBtn = document.getElementById('btnSubmitReceipt');
  const retryBtn = document.getElementById('btnRetryOcrAjax');

  const formEl = document.getElementById('confirmReceiptForm');
  const receiptIdEl = document.getElementById('receipt_id');
  const storeEl = document.getElementById('store_name');
  const amountEl = document.getElementById('total_amount');
  const dateWrap = document.getElementById('uploadDateStepper');
  const dateDisplayEl = document.getElementById('purchase_date_vn');

  const aiSection = document.getElementById('aiItemsSection');
  const aiList = document.getElementById('aiItemsList');
  const aiSummary = document.getElementById('aiSummaryBadges');
  const splitJsonEl = document.getElementById('split_items_json');
  const splitCheckEl = document.getElementById('saveSplitCategories');
  const addBtn = document.getElementById('btnAddAiItem');
  const catalogEl = document.getElementById('categoriesCatalog');
  const initialItemsEl = document.getElementById('initialDetectedItems');

  const categories = catalogEl ? JSON.parse(catalogEl.textContent || '[]') : [];
  let aiItems = [];
  let isScanning = false;

  const setModelBadge = (ver) => {
    if (!modelBadge) return;
    if (!ver) {
      modelBadge.style.display = 'none';
      return;
    }
    const lower = String(ver).toLowerCase();
    const isAi = lower.includes('gemini') || lower.includes('vision') || lower === 'ai';
    modelBadge.className = `model-badge ${isAi ? 'ai' : 'offline'}`;
    modelBadge.textContent = isAi ? '⚡ Gemini Vision' : '🖥️ Tesseract Offline';
    modelBadge.style.display = 'inline-flex';
  };

  const setScanningState = (scanning, engineLabel = '') => {
    isScanning = scanning;
    scanOverlay?.classList.toggle('scanning', scanning);
    dropzone.classList.toggle('is-scanning', scanning);
    fileInput.disabled = scanning;
    if (submitBtn) submitBtn.disabled = scanning;
    if (retryBtn) retryBtn.disabled = scanning;
    if (scanning && engineLabel) {
      setModelBadge(engineLabel);
    }
  };

  const parseAmountInt = (val) => parseInt(String(val || '').replace(/[^\d]/g, ''), 10) || 0;

  const findCategoryIdByName = (name) => {
    const hit = categories.find((c) => c.name.toLowerCase() === String(name || '').toLowerCase());
    return hit ? hit.id : (categories[0]?.id || 1);
  };

  const syncAiItems = () => {
    if (!splitJsonEl || !aiSummary) return;
    splitJsonEl.value = JSON.stringify(aiItems);

    const byCat = {};
    let grand = 0;
    aiItems.forEach((it) => {
      const amt = parseInt(it.amount, 10) || 0;
      grand += amt;
      const catObj = categories.find((c) => c.id === Number(it.category_id));
      const cname = catObj ? catObj.name : 'Khác';
      byCat[cname] = (byCat[cname] || 0) + amt;
    });

    const receiptTotal = parseAmountInt(amountEl?.value);
    if (grand > 0 && amountEl && receiptTotal === 0) {
      amountEl.value = grand;
    }

    const currentTotal = parseAmountInt(amountEl?.value);
    const diff = currentTotal - grand;

    let html = Object.entries(byCat).map(([cname, total]) =>
      `<span style="background:#fff;border:1px solid #fdba74;padding:4px 10px;border-radius:999px;font-size:0.82rem;font-weight:700;color:#9a3412;">
        ${escapeHtml(cname)}: ${total.toLocaleString('vi-VN')}₫
      </span>`
    ).join('');

    if (grand > 0) {
      const badgeColor = (currentTotal > 0 && diff !== 0) ? '#dc2626' : '#16a34a';
      html += `<span style="background:${badgeColor};color:#fff;padding:4px 10px;border-radius:999px;font-size:0.82rem;font-weight:800;">
        Tổng các món: ${grand.toLocaleString('vi-VN')}₫
      </span>`;
    }

    if (aiItems.length > 0 && currentTotal > 0 && diff !== 0) {
      const diffText = diff > 0
        ? `Thiếu ${diff.toLocaleString('vi-VN')}₫ so với Tổng hóa đơn (${currentTotal.toLocaleString('vi-VN')}₫)`
        : `Dư ${Math.abs(diff).toLocaleString('vi-VN')}₫ so với Tổng hóa đơn (${currentTotal.toLocaleString('vi-VN')}₫)`;

      html += `
        <div style="width:100%;margin-top:8px;padding:10px;border-radius:10px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:0.84rem;">
          <div style="font-weight:700;margin-bottom:6px;">⚠️ ${diffText}</div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            ${diff > 0 ? `<button type="button" id="btnFillDiff" class="btn btn-outline btn-sm" style="background:#fff;">+ Bù phần lệch (${diff.toLocaleString('vi-VN')}₫)</button>` : ''}
            <button type="button" id="btnSyncTotal" class="btn btn-outline btn-sm" style="background:#fff;">Cập nhật Tổng HĐ = ${grand.toLocaleString('vi-VN')}₫</button>
          </div>
        </div>
      `;
    }

    aiSummary.innerHTML = html;

    document.getElementById('btnFillDiff')?.addEventListener('click', () => {
      const defaultCatId = aiItems[0]?.category_id || categories[0]?.id || 1;
      aiItems.push({ name: 'Món bổ sung (chưa quét rõ)', amount: diff, category_id: defaultCatId });
      renderAiItems();
    });

    document.getElementById('btnSyncTotal')?.addEventListener('click', () => {
      if (amountEl) amountEl.value = grand;
      syncAiItems();
    });
  };

  const renderAiItems = () => {
    if (!aiSection || !aiList) return;
    if (!aiItems.length) {
      aiSection.style.display = 'none';
      if (splitJsonEl) splitJsonEl.value = '[]';
      return;
    }
    aiSection.style.display = 'block';
    aiList.innerHTML = '';

    aiItems.forEach((it, idx) => {
      const row = document.createElement('div');
      row.className = 'ai-item-row';
      row.innerHTML = `
        <input type="text" class="input ai-col-name" style="padding:7px 10px;font-size:0.88rem;background:#fff;" value="${escapeHtml(it.name)}" placeholder="Tên món">
        <input type="number" class="input" style="padding:7px 10px;font-size:0.88rem;background:#fff;" value="${Number(it.amount) || 0}" placeholder="Tiền">
        <select class="input" style="padding:7px 8px;font-size:0.86rem;background:#fff;">
          ${categories.map((c) => `<option value="${c.id}" ${c.id === Number(it.category_id) ? 'selected' : ''}>${escapeHtml(c.name)}</option>`).join('')}
        </select>
        <button type="button" class="btn btn-danger btn-sm" style="padding:7px 10px;" title="Xóa món">✕</button>
      `;
      const [nameIn, amtIn, catSel, delBtn] = row.children;
      nameIn.addEventListener('input', () => { aiItems[idx].name = nameIn.value; syncAiItems(); });
      amtIn.addEventListener('input', () => { aiItems[idx].amount = parseInt(amtIn.value, 10) || 0; syncAiItems(); });
      catSel.addEventListener('change', () => { aiItems[idx].category_id = Number(catSel.value); syncAiItems(); });
      delBtn.addEventListener('click', () => { aiItems.splice(idx, 1); renderAiItems(); });
      aiList.appendChild(row);
    });
    syncAiItems();
  };

  amountEl?.addEventListener('input', syncAiItems);

  formEl?.addEventListener('submit', (e) => {
    if (splitCheckEl?.checked && aiItems.length > 0) {
      const grand = aiItems.reduce((s, it) => s + (parseInt(it.amount, 10) || 0), 0);
      const total = parseAmountInt(amountEl?.value);
      if (total > 0 && grand !== total) {
        e.preventDefault();
        alert(`Tổng các món (${grand.toLocaleString('vi-VN')}₫) chưa khớp với Tổng hóa đơn (${total.toLocaleString('vi-VN')}₫).\nVui lòng bấm "+ Bù phần lệch", "Cập nhật Tổng HĐ" hoặc bỏ chọn tách món trước khi lưu.`);
      }
    }
  });

  const loadDetectedItems = (rawItems = []) => {
    aiItems = (rawItems || []).map((it) => ({
      name: it.name || '',
      amount: parseInt(it.amount, 10) || 0,
      category_id: it.category_id ? Number(it.category_id) : findCategoryIdByName(it.category_name),
    }));
    renderAiItems();
  };

  addBtn?.addEventListener('click', () => {
    aiItems.push({ name: '', amount: 0, category_id: categories[0]?.id || 1 });
    renderAiItems();
  });

  if (initialItemsEl) {
    try {
      const initArr = JSON.parse(initialItemsEl.textContent || '[]');
      if (initArr.length) loadDetectedItems(initArr);
    } catch (_) {}
  }

  const setStatus = (msg, type = 'info') => {
    if (!statusBox) return;
    statusBox.style.display = 'flex';
    statusBox.className = `alert alert-${type}`;
    statusBox.textContent = msg;
  };

  const highlightMissing = (missing = []) => {
    [storeEl, dateDisplayEl, amountEl].forEach((el) => el?.classList.remove('field-warning'));
    missing.forEach((f) => {
      if (f === 'store_name') storeEl?.classList.add('field-warning');
      if (f === 'purchase_date') dateDisplayEl?.classList.add('field-warning');
      if (f === 'total_amount') amountEl?.classList.add('field-warning');
    });
  };

  const applyOcrResult = (data = {}) => {
    if (receiptIdEl && data.receipt_id) receiptIdEl.value = data.receipt_id;
    if (storeEl && data.store_name !== undefined) storeEl.value = data.store_name || '';
    if (amountEl && data.total_amount !== undefined) amountEl.value = data.total_amount ?? '';
    if (data.purchase_date && dateWrap?._setIsoDate) {
      dateWrap._setIsoDate(data.purchase_date);
    }
    setModelBadge(data.model || data.engine || data.ocr_engine || '');
    highlightMissing(data.missing_fields || []);

    if (Array.isArray(data.items)) {
      loadDetectedItems(data.items);
    }
    if (data.error) {
      setStatus(`OCR gặp lỗi: ${data.error}`, 'err');
      if (retryBtn) retryBtn.style.display = '';
    } else {
      setStatus('Đã đọc xong hóa đơn. Kiểm tra danh sách món AI phân loại rồi bấm Xác nhận & Lưu.', 'ok');
    }
  };

  const runOcrUpload = async (file) => {
    if (!file || isScanning) return;

    const previewUrl = URL.createObjectURL(file);
    if (previewImg) {
      previewImg.src = previewUrl;
      previewImg.style.display = '';
    }
    if (placeholder) placeholder.style.display = 'none';

    const formData = new FormData();
    formData.append('receipt_image', file);
    const csrfInput = formEl?.querySelector('input[name="csrf_token"]');
    if (csrfInput) formData.append('csrf_token', csrfInput.value);

    setScanningState(true, 'gemini');
    setStatus('Đang quét hóa đơn, vui lòng khóa thao tác tạm thời...', 'info');

    try {
      const res = await fetch('/?action=ocr_scan', { method: 'POST', body: formData });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) throw new Error(data.error || `HTTP ${res.status}`);
      applyOcrResult(data);
    } catch (err) {
      setStatus(`Không thể quét hóa đơn: ${err.message}`, 'err');
      if (retryBtn) retryBtn.style.display = '';
    } finally {
      setScanningState(false);
      URL.revokeObjectURL(previewUrl);
    }
  };

  fileInput.addEventListener('change', () => {
    const file = fileInput.files?.[0];
    if (file) runOcrUpload(file);
  });

  dropzone.addEventListener('click', () => {
    if (!isScanning) fileInput.click();
  });

  dropzone.addEventListener('keydown', (e) => {
    if ((e.key === 'Enter' || e.key === ' ') && !isScanning) {
      e.preventDefault();
      fileInput.click();
    }
  });

  dropzone.addEventListener('dragover', (e) => {
    e.preventDefault();
    if (!isScanning) dropzone.classList.add('dragover');
  });

  dropzone.addEventListener('dragleave', () => dropzone.classList.remove('dragover'));

  dropzone.addEventListener('drop', (e) => {
    e.preventDefault();
    dropzone.classList.remove('dragover');
    if (isScanning) return;
    const file = e.dataTransfer?.files?.[0];
    if (file) {
      fileInput.files = e.dataTransfer.files;
      runOcrUpload(file);
    }
  });

  retryBtn?.addEventListener('click', async () => {
    if (isScanning) return;
    const file = fileInput.files?.[0];
    if (file) {
      runOcrUpload(file);
      return;
    }
    if (!receiptIdEl?.value) return;

    setScanningState(true, 'gemini');
    setStatus('Đang thử quét lại OCR...', 'info');
    try {
      const body = new URLSearchParams({ receipt_id: receiptIdEl.value });
      const csrfInput = formEl?.querySelector('input[name="csrf_token"]');
      if (csrfInput) body.append('csrf_token', csrfInput.value);
      const res = await fetch('/?action=retry_ocr', { method: 'POST', body });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) throw new Error(data.error || `HTTP ${res.status}`);
      applyOcrResult(data);
    } catch (err) {
      setStatus(`Thử quét lại thất bại: ${err.message}`, 'err');
    } finally {
      setScanningState(false);
    }
  });
}

function initCalendarView() {
  document.querySelectorAll('.cal-cell[data-href]').forEach((cell) => {
    cell.addEventListener('click', () => {
      const href = cell.dataset.href;
      if (href) window.location.href = href;
    });
  });
}
