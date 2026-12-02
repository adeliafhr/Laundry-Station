
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from datetime import datetime

driver = webdriver.Chrome()
wait = WebDriverWait(driver, 10)

# Data pengujian unik
timestamp = datetime.now().strftime("%H%M%S")
data = {
    "name": "Testing Selenium",
    "phone": "08123456" + timestamp,
    "email": f"testing{timestamp}@gmail.com",
    "username": f"testuser{timestamp}",
    "password": "Testing12345"
}

try:
    driver.get("https://lstation.sinflab.my.id/register")

    wait.until(EC.visibility_of_element_located(
        (By.NAME, "name")
    )).send_keys(data["name"])

    driver.find_element(By.NAME, "phone").send_keys(data["phone"])
    driver.find_element(By.NAME, "email").send_keys(data["email"])
    driver.find_element(By.NAME, "username").send_keys(data["username"])
    driver.find_element(By.NAME, "password").send_keys(data["password"])
    driver.find_element(By.NAME, "password_confirmation").send_keys(data["password"])

    driver.find_element(By.ID, "registerButton").click()

    wait.until(lambda d: d.current_url != "https://lstation.sinflab.my.id/register")

    print("PASS: Form registrasi berhasil dikirim")
    print("URL setelah registrasi:", driver.current_url)
    print("Username pengujian:", data["username"])

except Exception as e:
    print("FAIL:", e)
    print("URL saat error:", driver.current_url)

finally:
    driver.quit()
