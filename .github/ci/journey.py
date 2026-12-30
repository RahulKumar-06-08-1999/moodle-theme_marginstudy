"""Exercise the installed Moodle theme with two fictional users."""
import json
import os
import shutil
from pathlib import Path
from playwright.sync_api import expect, sync_playwright
from accessibility import check_accessibility

root = "http://127.0.0.1:8000"
fixture = json.loads((Path(os.environ["RUNNER_TEMP"]) / "study-fixture.json").read_text())
course = f"{root}/course/view.php?id={fixture['course']}"
activity = f"{root}/mod/page/view.php?id={fixture['activity']}"
out = Path("screens")
out.mkdir(exist_ok=True)


def login(browser, username):
    page = browser.new_page(viewport={"width": 1366, "height": 900})
    page.goto(root + "/login/index.php")
    token = page.locator('form:has(#password) input[name="logintoken"]').input_value()
    response = page.request.post(root + "/login/index.php", form={
        "username": username, "password": os.environ["STUDY_PASS"], "logintoken": token,
    })
    assert response.ok
    page.goto(root + "/my/")
    if page.locator(".ms-desk").count() != 1:
        print("Dashboard response", page.title(), page.locator("body").inner_text()[:1500])
    expect(page.locator(".ms-desk")).to_be_visible()
    return page


with sync_playwright() as pw:
    browser = pw.chromium.launch(executable_path=shutil.which("google-chrome"), args=["--no-sandbox"])
    learner = login(browser, "learner")
    desk = learner.locator(".ms-desk")
    expect(desk.get_by_role("link", name="Find a course")).to_be_visible()
    assert desk.evaluate("(el) => getComputedStyle(el).display") == "grid"
    assert learner.locator("html").evaluate("(el) => getComputedStyle(el).getPropertyValue('--ms-ink').trim()") == "#184f46"
    learner.goto(course)
    tools = learner.locator(".ms-tools")
    expect(tools.get_by_role("link", name="Course settings")).to_have_count(0)
    tools.get_by_role("button", name="Use reading width").click()
    expect(learner.locator(".ms-reading")).to_be_visible()
    summary = tools.locator(".tf-reading summary")
    summary.focus()
    learner.keyboard.press("Enter")
    learner.keyboard.press("Tab")
    expect(learner.locator("#tf-textsize")).to_be_focused()
    tools.get_by_label("Text size", exact=True).select_option("150")
    tools.get_by_label("Increase line and word spacing").check()
    tools.get_by_label("Underline links in course text").check()
    check_accessibility(learner, ".tf-reading")
    learner.screenshot(path=out / "reading-preferences.png", full_page=True)
    tools.get_by_role("button", name="Save reading preferences").click()
    expect(learner.locator(".tf-text-150.tf-spaced.tf-underlined")).to_be_visible()
    learner.goto(activity)
    expect(learner.locator(".ms-reading")).to_be_visible()
    expect(learner.get_by_text("Choose a small patch of ground.", exact=False)).to_be_visible()
    prose = learner.get_by_text("Choose a small patch of ground.", exact=False)
    assert prose.evaluate("""el => {
        const style = getComputedStyle(el);
        return parseFloat(style.fontSize) >= parseFloat(getComputedStyle(document.documentElement).fontSize) * 1.49 &&
            parseFloat(style.lineHeight) >= parseFloat(style.fontSize) * 1.8;
    }"""), "Reading preferences did not reach Moodle page content"
    learner.set_viewport_size({"width": 360, "height": 800})
    # A real phone opens the activity directly, without an inherited desktop course drawer.
    learner.reload()
    learner.wait_for_load_state("networkidle")
    if learner.locator(".drawer.drawer-left.show").count():
        learner.keyboard.press("Escape")
        learner.locator(".drawer.drawer-left.show").wait_for(state="hidden")
    # Wait for Boost's drawer to settle after resizing, then measure the page and the actual text.
    learner.evaluate("""async () => {
        await document.fonts.ready;
        await Promise.allSettled(document.getAnimations().filter(a => a instanceof CSSTransition).map(a => a.finished));
    }""")
    learner.screenshot(path=out / "reading-mobile.png")
    assert learner.evaluate("document.documentElement.scrollWidth <= innerWidth + 1"), learner.evaluate("""() =>
        [document.documentElement.scrollWidth, ...Array.from(document.querySelectorAll('body *'))
        .filter(el => !el.closest('.drawer') && el.getBoundingClientRect().right > innerWidth + 1)
        .slice(0, 20).map(el => [el.id, String(el.className).slice(0,32), el.getBoundingClientRect().right])]""")
    assert prose.evaluate("el => el.scrollWidth <= el.clientWidth + 1")
    learner.set_viewport_size({"width": 1366, "height": 900})
    again = login(browser, "learner")
    again.goto(course)
    expect(again.locator(".tf-text-150.tf-spaced.tf-underlined")).to_be_visible()
    again.locator(".tf-reading summary").click()
    again.get_by_role("button", name="Reset text settings").click()
    expect(again.locator(".tf-text-100.ms-reading")).to_be_visible()
    expect(again.locator(".tf-underlined, .tf-spaced")).to_have_count(0)
    again.context.close()
    assert learner.locator('#region-main > [role="main"]').evaluate("(el) => getComputedStyle(el).maxWidth") != "none"
    learner.locator(".ms-tools").get_by_role("link", name="Course home").click()
    learner.wait_for_load_state("networkidle")
    learner.screenshot(path=out / "course.png")
    learner.goto(root + "/my/")
    expect(desk.get_by_role("heading", name="Field Notes in Ecology")).to_be_visible()
    desk.get_by_role("link", name="Open course").click()
    assert learner.url.split("#")[0] == course
    learner.goto(root + "/my/")
    learner.wait_for_load_state("networkidle")
    expect(learner.locator('[data-region="event-list-loading-placeholder"]:visible')).to_have_count(0, timeout=20000)
    learner.screenshot(path=out / "dashboard.png")
    learner.screenshot(path=out / "screenshot.jpg", type="jpeg", quality=85)
    learner.set_viewport_size({"width": 390, "height": 844})
    learner.reload()
    expect(desk.get_by_role("link", name="Open course")).to_be_visible()
    assert learner.evaluate("document.documentElement.scrollWidth <= innerWidth + 1")
    learner.wait_for_load_state("networkidle")
    expect(learner.locator('[data-region="event-list-loading-placeholder"]:visible')).to_have_count(0, timeout=20000)
    learner.screenshot(path=out / "mobile.png")
    desk.get_by_role("link", name="Calendar").click()
    assert "/calendar/" in learner.url
    teacher = login(browser, "tutor")
    teacher.goto(course)
    expect(teacher.locator(".ms-tools").get_by_role("button", name="Use reading width")).to_be_visible()
    settings = teacher.locator(".ms-tools").get_by_role("link", name="Course settings")
    settings.click()
    assert "/course/edit.php" in teacher.url
    browser.close()
