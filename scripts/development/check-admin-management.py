"""Exercise Phase 05 administration UI against an isolated seeded environment."""

import argparse
import json
import re
from pathlib import Path

from playwright.sync_api import expect, sync_playwright


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("--url", default="http://localhost:3001")
    parser.add_argument("--credentials", type=Path, required=True)
    parser.add_argument("--browser")
    parser.add_argument("--screenshots", type=Path)
    args = parser.parse_args()
    fixtures = json.loads(args.credentials.read_text())
    with sync_playwright() as playwright:
        browser = playwright.chromium.launch(executable_path=args.browser)
        page = browser.new_page(viewport={"width": 1440, "height": 1000})

        def capture(name: str) -> None:
            if args.screenshots:
                args.screenshots.mkdir(parents=True, exist_ok=True)
                page.screenshot(path=args.screenshots / f"admin-{name}.png")

        def visit(path: str, title: str) -> None:
            page.goto(f"{args.url}/admin/{path}")
            expect(page.get_by_role("heading", name=title, exact=True, level=1)).to_be_visible()

        page.goto(f"{args.url}/admin/login")
        page.get_by_label("Email address").fill(fixtures["admin"]["email"])
        page.get_by_role("button", name="Continue", exact=True).click()
        page.locator("input[type=password]").fill(fixtures["admin"]["password"])
        page.get_by_role("button", name="Sign in", exact=True).click()
        expect(page).to_have_url(re.compile(r"/admin/?$"))

        visit("users/students", "Students")
        student = page.get_by_role("link", name="Fictional QA Student", exact=True)
        expect(student).to_be_visible()
        capture("students")
        page.get_by_role("searchbox", name="Search students").fill("no-matching-acceptance-fixture")
        page.get_by_role("button", name="Apply", exact=True).click()
        expect(page.get_by_text("No matching records")).to_be_visible()
        expect(page).to_have_url(re.compile(r"q=no-matching-acceptance-fixture"))
        page.get_by_role("button", name="Clear", exact=True).click()
        expect(student).to_be_visible()
        student.click()
        expect(page.get_by_role("heading", name="Account overview")).to_be_visible()
        suspend = page.get_by_role("button", name="Suspend account", exact=True)
        suspend.click()
        expect(page.get_by_role("dialog", name="Suspend account")).to_be_visible()
        capture("student-suspend-confirmation")
        page.keyboard.press("Escape")
        expect(suspend).to_be_focused()
        capture("student-details")
        print("Student results, search, detail and confirmation focus passed")

        visit("users/administrators", "Administrators")
        invite = page.get_by_role("button", name="Invite administrator", exact=True)
        expect(invite).to_be_visible()
        capture("administrators")
        invite.click()
        expect(page.get_by_role("dialog", name="Invite administrator").get_by_role("textbox", name="Email")).to_be_visible()
        page.keyboard.press("Escape")
        expect(invite).to_be_focused()

        visit("users/roles", "Roles")
        page.get_by_role("link", name="Super Admin", exact=True).click()
        expect(page.get_by_role("heading", name="Permission matrix")).to_be_visible()
        assert page.get_by_role("checkbox").count() > 0
        assert all(not checkbox.is_enabled() for checkbox in page.get_by_role("checkbox").all())
        expect(page.get_by_role("heading", name="Assigned users", exact=True)).to_be_visible()
        capture("role-detail")
        visit("users/permissions", "Permissions")
        expect(page.get_by_text("admin.access", exact=True)).to_be_visible()
        capture("permissions")
        print("Administrator invitation dialog, built-in role matrix and permissions passed")

        visit("system/audit-logs", "Audit logs")
        details = page.get_by_role("button", name="View details", exact=True).first
        details.click()
        drawer = page.get_by_role("dialog", name="View details")
        expect(drawer.get_by_text("Correlation ID")).to_be_visible()
        capture("audit-drawer")
        page.keyboard.press("Escape")
        expect(details).to_be_focused()
        capture("audit-logs")

        visit("settings/general", "General settings")
        expect(page.get_by_role("textbox", name="Website name")).to_be_visible()
        capture("general-settings")
        visit("settings/seo", "SEO settings")
        expect(page.get_by_role("textbox", name="Default SEO title")).to_be_visible()
        capture("seo-settings")
        visit("settings/features", "Feature flags")
        expect(page.get_by_text("No feature flags configured")).to_be_visible()
        visit("account", "My account")
        expect(page.get_by_role("main").get_by_text(fixtures["admin"]["email"], exact=True)).to_be_visible()
        capture("my-account")
        visit("security#active-sessions", "Account security")
        expect(page.get_by_text("This device", exact=True)).to_be_visible()
        expect(page.get_by_role("heading", name="Security activity")).to_be_visible()
        capture("account-security")
        print("Audit drawer, settings, account and session UI passed")

        for width in (320, 390, 768, 1024, 1440, 1920):
            page.set_viewport_size({"width": width, "height": 900})
            for route, title, ready in (
                ("users/students", "Students", "Fictional QA Student"),
                ("system/audit-logs", "Audit logs", "View details"),
                ("security", "Account security", "This device"),
            ):
                visit(route, title)
                expect(page.get_by_text(ready, exact=True).first).to_be_visible()
                assert page.evaluate("document.documentElement.scrollWidth <= innerWidth"), (
                    route,
                    width,
                )
                if width == 390:
                    capture(route.split("/")[-1] + "-mobile")
            print(f"Student list, audit and security have no document overflow at {width}px")
        browser.close()


if __name__ == "__main__":
    main()
