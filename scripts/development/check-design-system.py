"""Smoke-test the development design system with Playwright."""

import argparse
from pathlib import Path

from playwright.sync_api import expect, sync_playwright


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("--url", default="http://127.0.0.1:3014")
    parser.add_argument("--browser")
    parser.add_argument("--screenshots", type=Path)
    args = parser.parse_args()
    with sync_playwright() as playwright:
        browser = playwright.chromium.launch(executable_path=args.browser)
        for width in (390, 768, 1440):
            page = browser.new_page(viewport={"width": width, "height": 900})
            page.goto(f"{args.url}/dev/design-system")
            expect(page.get_by_role("heading", name="Design system", exact=True)).to_be_visible()
            assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
            trigger = page.get_by_role("button", name="Open dialog")
            trigger.click()
            expect(page.get_by_role("dialog")).to_be_visible()
            page.keyboard.press("Escape")
            expect(trigger).to_be_focused()
            table = page.get_by_role("table")
            page.get_by_role("button", name="Next", exact=True).click()
            expect(table.get_by_text("Fictional record 6")).to_be_visible()
            page.get_by_role("searchbox", name="Filter Example records").fill("unknown fixture")
            expect(page.get_by_text("No matching rows")).to_be_visible()
            page.goto(f"{args.url}/login")
            expect(page.get_by_role("heading", name="Student login")).to_be_visible()
            expect(page.get_by_role("textbox", name="Email address")).to_be_visible()
            assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
            if args.screenshots:
                args.screenshots.mkdir(parents=True, exist_ok=True)
                page.screenshot(path=args.screenshots / f"login-{width}.png")
                page.goto(f"{args.url}/dev/design-system")
                page.screenshot(path=args.screenshots / f"design-system-{width}.png", full_page=True)
            page.close()
            print(f"Passed at {width}px")


if __name__ == "__main__":
    main()
