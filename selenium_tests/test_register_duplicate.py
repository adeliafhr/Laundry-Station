
import time
from selenium import webdriver
from selenium.webdriver.common.by import By

driver = webdriver.Chrome()

try:
    driver.get("https://lstation.sinflab.my.id/register")

    driver.find_element(By.NAME, "name").send_keys("Testing Duplicate")
    driver.find_element(By.NAME, "phone").send_keys("0812345678")
    driver.find_element(By.NAME, "email").send_keys("test_duplicate@gmail.com")
    driver.find_element(By.NAME, "username").send_keys("testuser222525")
    driver.find_element(By.NAME, "password").send_keys("Testing12345")
    driver.find_element(By.NAME, "password_confirmation").send_keys("Testing12345")

    driver.find_element(By.ID, "registerButton").click()
    time.sleep(2)

    page_text = driver.find_element(By.TAG_NAME, "body").text
    current_url = driver.current_url

    if "/verifikasi-email" not in current_url:
        print("PASS: Registrasi dengan username duplikat ditolak")
    else:
        print("FAIL: Sistem menerima username duplikat")

    print("URL:", current_url)
    print("Pesan sistem:", page_text)

finally:
    driver.quit()
