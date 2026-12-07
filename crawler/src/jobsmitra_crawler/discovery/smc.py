"""Read Surat Municipal Corporation's official current advertisements."""

import re
from datetime import datetime
from urllib.parse import urljoin

from bs4 import BeautifulSoup

from jobsmitra_crawler.config.settings import Settings
from jobsmitra_crawler.discovery.gpsc import IST, submit
from jobsmitra_crawler.discovery.transport import fetch

ORIGIN = "https://www.suratmunicipal.gov.in"
LISTING = ORIGIN + "/Information/Recruitment"
APPLICATION = ORIGIN + "/recruitment/"


def open_recruitments(content: bytes, now: datetime) -> list[dict[str, str | int]]:
    soup = BeautifulSoup(content, "html.parser")
    candidates: dict[str, list[dict[str, str | int]]] = {}
    for row in soup.select(".row"):
        notice = row.select_one(":scope > div > p.gujartifont")
        if not notice:
            continue
        text = notice.get_text(" ", strip=True)
        reference = re.search(
            r"Advertisement No.:\s*P\.R\.O\. No\.\s*(\d{1,6}),\s*dated\s+(\d{2}/\d{2}/20\d{2})",
            text,
            re.IGNORECASE,
        )
        title = re.search(
            r"\b(?:for|to)\s+the posts? of\s+(.+?)(?:,\s+as well|\.$)", text, re.IGNORECASE
        )
        if not reference or not title or len(title[1]) > 255:
            continue
        fields = row.select(":scope > div > .recruitment-terms .recruitment-details")
        terms = {}
        for field in fields:
            label, _, value = field.get_text(" ", strip=True).partition(":")
            terms[label.strip()] = value.strip()
        count = terms.get("No position(s)", "")
        if not re.fullmatch(r"[1-9][0-9]{0,5}", count):
            continue
        try:
            year = datetime.strptime(reference[2], "%d/%m/%Y").year
            starts = datetime.strptime(
                terms.get("Application Start Date", ""), "%d/%m/%Y %I:%M %p"
            ).replace(tzinfo=IST)
            closes = datetime.strptime(
                terms.get("Application End Date", ""), "%d/%m/%Y %I:%M %p"
            ).replace(tzinfo=IST)
        except ValueError:
            continue
        if not starts <= now < closes:
            continue
        links = {
            a.get_text(" ", strip=True): urljoin(LISTING, str(a["href"]))
            for a in row.select(":scope > div > a[href]")
        }
        pdf = links.get("View More", "")
        if links.get("Apply Now") != APPLICATION or not re.fullmatch(
            r"https://www\.suratmunicipal\.gov\.in/Contents/Jobs/Opening/[0-9]+\.pdf",
            pdf,
            re.IGNORECASE,
        ):
            continue
        number = f"{reference[1]}/{year}"
        candidates.setdefault(number, []).append(
            {
                "advertisement_number": number,
                "title": title[1],
                "vacancies": int(count),
                "starts": starts.isoformat(),
                "deadline": closes.isoformat(),
                "official_url": pdf,
                "apply_url": APPLICATION,
            }
        )
    return [rows[0] for rows in candidates.values() if len(rows) == 1][:25]


def poll(settings: Settings) -> dict[str, int]:
    response = fetch(
        LISTING, {"www.suratmunicipal.gov.in"}, settings.crawler_user_agent, 1_500_000, 20, 2000
    )
    return submit(settings, "smc", open_recruitments(response.body, datetime.now(IST)))
