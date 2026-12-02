
import time
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.chrome.options import Options
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

# ==========================================
# KONFIGURASI
# ==========================================

BASE_URL = "https://lstation.sinflab.my.id"
HISTORY_URL = f"{BASE_URL}/customer/riwayat"

TRANSACTION_CODE = "LS-20261202-TDUNC"

# Akun pelanggan B (pemilik transaksi)
USERNAME_B = "hhabtia"
PASSWORD_B = "habtia1234"

# Akun pelanggan A (bukan pemilik transaksi)
USERNAME_A = "jaemin"
PASSWORD_A = "11111111"


# ==========================================
# FUNGSI BANTU
# ==========================================

def buat_driver():
    options = Options()
    options.add_argument("--start-maximized")
    return webdriver.Chrome(options=options)


def login(driver, username, password):
    driver.get(f"{BASE_URL}/login")

    wait = WebDriverWait(driver, 15)

    username_input = wait.until(
        EC.visibility_of_element_located((By.NAME, "username"))
    )

    password_input = driver.find_element(By.NAME, "password")

    username_input.clear()
    username_input.send_keys(username)

    password_input.clear()
    password_input.send_keys(password)

    driver.find_element(
        By.CSS_SELECTOR, "button[type='submit']"
    ).click()

    time.sleep(3)

    print("Login username:", username)
    print("URL setelah login:", driver.current_url)


def ambil_riwayat(driver):
    driver.get(HISTORY_URL)

    WebDriverWait(driver, 15).until(
        EC.presence_of_element_located((By.TAG_NAME, "body"))
    )

    time.sleep(2)

    return driver.find_element(By.TAG_NAME, "body").text


# ==========================================
# TAHAP 1: LOGIN PELANGGAN B (HABTIA)
# ==========================================

driver_b = buat_driver()

try:
    login(driver_b, USERNAME_B, PASSWORD_B)

    riwayat_b = ambil_riwayat(driver_b)

    print("\n=== RIWAYAT PELANGGAN B ===")
    print(riwayat_b)

    if TRANSACTION_CODE in riwayat_b:
        print("\nValidasi: Transaksi Habtia ditemukan.")
    else:
        raise Exception(
            "Transaksi Habtia tidak ditemukan. "
            "Pengujian tidak dapat dilanjutkan."
        )

finally:
    driver_b.quit()


# ==========================================
# TAHAP 2: LOGIN PELANGGAN A (JAEMIN)
# ==========================================

driver_a = buat_driver()

try:
    login(driver_a, USERNAME_A, PASSWORD_A)

    riwayat_a = ambil_riwayat(driver_a)

    print("\n=== RIWAYAT PELANGGAN A ===")
    print(riwayat_a)

    # ==========================================
    # TAHAP 3: VALIDASI AKSES RIWAYAT
    # ==========================================

    print("\n=== HASIL PENGUJIAN TC_BB_009 ===")

    print("Akun pemilik transaksi:", USERNAME_B)
    print("Akun yang diuji:", USERNAME_A)
    print("Kode transaksi:", TRANSACTION_CODE)

    if TRANSACTION_CODE not in riwayat_a:
        print("\nPASS")
        print(
            "Pelanggan Jaemin tidak dapat melihat "
            "transaksi milik Habtia."
        )
        print(
            "Hasil aktual: Kode transaksi "
            f"{TRANSACTION_CODE} tidak ditemukan "
            "pada halaman riwayat Jaemin."
        )

    else:
        print("\nFAIL")
        print(
            "Pelanggan Jaemin dapat melihat "
            "transaksi milik Habtia."
        )
        print(
            "Hasil aktual: Kode transaksi "
            f"{TRANSACTION_CODE} ditemukan "
            "pada halaman riwayat Jaemin."
        )

finally:
    driver_a.quit()
