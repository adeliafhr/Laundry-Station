
import time

from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.common.exceptions import TimeoutException

# ==========================================
# KONFIGURASI
# ==========================================

BASE_URL = "https://lstation.sinflab.my.id"

USERNAME = "owner"
PASSWORD = "12345678"

ID_LAYANAN = "6"
HARGA_AWAL = "15000.00"
HARGA_BARU = "16000"

options = webdriver.ChromeOptions()
options.add_argument("--start-maximized")

driver = webdriver.Chrome(options=options)
wait = WebDriverWait(driver, 15)

try:
    # ==========================================
    # 1. LOGIN OWNER
    # ==========================================

    driver.get(f"{BASE_URL}/login")

    wait.until(
        EC.presence_of_element_located((By.NAME, "username"))
    ).send_keys(USERNAME)

    driver.find_element(
        By.NAME, "password"
    ).send_keys(PASSWORD)

    driver.find_element(
        By.CSS_SELECTOR, "button[type='submit']"
    ).click()

    wait.until(
        EC.url_contains("/owner/dashboard")
    )

    print("Login Owner berhasil.")

    # ==========================================
    # 2. BUKA HALAMAN MANAJEMEN LAYANAN
    # ==========================================

    driver.get(f"{BASE_URL}/owner/layanan")

    time.sleep(2)

    # ==========================================
    # 3. TUTUP POPUP NOTIFIKASI
    # ==========================================

    try:
        tombol_nanti = WebDriverWait(driver, 3).until(
            EC.element_to_be_clickable(
                (By.CSS_SELECTOR, ".ls-push-later")
            )
        )

        tombol_nanti.click()
        print("Popup notifikasi berhasil ditutup.")

    except TimeoutException:
        print("Popup notifikasi tidak muncul.")

    # ==========================================
    # 4. CARI LAYANAN CUCI SAJA REGULER
    # ==========================================

    selector_layanan = (
        f"button[data-id='{ID_LAYANAN}']"
        "[data-type='regular']"
    )

    tombol_edit = wait.until(
        EC.element_to_be_clickable(
            (By.CSS_SELECTOR, selector_layanan)
        )
    )

    nama_layanan = tombol_edit.get_attribute("data-name")
    harga_sebelum = tombol_edit.get_attribute("data-price")

    print("\n=== DATA LAYANAN ===")
    print("Nama:", nama_layanan)
    print("ID:", ID_LAYANAN)
    print("Harga awal:", harga_sebelum)

    if harga_sebelum != HARGA_AWAL:
        print("FAIL: Harga awal tidak sesuai Rp15.000.")
        raise Exception("Harga awal tidak sesuai.")

    # ==========================================
    # 5. BUKA POPUP EDIT
    # ==========================================

    tombol_edit.click()

    modal = wait.until(
        EC.visibility_of_element_located(
            (By.ID, "serviceModal")
        )
    )

    # ==========================================
    # 6. UBAH HARGA
    # ==========================================

    input_harga = wait.until(
        EC.visibility_of(
            modal.find_element(By.NAME, "price")
        )
    )

    input_harga.clear()
    input_harga.send_keys(HARGA_BARU)

    print("\n=== POPUP EDIT ===")
    print("Harga sebelum diubah:", harga_sebelum)
    print("Harga yang akan disimpan:", HARGA_BARU)

    # ==========================================
    # 7. KLIK TOMBOL SIMPAN DI DALAM MODAL
    # ==========================================

    tombol_simpan = modal.find_element(
        By.CSS_SELECTOR,
        "button.service-button.primary"
    )

    wait.until(
        EC.element_to_be_clickable(tombol_simpan)
    )

    driver.execute_script(
        "arguments[0].click();",
        tombol_simpan
    )

    time.sleep(3)

    # ==========================================
    # 8. VERIFIKASI HARGA SETELAH DIUBAH
    # ==========================================

    driver.get(f"{BASE_URL}/owner/layanan")

    tombol_hasil = wait.until(
        EC.presence_of_element_located(
            (By.CSS_SELECTOR, selector_layanan)
        )
    )

    harga_akhir = tombol_hasil.get_attribute("data-price")

    print("\n=== HASIL TC_BB_011 ===")
    print("Nama layanan:", nama_layanan)
    print("Harga awal: Rp15.000")
    print("Harga setelah perubahan:", harga_akhir)

    if harga_akhir == "16000.00":
        print("\nPASS: Harga Cuci Saja berhasil diubah menjadi Rp16.000.")
    else:
        print("\nFAIL: Harga belum berubah menjadi Rp16.000.")

except Exception as e:
    print("\nPENGUJIAN MENGALAMI KENDALA:")
    print(type(e).__name__, "-", e)

finally:
    input("\nTekan ENTER untuk menutup browser...")
    driver.quit()
