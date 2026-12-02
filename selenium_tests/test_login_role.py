
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

driver = webdriver.Chrome()
wait = WebDriverWait(driver, 20)

try:
    # Buka halaman login hosting
    driver.get("https://lstation.sinflab.my.id/login")

    # Isi akun Owner
    username = wait.until(
        EC.visibility_of_element_located((By.NAME, "username"))
    )
    username.send_keys("owner")

    driver.find_element(
        By.NAME, "password"
    ).send_keys("12345678")

    # Klik login
    driver.find_element(By.ID, "loginButton").click()

    # Tunggu sampai URL berubah dari halaman login
    wait.until(
        lambda d: d.current_url
        and "/login" not in d.current_url
    )

    print("Login berhasil!")
    print("URL setelah login:", driver.current_url)

    # Ambil daftar tombol dan link
    print("\n=== DAFTAR TOMBOL DAN LINK ===")

    elements = driver.execute_script("""
        return Array.from(document.querySelectorAll('a, button'))
            .map(el => ({
                text: el.innerText.trim(),
                href: el.getAttribute('href'),
                type: el.getAttribute('type')
            }));
    """)

    for item in elements:
        if item["text"] or item["href"]:
            print(
                "Teks:", item["text"],
                "| Link:", item["href"],
                "| Type:", item["type"]
            )

    print("\nSelesai mengambil daftar elemen.")

    input("\nTekan ENTER untuk menutup browser...")

except Exception as e:
    print("ERROR:", repr(e))
    input("\nTekan ENTER untuk menutup browser...")

finally:
    driver.quit()
