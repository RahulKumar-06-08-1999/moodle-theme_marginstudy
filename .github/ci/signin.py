"""Exercise the native and branded sign-in pages on the disposable Moodle site."""
import os
import re
import shutil

from playwright.sync_api import expect, sync_playwright
from accessibility import check_accessibility

root = "http://127.0.0.1:8000"
title = "Northbank Arts & Sciences"
welcome = "Welcome back.\nUse your learning account."


def luminance(colour):
    rgb = [int(value) / 255 for value in re.fullmatch(r"rgb\((\d+), (\d+), (\d+)\)", colour).groups()]
    linear = [v / 12.92 if v <= 0.04045 else ((v + 0.055) / 1.055) ** 2.4 for v in rgb]
    return sum(v * w for v, w in zip(linear, (0.2126, 0.7152, 0.0722)))


def check_fields(page):
    """Check computed hints, including an empty password field, which axe can skip."""
    expect(page.locator("#login .toggle-sensitive-btn")).to_be_attached()
    for selector in ["#username", "#password"]:
        field = page.locator(selector)
        expect(field).to_be_visible()
        colours = field.evaluate("""el => {
            const hint = getComputedStyle(el, '::placeholder');
            const style = getComputedStyle(el);
            return [style.color, style.backgroundColor, hint.color, hint.opacity];
        }""")
        assert colours[0] != colours[1] and colours[0] == colours[2] and colours[3] == "1", (selector, colours)
        dark, light = sorted(luminance(c) for c in colours[:2])
        ratio = (light + 0.05) / (dark + 0.05)
        assert ratio >= 4.5, (selector, colours, ratio)
        print(f"{selector} text and hint contrast {ratio:.2f}:1")
    assert page.locator("#username").bounding_box()["width"] >= page.locator("#password").bounding_box()["width"] - 1


with sync_playwright() as pw:
    browser = pw.chromium.launch(executable_path=shutil.which("google-chrome"), args=["--no-sandbox"])
    page = browser.new_page(viewport={"width": 1366, "height": 900}, color_scheme="dark")
    page.goto(root + "/login/index.php")
    expect(page.locator("#username")).to_be_visible()
    expect(page.locator(".tf-signin-intro")).to_have_count(0)
    check_fields(page)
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
        expect(page.get_by_role("region", name=title)).to_be_visible()
        check_fields(page)
        check_accessibility(page, ".tf-signin-intro", "#region-main-box")
        assert page.locator(".tf-signin-logo").evaluate("el => el.decode().then(() => el.naturalWidth > 0)")
        intro = page.locator(".tf-signin-intro").bounding_box()
        form = page.locator("#region-main-box").bounding_box()
        if layout == "split":
            assert form["x"] >= intro["x"] + intro["width"] - 1
        else:
            assert form["y"] >= intro["y"] + intro["height"] - 1
        page.screenshot(path=f"screens/taalfolio-login-{layout}.png", full_page=True)
    page.set_viewport_size({"width": 360, "height": 800})
    page.emulate_media(color_scheme="light")
    check_fields(page)
    check_accessibility(page, ".tf-signin-intro", "#region-main-box")
    page.screenshot(path="screens/taalfolio-login-mobile.png", full_page=True)
    intro = page.locator(".tf-signin-intro").bounding_box()
    form = page.locator("#region-main-box").bounding_box()
    assert form["y"] >= intro["y"] + intro["height"] - 1
    assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
    expect(page.locator("a[href*='forgot_password.php']").first).to_be_visible()
    page.goto(root + "/login/forgot_password.php")
    expect(page.locator(".tf-signin-intro")).to_have_count(0)
    page.goto(root + "/login/index.php")
    expect(page.locator("#login .toggle-sensitive-btn")).to_be_attached()
    page.locator("#username").focus()
    page.keyboard.type("learner")
    page.keyboard.press("Tab")
    expect(page.locator("#password")).to_be_focused()
    page.locator("#password").fill(os.environ["STUDY_PASS"])
    page.keyboard.press("Enter")
    page.wait_for_url(lambda url: "/login/" not in url)
    page.goto(root + "/my/")
    expect(page.locator(".ms-desk")).to_be_visible()
    browser.close()
