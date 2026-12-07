from datetime import datetime

from jobsmitra_crawler.discovery.gpsc import IST, open_recruitments


def test_reads_only_unique_open_rows_with_official_links() -> None:
    def row(number: str, deadline: str, notice: str) -> str:
        return f"""
        <tr><td>{number}</td><td><a href="{notice}">Fictional post</a></td>
        <td>2</td><td>{deadline}</td>
        <td><a href="https://gpsc-ojas.gujarat.gov.in/AdvtList.aspx?type=fixture">Apply</a></td></tr>
        """

    good = "/AdvertisementDetail?no=71&amp;tab=Advertisement"
    deadline = "15-12-2026 11:59 PM"
    rows = (
        row("71/2026-27", deadline, good)
        + row("72/2026-27", "01-12-2026 11:59 PM", good)
        + row("73/2026-27", deadline, "https://example.org/notice")
        + row("74/2026-27", deadline, good) * 2
    )
    page = f"""
    <table>
    <tr><th>Advt. No.</th><th>Description</th><th>Total Posts</th>
    <th>Last Apply Date</th><th>Apply Online</th></tr>
    {rows}
    </table>
    """
    records = open_recruitments(page.encode(), datetime(2026, 12, 7, tzinfo=IST))
    assert [record["advertisement_number"] for record in records] == ["71/2026-27"]
    assert records[0]["deadline"] == "2026-12-15T23:59:00+05:30"
