document.addEventListener('DOMContentLoaded', () => {
    const uploadForm = document.getElementById('ocr-upload-form');
    const statusBox = document.getElementById('ocr-loading-status');
    const submitBtn = document.getElementById('ocr-submit-btn');

    if (uploadForm && statusBox && submitBtn) {
        uploadForm.addEventListener('submit', () => {
            statusBox.classList.remove('hidden');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Đang nhận dạng hóa đơn...';
        });
    }
});
