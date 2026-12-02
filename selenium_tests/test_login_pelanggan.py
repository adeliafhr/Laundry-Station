
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

driver = webdriver.Chrome()
wait = WebDriverWait(driver, 20)

try:
    driver.get("https://lstation.sinflab.my.id/login")

    wait.until(
        EC.visibility_of_element_located((By.NAME, "username"))
    ).send_keys("hhabtia")

    driver.find_element(
        By.NAME, "password"
    ).send_keys("habtia123")

    driver.find_element(By.ID, "loginButton").click()

    wait.until(
        lambda d: d.current_url != "https://lstation.sinflab.my.id/login"
    )

    print("URL setelah login:", driver.current_url)
    print("Login Pelanggan berhasil")

except Exception as e:
    print("ERROR:", repr(e))

finally:
    driver.quit()
