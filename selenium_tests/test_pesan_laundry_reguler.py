
import time
import re

from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.common.exceptions import TimeoutException

# ==========================================
# KONFIGURASI
# ==========================================

BASE_URL = "https://lstation.sinflab.my.id"

USERNAME = "jaemin"
PASSWORD = "11111111"

BERAT = "5"
TOTAL_HARAPAN = "Rp 15.000"

options = webdriver.ChromeOptions()
options.add_argument("--start-maximized")

driver = webdriver.Chrome(options=options)
wait = WebDriverWait(driver, 15)


def tutup_popup_notifikasi():
    try:
        tombol = WebDriverWait(driver, 3).until(
            EC.element_to_be_clickable(
                (By.CSS_SELECTOR, ".ls-push-later")
            )
        )
        tombol.click()
        print("Popup notifikasi berhasil ditutup.")
    except TimeoutException:
        driver.execute_script("""
            let popup = document.getElementById('lsPushPrompt');
            if (popup) popup.style.display = 'none';
        """)


try:
    # ==========================================
    # 1. LOGIN PELANGGAN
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
        EC.url_contains("/customer/dashboard")
    )

    print("Login pelanggan berhasil.")

    # ==========================================
    # 2. TUTUP POPUP NOTIFIKASI
    # ==========================================

    tutup_popup_notifikasi()

    # ==========================================
    # 3. BUKA HALAMAN PEMESANAN
    # ==========================================

    driver.get(f"{BASE_URL}/customer/transaksi")

    wait.until(
        EC.presence_of_element_located((By.ID, "regularButton"))
    )

    tutup_popup_notifikasi()

    # ==========================================
    # 4. PILIH JENIS REGULER
    # ==========================================

    tombol_reguler = driver.find_element(
        By.ID, "regularButton"
    )

    driver.execute_script(
        "arguments[0].click();",
        tombol_reguler
    )

    # ==========================================
    # 5. PILIH LAYANAN CUCI SAJA
    # ==========================================

    tombol_layanan = wait.until(
        EC.element_to_be_clickable((
            By.XPATH,
            "//button[contains(@class, '') "
            "and contains(normalize-space(.), 'Cuci Saja') "
            "and contains(normalize-space(.), 'Rp15.000')]"
        ))
    )

    driver.execute_script(
        "arguments[0].click();",
        tombol_layanan
    )

    # ==========================================
    # 6. MASUKKAN BERAT 5 KG
    # ==========================================

    input_berat = wait.until(
        EC.visibility_of_element_located(
            (By.ID, "weight")
        )
    )

    input_berat.clear()
    input_berat.send_keys(BERAT)

    time.sleep(2)

    # ==========================================
    # 7. PERIKSA RINGKASAN PESANAN
    # ==========================================

    teks_ringkasan = driver.find_element(
        By.TAG_NAME, "body"
    ).text

    print("\n=== RINGKASAN PESANAN ===")
    print(teks_ringkasan)

    if "Cuci Saja" not in teks_ringkasan:
        raise Exception("Layanan Cuci Saja belum terpilih.")

    if "5 kg" not in teks_ringkasan:
        raise Exception("Berat 5 kg belum terbaca.")

    if TOTAL_HARAPAN not in teks_ringkasan:
        raise Exception(
            "Total estimasi tidak sesuai Rp15.000. "
            "Pesanan tidak disimpan."
        )

    print("\nData pesanan sesuai.")

    # ==========================================
    # 8. SIMPAN PESANAN
    # ==========================================

    tombol_submit = wait.until(
        EC.element_to_be_clickable(
            (By.ID, "submitButton")
        )
    )

    driver.execute_script(
        "arguments[0].click();",
        tombol_submit
    )

    time.sleep(4)

    # ==========================================
    # 9. PERIKSA HASIL PEMESANAN
    # ==========================================

    print("\n=== HASIL SETELAH PESANAN DISIMPAN ===")
    print("URL:", driver.current_url)

    teks_hasil = driver.find_element(
        By.TAG_NAME, "body"
    ).text

    print(teks_hasil)

    # Jika belum diarahkan ke riwayat, buka riwayat
    if "/customer/riwayat" not in driver.current_url:
        driver.get(f"{BASE_URL}/customer/riwayat")
        time.sleep(3)

        teks_hasil = driver.find_element(
            By.TAG_NAME, "body"
        ).text

    # ==========================================
    # 10. VERIFIKASI TRANSAKSI
    # ==========================================

    kode_transaksi = re.search(
        r"LS-\d{8}-[A-Z0-9]+",
        teks_hasil
    )

    print("\n=== HASIL TC_BB_013 ===")

    if kode_transaksi:
        print("Kode transaksi:", kode_transaksi.group())
    else:
        print("Kode transaksi: Belum ditemukan")

    print("Layanan: Cuci Saja Reguler")
    print("Berat: 5 kg")
    print("Total harapan: Rp15.000")

    transaksi_ditemukan = (
        kode_transaksi is not None
        and "Cuci Saja" in teks_hasil
        and "Rp15.000" in teks_hasil
        and "Pending" in teks_hasil
    )

    if transaksi_ditemukan:
        print(
            "\nPASS: Transaksi berhasil dibuat dengan "
            "kode unik, total Rp15.000, dan status Pending."
        )
    else:
        print(
            "\nPERLU PEMERIKSAAN: "
            "Periksa kembali kode, total, dan status transaksi."
        )

except Exception as e:
    print("\nPENGUJIAN MENGALAMI KENDALA:")
    print(type(e).__name__, "-", e)

finally:
    input("\nTekan ENTER untuk menutup browser...")
    driver.quit()
