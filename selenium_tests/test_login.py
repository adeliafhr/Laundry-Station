
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

driver = webdriver.Chrome()
wait = WebDriverWait(driver, 15)

try:
    driver.get("https://lstation.sinflab.my.id/login")

    username = wait.until(
        EC.visibility_of_element_located((By.NAME, "username"))
    )
    password = driver.find_element(By.NAME, "password")

    # Pastikan kedua kolom kosong
    username.clear()
    password.clear()

    driver.find_element(By.ID, "loginButton").click()

    username_valid = driver.execute_script(
        "return arguments[0].validity.valueMissing", username
    )
    password_valid = driver.execute_script(
        "return arguments[0].validity.valueMissing", password
    )

    if username_valid or password_valid:
        print("PASS: Login kosong ditolak oleh validasi form")
    else:
        print("PERLU CEK: Form tidak menolak input kosong")

    print("URL:", driver.current_url)

except Exception as e:
    print("ERROR:", repr(e))

finally:
    driver.quit()
