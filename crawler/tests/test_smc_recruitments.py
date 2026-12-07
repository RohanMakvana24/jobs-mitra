from datetime import datetime

from jobsmitra_crawler.discovery.gpsc import IST
from jobsmitra_crawler.discovery.smc import open_recruitments


def test_reads_a_single_official_advertisement_and_skips_closed_or_duplicate_rows() -> None:
    def row(number: int, deadline: str) -> str:
        return f"""
        <div class="row"><div>
        <p class="gujartifont">Advertisement No.: P.R.O. No. {number}, dated
        04/11/2026 – Applications for the posts of Fictional Professors, as well as a list.</p>
        <div class="recruitment-terms">
        <span class="recruitment-details">No position(s): 23</span>
        <span class="recruitment-details">Application Start Date: 30/11/2026 11:00 AM</span>
        <span class="recruitment-details">Application End Date: {deadline}</span>
        </div></div>
        <div><a href="/recruitment/">Apply Now</a></div>
        <div><a href="/Contents/Jobs/Opening/{number}.pdf">View More</a></div>
        </div>
        """

    page = row(999, "14/12/2026 11:00 PM") + row(998, "02/12/2026 11:00 PM")
    page += row(997, "14/12/2026 11:00 PM") * 2
    results = open_recruitments(page.encode(), datetime(2026, 12, 7, tzinfo=IST))
    assert [(r["advertisement_number"], r["vacancies"]) for r in results] == [("999/2026", 23)]
