"""Read structured vacancies from GPSC's official open-recruitment listing."""

import re
from datetime import datetime
from urllib.parse import urljoin
from zoneinfo import ZoneInfo

import httpx
from bs4 import BeautifulSoup

from jobsmitra_crawler.config.settings import Settings
from jobsmitra_crawler.discovery.transport import fetch

ORIGIN = "https://gpsc.gujarat.gov.in"
LISTING = ORIGIN + "/RecruitmentOpen"
HEADERS = ["Advt. No.", "Description", "Total Posts", "Last Apply Date", "Apply Online"]
IST = ZoneInfo("Asia/Kolkata")


def open_recruitments(content: bytes, now: datetime) -> list[dict[str, str | int]]:
    soup = BeautifulSoup(content, "html.parser")
    records: dict[str, list[dict[str, str | int]]] = {}
    for table in soup.select("table"):
        if [cell.get_text(" ", strip=True) for cell in table.select("th")] != HEADERS:
            continue
        for row in table.select("tr"):
            cells = row.find_all("td", recursive=False)
            if len(cells) != len(HEADERS):
                continue
            number, title, vacancies, deadline, _ = (
                cell.get_text(" ", strip=True) for cell in cells
            )
            notice = cells[1].select_one("a[href]")
            apply = cells[4].select_one("a[href]")
            if not notice or not apply or not title or len(title) > 255:
                continue
            notice_url = urljoin(LISTING, str(notice["href"]))
            apply_url = str(apply["href"])
            if (
                not re.fullmatch(r"[0-9]{1,5}/20[0-9]{2}-[0-9]{2}", number)
                or not re.fullmatch(r"[1-9][0-9]{0,5}", vacancies)
                or not re.fullmatch(
                    r"https://gpsc\.gujarat\.gov\.in/AdvertisementDetail\?no=[0-9]+&tab=Advertisement",
                    notice_url,
                )
                or not re.fullmatch(
                    r"https://gpsc-ojas\.gujarat\.gov\.in/AdvtList\.aspx\?type=[A-Za-z0-9+/=%_-]+",
                    apply_url,
                )
            ):
                continue
            try:
                closes = datetime.strptime(deadline, "%d-%m-%Y %I:%M %p").replace(tzinfo=IST)
            except ValueError:
                continue
            if closes <= now:
                continue
            records.setdefault(number, []).append(
                {
                    "advertisement_number": number,
                    "title": title,
                    "vacancies": int(vacancies),
                    "deadline": closes.isoformat(),
                    "official_url": notice_url,
                    "apply_url": apply_url,
                }
            )
    return [rows[0] for rows in records.values() if len(rows) == 1][:25]


def poll(settings: Settings) -> dict[str, int]:
    response = fetch(
        LISTING, {"gpsc.gujarat.gov.in"}, settings.crawler_user_agent, 1_500_000, 20, 2000
    )
    records = open_recruitments(response.body, datetime.now(IST))
    return submit(settings, "gpsc", records)


def submit(settings: Settings, board: str, records: list[dict[str, str | int]]) -> dict[str, int]:
    origin = httpx.URL(settings.laravel_api_url)
    if origin.scheme != "https" and not (
        settings.app_env in {"local", "testing"}
        and origin.host in {"localhost", "127.0.0.1", "::1"}
    ):
        raise ValueError("The worker API requires HTTPS outside local testing")
    with httpx.Client(
        base_url=origin, timeout=15, trust_env=False, follow_redirects=False
    ) as client:
        result = client.post(
            f"internal/crawler/{board}-recruitments",
            headers={"Authorization": f"Bearer {settings.laravel_internal_api_key}"},
            json={"records": records},
        )
        result.raise_for_status()
        return {"submitted": len(records), "created": int(result.json()["data"]["created"])}
