from jobsmitra_crawler.discovery.ojas import read_advertisements


def test_read_selected_department_and_deduplicate():
    markup = """
    <table><tr><td>Navigation</td></tr></table>
    <select><option selected>Fixture Department</option></select>
    <table><tr><th>Advt No</th><th>Title</th><th>ENDS ON (dd/mm/yyyy)</th><th>Fees</th></tr>
    <tr><td>FIX/202627/1</td><td>કાલ્પનિક જાહેરાત</td><td>05/12/2026 23:59:00</td><td>300</td></tr>
    <tr><td>FIX/202627/1</td><td>કાલ્પનિક જાહેરાત</td><td>05/12/2026 23:59:00</td><td>300</td></tr>
    </table>
    """
    rows = read_advertisements(markup, "Fixture Department")
    assert len(rows) == 1
    assert rows[0].advertisement_number == "FIX/202627/1"
    assert rows[0].title == "કાલ્પનિક જાહેરાત"
    assert rows[0].fees == "300"


def test_browser_selects_department_before_reading():
    from playwright.sync_api import sync_playwright

    from jobsmitra_crawler.discovery.ojas import select_department

    with sync_playwright() as playwright:
        browser = playwright.chromium.launch(channel="chrome")
        page = browser.new_page(offline=True)
        page.set_content("""
            <select id="department" onchange="document.querySelector('table').hidden = false">
              <option value="">Choose</option><option value="fixture">Fixture Department</option>
            </select>
            <table hidden>
              <tr><th>Advt No</th><th>Title</th><th>Ends on</th><th>Fees</th></tr>
              <tr><td>FIX/1</td><td>Fictional listing</td><td>05/12/2026</td><td>300</td></tr>
            </table>
        """)
        rows = select_department(page, "#department", "Fixture Department")
        assert page.locator("#department").input_value() == "fixture"
        assert [row.advertisement_number for row in rows] == ["FIX/1"]
        browser.close()
