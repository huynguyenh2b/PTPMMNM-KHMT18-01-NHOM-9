from typing import Tuple
import pytesseract
from PIL import Image

MODEL_VERSION = "tesseract-vie-v1"


def run_ocr(image: Image.Image) -> Tuple[str, float]:
    config = "--oem 3 --psm 6"
    raw_text = pytesseract.image_to_string(image, lang="vie+eng", config=config)

    data = pytesseract.image_to_data(
        image, lang="vie+eng", config=config, output_type=pytesseract.Output.DICT
    )
    confs = [int(c) for c in data.get("conf", []) if str(c).isdigit() and int(c) >= 0]
    avg_conf = round((sum(confs) / len(confs)) / 100.0, 2) if confs else 0.0
    return raw_text.strip(), avg_conf
