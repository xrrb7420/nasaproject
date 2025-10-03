import os, json, re
import pandas as pd

POSSIBLE_COLS = {
    "pmc_id": ["pmc_id", "pmcid", "pmc id", "pmc"],
    "title": ["title", "paper_title", "publication_title"],
    "year": ["year", "publication_year", "pub_year", "date", "yr"],
    "abstract": ["abstract", "summary", "abs"],
    "keywords": ["keywords", "tags", "key words"],
    "full_text": ["full_text", "full text", "text", "content", "body"],
}

def find_col(df, candidates):
    lower_cols = {c.lower(): c for c in df.columns}
    for name in candidates:
        if name in lower_cols:
            return lower_cols[name]
    def norm(s):
        return re.sub(r"[^a-z]", "", s.lower())
    cand_norm = [norm(x) for x in candidates]
    for col in df.columns:
        if norm(col) in cand_norm:
            return col
    return None

def chunk(text, size=800, overlap=150):
    words = str(text or "").split()
    out = []
    i = 0
    while i < len(words):
        out.append(" ".join(words[i:i+size]))
        i += max(1, size - overlap)
    return out if out else [str(text or "").strip()]

def get_value(row, col):
    if col and col in row and pd.notna(row[col]):
        return str(row[col]).strip()
    return ""

def main(xlsx_path="data/SB_publication_PMC.xlsx", out_path="data/chunks.jsonl"):
    if not os.path.exists(xlsx_path):
        raise FileNotFoundError(f"Excel file not found: {xlsx_path}")
    os.makedirs(os.path.dirname(out_path), exist_ok=True)

    df = pd.read_excel(xlsx_path)
    col_map = {k: find_col(df, [c.lower() for c in v]) for k, v in POSSIBLE_COLS.items()}

    records = []
    for _, row in df.iterrows():
        pmc_id = get_value(row, col_map["pmc_id"]) or ""
        title = get_value(row, col_map["title"]) or "Unknown Title"
        year_raw = get_value(row, col_map["year"]) or ""
        year = None
        m = re.search(r"(19|20)\d{2}", year_raw)
        if m:
            year = int(m.group(0))
        abstract = get_value(row, col_map["abstract"]) or ""
        full_text = get_value(row, col_map["full_text"]) or ""
        keywords = get_value(row, col_map["keywords"]) or ""

        url = f"https://www.ncbi.nlm.nih.gov/pmc/articles/{pmc_id}/" if pmc_id else ""
        publication_id = (pmc_id or re.sub(r"[^a-z0-9]+", "_", title.lower()).strip("_"))[:80]

        base_text = "\n\n".join([part for part in [abstract, full_text] if part]).strip()
        if not base_text:
            base_text = " ".join([title, keywords]).strip()

        for ch in chunk(base_text):
            records.append({
                "publication_id": publication_id,
                "title": title,
                "year": year if year is not None else 2016,
                "url": url,
                "chunk_text": ch,
            })

    with open(out_path, "w", encoding="utf-8") as f:
        for r in records:
            f.write(json.dumps(r, ensure_ascii=False) + "\n")

    print(f"wrote {len(records)} chunks from {len(df)} rows -> {out_path}")

if __name__ == "__main__":
    main()
