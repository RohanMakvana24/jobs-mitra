"""Read OJAS listings from an operator-provided browser page."""

import re
from dataclasses import dataclass

from bs4 import BeautifulSoup
from playwright.sync_api import Page


@dataclass(frozen=True)
class Advertisement:
    department: str
    advertisement_number: str
    title: str
    deadline: str
    fees: str


def read_advertisements(markup: str, department: str) -> list[Advertisement]:
    soup = BeautifulSoup(markup, "html.parser")
    rows: dict[str, Advertisement] = {}
    for table in soup.find_all("table"):
        if table.has_attr("hidden"):
            continue
        header_indexes = None
        for row in table.find_all("tr"):
            if row.find_parent("table") is not table:
                continue
            values = [
                cell.get_text(" ", strip=True)
                for cell in row.find_all(["td", "th"], recursive=False)
            ]
            labels = [re.sub(r"\s+", " ", value.lower()) for value in values]
            if "advt no" in labels and "title" in labels and "fees" in labels:
                deadline = next(
                    (i for i, label in enumerate(labels) if label.startswith("ends on")), None
                )
                if deadline is not None:
                    header_indexes = (
                        labels.index("advt no"),
                        labels.index("title"),
                        deadline,
                        labels.index("fees"),
                    )
                continue
            if header_indexes is None or len(values) <= max(header_indexes):
                continue
            number, title, deadline_value, fees = (values[i] for i in header_indexes)
            if number and title:
                rows.setdefault(
                    number.casefold(),
                    Advertisement(department, number, title, deadline_value, fees),
                )
    return list(rows.values())


def select_department(page: Page, select_selector: str, department: str) -> list[Advertisement]:
    """Select a department on an already-open, approved listing page."""
    dropdown = page.locator(select_selector)
    selected = dropdown.locator("option:checked").inner_text(timeout=5000).strip()
    if selected != department:
        before = read_advertisements(page.content(), selected)
        dropdown.select_option(label=department, timeout=5000)
        page.wait_for_function(
            """([selector, label, previous]) => {
              const selected = document.querySelector(selector)?.selectedOptions?.[0];
              if (selected?.textContent?.trim() !== label) return false;
              return Array.from(document.querySelectorAll('table')).some(table => {
                if (table.hidden || !table.getClientRects().length) return false;
                const rows = Array.from(table.rows);
                const header = rows.findIndex(row => {
                  const labels = Array.from(row.cells, cell => cell.textContent.trim().toLowerCase());
                  return labels.includes('advt no') && labels.includes('title')
                    && labels.includes('fees') && labels.some(value => value.startsWith('ends on'));
                });
                if (header < 0) return false;
                const number = Array.from(rows[header].cells)
                  .findIndex(cell => cell.textContent.trim().toLowerCase() === 'advt no');
                return rows.slice(header + 1).some(row => {
                  const id = row.cells[number]?.textContent.trim();
                  return id && !previous.includes(id);
                });
              });
            }""",
            arg=[select_selector, department, [row.advertisement_number for row in before]],
            timeout=10000,
        )
    rows = read_advertisements(page.content(), department)
    if not rows:
        raise ValueError("The selected department has no readable advertisement rows.")
    return rows
