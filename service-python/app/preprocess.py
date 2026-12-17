import io
from PIL import Image, ImageOps, ImageFilter


def preprocess_receipt_image(image_bytes: bytes) -> Image.Image:
    img = Image.open(io.BytesIO(image_bytes))
    img = ImageOps.exif_transpose(img)
    gray = img.convert("L")

    # Phóng to nhẹ nếu ảnh nhỏ để OCR đọc số rõ hơn
    w, h = gray.size
    if w < 1000:
        scale = 1000 / max(w, 1)
        gray = gray.resize((int(w * scale), int(h * scale)), Image.Resampling.LANCZOS)

    gray = ImageOps.autocontrast(gray)
    gray = gray.filter(ImageFilter.SHARPEN)
    return gray
