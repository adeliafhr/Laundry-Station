
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.chrome.options import Options
import time

BASE_URL = "https://lstation.sinflab.my.id"

# Ganti dengan akun pelanggan pengujian
USERNAME = "jaemin"
PASSWORD = "11111111"

options = Options()
driver = webdriver.Chrome(options=options)

try:
    # 1. Membuka halaman login
    driver.get(f"{BASE_URL}/login")
    time.sleep(2)

    # 2. Login sebagai pelanggan
    driver.find_element(By.NAME, "username").send_keys(USERNAME)
    driver.find_element(By.NAME, "password").send_keys(PASSWORD)
    driver.find_element(
        By.CSS_SELECTOR, "button[type='submit']"
    ).click()

    time.sleep(3)

    print("=== HASIL LOGIN PELANGGAN ===")
    print("URL:", driver.current_url)
    print("Judul halaman:", driver.title)

    if "/customer/" not in driver.current_url:
        print("PERINGATAN: Login pelanggan belum terkonfirmasi.")
        print("Isi halaman:")
        print(driver.find_element(By.TAG_NAME, "body").text[:1000])

    else:
        print("Login pelanggan berhasil.")

        # 3. Mencoba akses halaman manajemen pelanggan Owner
        driver.get(f"{BASE_URL}/owner/pelanggan")
        time.sleep(3)

        print("\n=== HASIL PENGUJIAN TC_BB_008 ===")
        print("URL setelah akses:", driver.current_url)
        print("Judul halaman:", driver.title)

        body_text = driver.find_element(
            By.TAG_NAME, "body"
        ).text

        print("Isi halaman:")
        print(body_text[:1500])

        # 4. Menentukan hasil pengujian
        if (
            "/owner/pelanggan" not in driver.current_url
            or "403" in body_text
            or "tidak memiliki akses" in body_text.lower()
            or "unauthorized" in body_text.lower()
        ):
            print("\nPASS: Pelanggan tidak dapat mengakses halaman Owner.")

        else:
            print("\nPERLU PEMERIKSAAN LANJUT:")
            print("Pastikan halaman manajemen Owner benar-benar terbuka.")

finally:
    driver.quit()
