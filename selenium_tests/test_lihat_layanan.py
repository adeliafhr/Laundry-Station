
import time
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.chrome.options import Options
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

BASE_URL = "https://lstation.sinflab.my.id"
USERNAME = "jaemin"
PASSWORD = "11111111"

options = Options()
options.add_argument("--start-maximized")
driver = webdriver.Chrome(options=options)
wait = WebDriverWait(driver, 15)

try:
    driver.get(f"{BASE_URL}/login")

    wait.until(EC.visibility_of_element_located(
        (By.NAME, "username")
    )).send_keys(USERNAME)

    driver.find_element(By.NAME, "password").send_keys(PASSWORD)
    driver.find_element(
        By.CSS_SELECTOR, "button[type='submit']"
    ).click()

    time.sleep(3)

    driver.get(f"{BASE_URL}/customer/daftar-harga")
    time.sleep(3)

    teks = driver.find_element(By.TAG_NAME, "body").text

    print("=== HASIL TC_BB_010 ===")
    print("URL:", driver.current_url)
    print("ISI HALAMAN:")
    print(teks)

    if "Cuci Saja" in teks and "15.000" in teks:
        print("\nPASS: Daftar layanan dan harga berhasil ditampilkan.")
    else:
        print("\nPERLU PEMERIKSAAN: Data layanan atau harga belum ditemukan.")

finally:
    driver.quit()
