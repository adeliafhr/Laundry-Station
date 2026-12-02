
from selenium import webdriver
from selenium.webdriver.common.by import By
import time

BASE_URL = "https://lstation.sinflab.my.id"

USERNAME = "ISI_USERNAME_KASIR"
PASSWORD = "ISI_PASSWORD_KASIR"

driver = webdriver.Chrome()
driver.maximize_window()

driver.get(BASE_URL + "/login")

driver.find_element(By.NAME, "username").send_keys(USERNAME)
driver.find_element(By.NAME, "password").send_keys(PASSWORD)
driver.find_element(By.CSS_SELECTOR, "button[type='submit']").click()

time.sleep(3)

print("URL LOGIN:", driver.current_url)

# Buka halaman dashboard kasir
driver.get(BASE_URL + "/cashier/dashboard")
time.sleep(3)

print("\n=== TOMBOL DAN LINK ===")

for el in driver.find_elements(By.CSS_SELECTOR, "a, button"):
    if el.is_displayed():
        print(
            el.tag_name,
            el.text.strip(),
            el.get_attribute("href")
        )

print("\n=== FORM DAN INPUT ===")

for el in driver.find_elements(By.CSS_SELECTOR, "form, input, select, textarea"):
    print(
        el.tag_name,
        el.get_attribute("name"),
        el.get_attribute("type"),
        el.get_attribute("action")
    )

input("\nTekan ENTER untuk menutup browser...")
driver.quit()
