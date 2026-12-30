"""Verify the appearance candidate in the disposable site with actual browser sessions."""
import json
import os
import re
import shutil
from pathlib import Path

from playwright.sync_api import expect, sync_playwright
from accessibility import check_accessibility

root = "http://127.0.0.1:8000"
home = root + "/?redirect=0"
fixture = json.loads((Path(os.environ["RUNNER_TEMP"]) / "study-fixture.json").read_text())
out = Path("screens")
out.mkdir(exist_ok=True)


def signed_in(browser, name):
    page = browser.new_page(viewport={"width": 1366, "height": 900}, color_scheme="light")
    page.goto(root + "/login/index.php")
    token = page.locator('form:has(#password) input[name="logintoken"]').input_value()
    response = page.request.post(root + "/login/index.php", form={
        "username": name, "password": os.environ["STUDY_PASS"], "logintoken": token,
    })
    assert response.ok
    page.goto(home)
    return page


def mode(page, value):
    control = page.locator(".ms-mode")
    control.locator("summary").click()
    control.get_by_role("combobox", name="Appearance", exact=True).select_option(value)
    control.get_by_role("button", name="Save changes").click()
    page.wait_for_load_state("networkidle")


def token(page, name):
    return page.locator("body").evaluate("(el, key) => getComputedStyle(el).getPropertyValue(key).trim()", name)


