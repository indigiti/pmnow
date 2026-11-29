"""Bounded source document discovery; results are evidence candidates, never published facts."""
from html.parser import HTMLParser
from urllib.parse import urljoin, urlsplit
import hashlib
import httpx

SOURCES = {
    "pmrda": "https://www.pmrda.gov.in/en/tender-notice/",
    "metro": "https://punemetrorail.org/project-update",
    "ogd": "https://www.data.gov.in/",
}

class Links(HTMLParser):
    def __init__(self, url):
        super().__init__(convert_charrefs=True)
        self.url = url
        self.rows = []
        self.href = None
        self.label = []
    def handle_starttag(self, tag, attrs):
        if tag == "a":
            self.href = dict(attrs).get("href")
            self.label = []
    def handle_data(self, data):
        if self.href:
            self.label.append(data)
    def handle_endtag(self, tag):
        if tag != "a" or not self.href:
            return
        url = urljoin(self.url, self.href)
        label = " ".join(" ".join(self.label).split())[:300]
        if urlsplit(url).scheme == "https" and urlsplit(url).hostname == urlsplit(self.url).hostname and label and len(self.rows) < 200:
            self.rows.append({"title": label, "url": url[:2048]})
        self.href = None

def extract_links(url, html):
    parser = Links(url)
    parser.feed(html)
    return list({r["url"]: r for r in parser.rows}.values())

async def acquire(source):
    url = SOURCES[source]  # Fixed audited destinations; no arbitrary user URL fetching.
    async with httpx.AsyncClient(timeout=12, follow_redirects=False, trust_env=False) as client:
        async with client.stream("GET", url, headers={"User-Agent": "PMNow civic evidence discovery/1.0", "Accept": "text/html"}) as response:
            response.raise_for_status()
            if "text/html" not in response.headers.get("content-type", ""):
                raise ValueError("Expected HTML")
            data = bytearray()
            async for chunk in response.aiter_bytes():
                data.extend(chunk)
                if len(data) > 2_000_000:
                    raise ValueError("Source response exceeds limit")
    return {"source": source, "url": url, "sha256": hashlib.sha256(data).hexdigest(), "links": extract_links(url, data.decode("utf-8", errors="replace")), "status": "review_required"}
