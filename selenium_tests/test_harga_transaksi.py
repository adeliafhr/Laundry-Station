
import time
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.chrome.options import Options
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

BASE_URL = "https://lstation.sinflab.my.id"
USERNAME = "hhabtia"
PASSWORD = "habtia1234"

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

    driver.get(f"{BASE_URL}/customer/riwayat")
    time.sleep(3)

    teks = driver.find_element(By.TAG_NAME, "body").text

    print("=== HASIL PEMERIKSAAN TC_BB_012 ===")
    print("URL:", driver.current_url)
    print("\nRIWAYAT TRANSAKSI:")
    print(teks)

finally:
    driver.quit()