with sync_playwright() as pw:
    browser = pw.chromium.launch(executable_path=shutil.which("google-chrome"), args=["--no-sandbox"])
    page = signed_in(browser, "learner")
    panels = page.locator(".ms-home > [data-panel]")
    order = panels.evaluate_all("(els) => els.map(e => e.dataset.panel)")
    assert order == ["hero", "categories", "content", "search"], (order, page.title(), page.locator("body").inner_text()[:1300])
    expect(page.get_by_role("heading", name="Northbank Field School")).to_be_visible()
    expect(page.locator(".ms-home").get_by_text("Fieldwork desk", exact=True)).to_be_visible()
    expect(page.locator(".ms-home").get_by_text("Staff archive")).to_have_count(0)
    expect(page.locator(".ms-home").get_by_role("link", name="Ecology lab")).to_be_visible()
    logo = page.locator(".navbar-brand img.logo")
    expect(logo).to_be_visible()
    assert logo.evaluate("el => el.decode().then(() => el.naturalWidth > 0)"), logo.get_attribute("src")
    expect(page.locator(".ms-home-hero img")).to_be_visible()
    expect(page.locator(".ms-home-hero img")).to_have_attribute("alt", "")
    check_accessibility(page, ".ms-home", ".ms-mode")
    assert page.locator(".ms-home-hero img").evaluate("el => el.complete && el.naturalWidth > 0")
    assert token(page, "--ms-headbg") == "#ece7d9"
    page.screenshot(path=out / "custom-home.png")
    page.locator(".ms-categories").get_by_role("link", name="Field sciences").click()
    expect(page.locator(".ms-categories").get_by_role("link", name="Ecology lab")).to_be_visible()
    expect(page.locator(".ms-categories").get_by_text("Hidden lab")).to_have_count(0)
    page.screenshot(path=out / "category.png")
    page.emulate_media(color_scheme="dark")
    assert token(page, "--ms-paper") == "#161c1e"
    mode(page, "light")
    assert token(page, "--ms-paper") == "#f6f4ee"
    page.emulate_media(color_scheme="light")
    mode(page, "dark")
    page.goto(root + "/my/")
    expect(page.locator("body")).to_have_class(re.compile(r"ms-mode-dark"))
    assert token(page, "--ms-paper") == "#161c1e"
    assert token(page, "--ms-headbg") == "#202e34"
    assert page.locator("nav.navbar.fixed-top").evaluate("el => getComputedStyle(el).backgroundColor") == "rgb(32, 46, 52)"
    assert "nightlogo" in logo.evaluate("(el) => getComputedStyle(el).content")
    page.goto(home)
    page.wait_for_load_state("networkidle")
    page.screenshot(path=out / "dark-home.png")
    page.set_viewport_size({"width": 390, "height": 844})
    expect(logo).to_be_visible()
    menu = page.locator(".navbar-toggler-icon:visible")
    assert menu.evaluate("el => getComputedStyle(el).borderTopStyle") == "solid"
    assert page.evaluate("document.documentElement.scrollWidth <= innerWidth + 1")
    helpdesk = page.get_by_role("link", name="Get help", exact=True)
    expect(helpdesk).to_be_visible()
    assert helpdesk.evaluate("el => getComputedStyle(el).position") == "static"
    panels = page.locator(".ms-home").bounding_box()
    assert helpdesk.bounding_box()["y"] >= panels["y"] + panels["height"] - 1
    page.screenshot(path=out / "mobile-home.png")
    summary = page.locator(".ms-mode summary")
    summary.focus()
    page.keyboard.press("Enter")
    page.keyboard.press("Tab")
    expect(page.locator(".ms-mode select")).to_be_focused()
    check_accessibility(page, ".ms-home", ".ms-mode")
    summary.focus()
    page.keyboard.press("Enter")
    helpdesk.focus()
    expect(helpdesk).to_be_in_viewport()
    search = page.locator(".ms-home-search")
    search.get_by_role("searchbox").fill("Ecology")
    search.get_by_role("button", name="Search").click()
    assert "/course/search.php" in page.url
    again = signed_in(browser, "learner")
    assert token(again, "--ms-paper") == "#161c1e"
    other = signed_in(browser, "tutor")
    assert token(other, "--ms-paper") == "#f6f4ee"
    guest = browser.new_page(color_scheme="light")
    guest.goto(home)
    expect(guest.locator(".ms-home")).to_be_visible()
    expect(guest.locator(".ms-home").get_by_text("Staff archive")).to_have_count(0)
    mode(guest, "dark")
    assert token(guest, "--ms-paper") == "#161c1e"
    fresh = browser.new_page(color_scheme="light")
    fresh.goto(home)
    assert token(fresh, "--ms-paper") == "#f6f4ee"
    admin = signed_in(browser, "admin")
    admin.goto(root + "/admin/settings.php?section=themesettingmarginstudy")
    expect(admin.get_by_label("Enable custom site-home panels")).to_be_checked()
    layout = admin.get_by_label("Category layout", exact=True)
    layout.select_option("list")
    admin.get_by_label("Homepage layout", exact=True).select_option("columns")
    admin.locator('input[name="s_theme_marginstudy_lightheadbg"]').fill("#ffe8b2")
    descriptions = {
        "home": 'Route to the "Arts & Sciences" entrance',
        "slide1": "Autumn registration opens in Hall A",
        "card1": "Welcome desk on the ground floor",
    }
    for key, description in descriptions.items():
        admin.locator(f'input[name="s_theme_marginstudy_{key}imagealt"]').fill(description)
    admin.get_by_role("button", name="Save changes", exact=True).click()
    admin.goto(home)
    expect(admin.locator(".ms-categories ul.ms-list")).to_be_visible()
    assert token(admin, "--ms-headbg") == "#ffe8b2"
    columns = admin.locator(".ms-home-columns")
    assert len(columns.evaluate("el => getComputedStyle(el).gridTemplateColumns.split(' ')")) == 2
    admin.screenshot(path=out / "two-column-home.png")
    admin.set_viewport_size({"width": 390, "height": 844})
    assert len(columns.evaluate("el => getComputedStyle(el).gridTemplateColumns.split(' ')")) == 1
    expect(admin.locator(".ms-home").get_by_text("Staff archive")).to_be_visible()
    admin.set_viewport_size({"width": 1366, "height": 900})
    admin.goto(root + "/admin/settings.php?section=themesettingmarginstudy")
    for index, panel in enumerate(["slides", "cards", "faq", "numbers", "courses"], start=6):
        admin.locator(f'select[name="s_theme_marginstudy_slot{index}"]').select_option(panel)
    headtext = admin.locator('input[name="s_theme_marginstudy_lightheadtext"]')
    headtext.fill("#ffe8b2")
    admin.get_by_role("button", name="Save changes", exact=True).click()
    admin.goto(root + "/admin/settings.php?section=themesettingmarginstudy")
    light = admin.locator(".tf-contrast-light")
    light.locator("summary").focus()
    admin.keyboard.press("Enter")
    warning = light.get_by_role("row").filter(has_text="Header text and icons")
    expect(warning).to_contain_text("1.00:1")
    expect(warning).to_contain_text("Below target")
    warning.get_by_role("link", name="Header text and icons", exact=False).click()
    expect(headtext).to_be_focused()
    headtext.fill("")
    admin.get_by_role("button", name="Save changes", exact=True).click()
    admin.goto(root + "/admin/settings.php?section=themesettingmarginstudy")
    light.locator("summary").click()
    expect(warning).to_contain_text("Meets target")
    admin.locator(".tf-contrast-dark summary").click()
    expect(admin.locator(".tf-contrast-dark").get_by_role("row").filter(has_text="Header text and icons")).to_contain_text("Meets target")
    admin.goto(home)
    expect(admin.locator(".tf-reel figure")).to_have_count(2)
    for description in descriptions.values():
        expect(admin.locator(".ms-home").get_by_role("img", name=description, exact=True)).to_have_count(1)
    check_accessibility(admin, ".ms-home", ".ms-mode")
    admin.locator(".tf-reel-nav").get_by_role("link", name="Winter intake").click()
    expect(admin.locator("#tf-slide-2")).to_be_in_viewport()
    admin.locator('[data-panel="faq"] summary').first.click()
    expect(admin.get_by_text("Open the course directory.", exact=True)).to_be_visible()
    expect(admin.locator('[data-panel="cards"]').get_by_text("Welcome desk")).to_be_visible()
    expect(admin.locator('[data-panel="numbers"] dd')).to_have_count(2)
    expect(admin.locator('[data-panel="courses"]').get_by_text("Field Notes in Ecology")).to_be_visible()
    expect(admin.locator('.tf-contact a[href="https://example.org/community"]').first).to_be_attached()
    expect(admin.locator('a.tf-support[href="https://example.org/help"]').first).to_be_attached()
    assert "tabicon" in admin.locator('link[rel*="icon"]').first.get_attribute("href")
    admin.locator('[data-panel="slides"]').scroll_into_view_if_needed()
    admin.screenshot(path=out / "announcements.png")
    admin.locator('[data-panel="faq"]').scroll_into_view_if_needed()
    admin.screenshot(path=out / "directory-faq.png")
    admin.goto(root + "/theme/marginstudy/insights.php?months=3")
    expect(admin.get_by_role("heading", name="Learning activity report").first).to_be_visible()
    expect(admin.get_by_role("link", name="Field Notes in Ecology")).to_be_visible()
    admin.get_by_role("button", name="Apply dates").click()
    expect(admin.get_by_role("link", name="Field Notes in Ecology")).to_be_visible()
    assert "from=" in admin.url and "to=" in admin.url
    admin.wait_for_load_state("networkidle")
    canvas = admin.locator(".tf-report-chart canvas").first
    expect(canvas).to_be_visible(timeout=20000)
    admin.wait_for_function("""() => {
        const canvas = document.querySelector('.tf-report-chart canvas');
        if (!canvas || !canvas.width || !canvas.height) return false;
        const data = canvas.getContext('2d').getImageData(0, 0, canvas.width, canvas.height).data;
        return data.some((value, index) => index % 4 === 3 && value > 0);
    }""", timeout=20000)
    admin.screenshot(path=out / "admin-report.png")
    page.goto(root + "/theme/marginstudy/insights.php")
    expect(page.get_by_role("heading", name="Learning activity report")).to_have_count(0)
    page.goto(root + f"/mod/page/view.php?id={fixture['activity']}")
    expect(page.locator(".tf-path").get_by_role("link", name="Field Notes in Ecology")).to_be_visible()
    browser.close()
