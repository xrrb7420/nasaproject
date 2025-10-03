import csv, os, re, sys, time, requests
from bs4 import BeautifulSoup
os.makedirs("data/raw", exist_ok=True)
def clean_text(t): return re.sub(r"\s+", " ", t).strip()
def extract_text_from_pmc(url: str) -> str:
    r = requests.get(url, timeout=60); r.raise_for_status()
    soup = BeautifulSoup(r.text, "html.parser")
    body = soup.select_one("#maincontent") or soup
    for sel in ["nav","header","footer",".figpopup",".ref-list",".panel"]:
        for el in body.select(sel): el.decompose()
    texts = []
    title = soup.find("h1")
    if title: texts.append(title.get_text(" "))
    for sec in body.select("h2, h3, h4, p, li, td"):
        texts.append(sec.get_text(" "))
    return clean_text("\n".join(texts))
def slug(s: str) -> str:
    s = re.sub(r"[^a-zA-Z0-9]+","_",s).strip("_"); return s.lower()[:80]
def main(csv_path: str):
    with open(csv_path) as f:
        for row in csv.DictReader(f):
            title, url = row["Title"].strip(), row["Link"].strip()
            print(f"Fetching: {title}")
            txt = extract_text_from_pmc(url)
            out = f"data/raw/{slug(title)}.txt"
            with open(out,"w",encoding="utf-8") as o: o.write(txt)
            time.sleep(1); print(f"Wrote {out} ({len(txt)} chars)")
if __name__ == "__main__": main(sys.argv[1] if len(sys.argv)>1 else "data/pmc.csv")
