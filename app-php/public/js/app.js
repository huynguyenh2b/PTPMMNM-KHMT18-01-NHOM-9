document.addEventListener('DOMContentLoaded', () => {
  initDateSteppers();
  initCategoryGrids();
  initAutoOcrUpload();
  initCalendarView();
});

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

  const setModelBadge = (ver) => {
    if (!modelBadge) return;
    if (!ver) { modelBadge.style.display = 'none'; return; }
    const isAi = String(ver).toLowerCase().includes('gemini');
    modelBadge.className = `model-badge ${isAi ? 'ai' : 'offline'}`;
    modelBadge.textContent = isAi ? '⚡ Gemini Vision' : '🖥️ Tesseract Offline';
    modelBadge.style.display = 'inline-flex';
  };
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
      category_id: findCategoryIdByName(it.category_name),
    }));
    renderAiItems();
  };

  addBtn?.addEventListener('click', () => {
    aiItems.push({ name: '', amount: 0, category_id: categories[0]?.id || 1 });
    renderAiItems();
  });

  if (initialItemsEl) {
    const initArr = JSON.parse(initialItemsEl.textContent || '[]');
    if (initArr.length) loadDetectedItems(initArr);
  }

  const setStatus = (msg, type = 'info') => {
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

  const applyOcrResult = (data) => {
    if (receiptIdEl && data.receipt_id) {
      receiptIdEl.value = data.receipt_id;
      window.history.replaceState({}, '', `/?page=upload&receipt_id=${data.receipt_id}`);
    }
    if (data.image_url && previewImg) {
      previewImg.src = data.image_url;
      previewImg.style.display = 'block';
      if (placeholder) placeholder.style.display = 'none';
    }

    if (data.ocr_status === 'completed') {
      if (storeEl) storeEl.value = data.fields.store_name || '';
      if (amountEl) amountEl.value = data.fields.total_amount ?? '';
      if (data.fields.purchase_date && dateWrap?._setIsoDate) {
        dateWrap._setIsoDate(data.fields.purchase_date);
      }
      highlightMissing(data.missing_fields || []);
      loadDetectedItems(data.items || []);
      setModelBadge(data.model_version);
      if (retryBtn) retryBtn.style.display = 'none';

      const itemCount = (data.items || []).length;
      setStatus(
        itemCount > 0
          ? `Đã quét xong! AI nhận diện được ${itemCount} món. Hãy đối chiếu Tổng các món với Tổng hóa đơn rồi bấm Lưu.`
          : 'Đã quét xong! Kiểm tra lại thông tin cạnh ảnh rồi bấm Lưu khoản chi.',
        'ok'
      );
    } else {
      highlightMissing(['store_name', 'purchase_date', 'total_amount']);
      loadDetectedItems([]);
      if (retryBtn) retryBtn.style.display = 'inline-flex';
      setStatus(`Không quét được tự động (${data.error_message || 'lỗi OCR'}). Bạn có thể bấm Thử quét lại hoặc nhập tay.`, 'err');
    }
  };

  const uploadAndScan = async (file) => {
    if (!file) return;
    if (previewImg) {
      previewImg.src = URL.createObjectURL(file);
      previewImg.style.display = 'block';
    }
    if (placeholder) placeholder.style.display = 'none';
    scanOverlay?.classList.add('scanning');
    if (submitBtn) submitBtn.disabled = true;
    setStatus('Đang tự động quét hóa đơn & phân loại các món bằng AI...', 'info');

    const fd = new FormData();
    fd.append('receipt_image', file);
    try {
      const res = await fetch('/?action=upload_ocr_ajax', { method: 'POST', body: fd });
      const data = await res.json();
      if (!res.ok || !data.ok) throw new Error(data.message || 'Lỗi tải ảnh lên');
      applyOcrResult(data);
    } catch (err) {
      setStatus(`Lỗi: ${err.message}`, 'err');
    } finally {
      scanOverlay?.classList.remove('scanning');
      if (submitBtn) submitBtn.disabled = false;
    }
  };

  dropzone.addEventListener('click', () => fileInput.click());
  fileInput.addEventListener('change', (e) => {
    const file = e.target.files?.[0];
    if (file) uploadAndScan(file);
  });

  ['dragenter', 'dragover'].forEach((evt) => {
    dropzone.addEventListener(evt, (e) => { e.preventDefault(); dropzone.classList.add('dragover'); });
  });
  ['dragleave', 'drop'].forEach((evt) => {
    dropzone.addEventListener(evt, (e) => { e.preventDefault(); dropzone.classList.remove('dragover'); });
  });
  dropzone.addEventListener('drop', (e) => {
    const file = e.dataTransfer?.files?.[0];
    if (file) uploadAndScan(file);
  });

  retryBtn?.addEventListener('click', async () => {
    const rid = receiptIdEl?.value;
    if (!rid) return;
    scanOverlay?.classList.add('scanning');
    if (submitBtn) submitBtn.disabled = true;
    setStatus('Đang thử quét lại hóa đơn...', 'info');
    const fd = new FormData();
    fd.append('receipt_id', rid);
    try {
      const res = await fetch('/?action=retry_ocr_ajax', { method: 'POST', body: fd });
      const data = await res.json();
      if (!res.ok || !data.ok) throw new Error(data.message || 'Lỗi quét lại');
      applyOcrResult(data);
    } catch (err) {
      setStatus(`Lỗi thử lại: ${err.message}`, 'err');
    } finally {
      scanOverlay?.classList.remove('scanning');
      if (submitBtn) submitBtn.disabled = false;
    }
  });
}

function initCalendarView() {
  const dataEl = document.getElementById('calendarData');
  const detailTitle = document.getElementById('calDetailTitle');
  const detailList = document.getElementById('calDetailList');
  if (!dataEl || !detailTitle || !detailList) return;

  const dailyItems = JSON.parse(dataEl.textContent || '{}');
  const renderDay = (dateIso) => {
    const items = dailyItems[dateIso] || [];
    detailTitle.textContent = `Chi tiêu ngày ${isoToVN(dateIso)}`;
    if (!items.length) {
      detailList.innerHTML = '<p style="color:#64748b;margin:8px 0;">Chưa có khoản chi nào trong ngày này.</p>';
      return;
    }
    detailList.innerHTML = items.map((it) => `
      <div class="cat-row" style="justify-content:space-between;border-bottom:1px solid #f1f5f9;">
        <div style="display:flex;align-items:center;gap:10px;">
          <span style="font-size:1.3rem;">${it.icon}</span>
          <div>
            <div style="font-weight:700;">${escapeHtml(it.store_name)}</div>
            <div style="font-size:0.82rem;color:#64748b;">${escapeHtml(it.category_name)}${it.note ? ' · ' + escapeHtml(it.note) : ''}</div>
          </div>
        </div>
        <div style="display:flex;align-items:center;gap:10px;">
          <strong style="color:#ef4444;">-${Number(it.total_amount).toLocaleString('vi-VN')}₫</strong>
          <a href="/?page=edit_expense&id=${it.id}" class="btn btn-outline btn-sm">Sửa</a>
        </div>
      </div>
    `).join('');
  };

  document.querySelectorAll('.cal-cell[data-date]').forEach((cell) => {
    cell.addEventListener('click', () => {
      document.querySelectorAll('.cal-cell').forEach((c) => c.classList.remove('selected'));
      cell.classList.add('selected');
      renderDay(cell.dataset.date);
    });
  });
}

function escapeHtml(str) {
  return String(str).replace(/[&<>"']/g, (m) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
  }[m]));
}
