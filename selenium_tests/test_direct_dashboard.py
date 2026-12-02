
from selenium import webdriver
from selenium.webdriver.support.ui import WebDriverWait

driver = webdriver.Chrome()
wait = WebDriverWait(driver, 15)

try:
    # Buka dashboard Owner tanpa login
    driver.get("https://lstation.sinflab.my.id/owner/dashboard")

    # Tunggu sampai diarahkan ke halaman login
    wait.until(lambda d: "/login" in d.current_url)

    print("URL setelah akses:", driver.current_url)

    if "/login" in driver.current_url:
        print("PASS: Akses dashboard tanpa login ditolak")
    else:
        print("FAIL: Dashboard dapat diakses tanpa login")

except Exception as e:
    print("ERROR:", repr(e))

finally:
    driver.quit()
