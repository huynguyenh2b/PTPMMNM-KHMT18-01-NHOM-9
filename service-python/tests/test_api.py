import os
from fastapi.testclient import TestClient
from app.main import app

client = TestClient(app)
SAMPLE_IMG = os.path.abspath(
    os.path.join(os.path.dirname(__file__), "..", "..", "data", "sample", "images", "hd_01_winmart.png")
)


def test_health_endpoint():
    res = client.get("/health")
    assert res.status_code == 200
    body = res.json()
    assert body["status"] == "ok"
    assert "model_version" in body


def test_ocr_receipt_success():
    with open(SAMPLE_IMG, "rb") as f:
        res = client.post(
            "/v1/ocr/receipt",
            data={"request_uuid": "pytest-001", "receipt_id": "1"},
            files={"image": ("hd_01_winmart.png", f, "image/png")},
        )
    assert res.status_code == 200
    body = res.json()
    assert body["request_uuid"] == "pytest-001"
    assert body["fields"]["purchase_date"] == "2026-11-15"
    assert body["fields"]["total_amount"] == 58000


def test_ocr_rejects_invalid_file_type():
    res = client.post(
        "/v1/ocr/receipt",
        data={"request_uuid": "pytest-002", "receipt_id": "2"},
        files={"image": ("bad.txt", b"not an image", "text/plain")},
    )
    assert res.status_code == 400
    body = res.json()
    assert body["error_code"] == "INVALID_FILE_TYPE"
