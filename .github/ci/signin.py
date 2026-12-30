"""Exercise the native and branded sign-in pages on the disposable Moodle site."""
import os
import shutil

from playwright.sync_api import expect, sync_playwright

root = "http://127.0.0.1:8000"
title = "Northbank Arts & Sciences"
welcome = "Welcome back.\nUse your learning account."


with sync_playwright() as pw:
    browser = pw.chromium.launch(executable_path=shutil.which("google-chrome"), args=["--no-sandbox"])
    page = browser.new_page(viewport={"width": 1366, "height": 900}, color_scheme="dark")
    page.goto(root + "/login/index.php")
    expect(page.locator("#username")).to_be_visible()
    expect(page.locator(".tf-signin-intro")).to_have_count(0)
    admin = browser.new_page()
    admin.goto(root + "/login/index.php")
    expect(admin.locator("#login .toggle-sensitive-btn")).to_be_attached()
    admin.locator("#username").fill("admin")
    admin.locator("#password").fill(os.environ["STUDY_PASS"])
    admin.locator('form:has(#password) button[type="submit"]').click()
    for layout in ["card", "split"]:
        admin.goto(root + "/admin/settings.php?section=themesettingmarginstudy")
        admin.locator('[name="s_theme_marginstudy_loginlayout"]').select_option(layout)
        admin.locator('[name="s_theme_marginstudy_logintitle"]').fill(title)
        admin.locator('[name="s_theme_marginstudy_loginwelcome"]').fill(welcome)
        admin.locator('[name="s_theme_marginstudy_loginposition"]').select_option("end")
        admin.get_by_role("button", name="Save changes", exact=True).click()
        page.goto(root + "/login/index.php")
        expect(page.locator(".tf-signin-title")).to_have_text(title)
        expect(page.locator(".tf-signin-message")).to_have_text(welcome)
        assert page.locator(".tf-signin-logo").evaluate("el => el.decode().then(() => el.naturalWidth > 0)")
        intro = page.locator(".tf-signin-intro").bounding_box()
        form = page.locator("#region-main-box").bounding_box()
        if layout == "split":
            assert form["x"] >= intro["x"] + intro["width"] - 1
        else:
            assert form["y"] >= intro["y"] + intro["height"] - 1
        page.screenshot(path=f"screens/taalfolio-login-{layout}.png", full_page=True)
    page.set_viewport_size({"width": 360, "height": 800})
    intro = page.locator(".tf-signin-intro").bounding_box()
    form = page.locator("#region-main-box").bounding_box()
    assert form["y"] >= intro["y"] + intro["height"] - 1
    assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
    expect(page.locator("a[href*='forgot_password.php']").first).to_be_visible()
    page.goto(root + "/login/forgot_password.php")
    expect(page.locator(".tf-signin-intro")).to_have_count(0)
    page.goto(root + "/login/index.php")
    expect(page.locator("#login .toggle-sensitive-btn")).to_be_attached()
    page.locator("#username").fill("learner")
    page.locator("#password").fill(os.environ["STUDY_PASS"])
    page.locator('form:has(#password) button[type="submit"]').click()
    page.goto(root + "/my/")
    expect(page.locator(".ms-desk")).to_be_visible()
    browser.close()
