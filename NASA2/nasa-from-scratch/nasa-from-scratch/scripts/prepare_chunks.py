import os, json, glob
def chunk(t, size=800, overlap=150):
    w=t.split(); out=[]; i=0
    while i<len(w):
        out.append(" ".join(w[i:i+size])); i+=max(1,size-overlap)
    return out
def main():
    os.makedirs("data", exist_ok=True)
    files = sorted(glob.glob("data/raw/*.txt"))[:5]
    out = []
    for path in files:
        base = os.path.basename(path)
        pid = os.path.splitext(base)[0]
        title = pid.replace("_"," ").title(); year = 2016
        with open(path,"r",encoding="utf-8",errors="ignore") as f:
            text=f.read().strip()
        for ch in chunk(text):
            out.append({"publication_id":pid,"title":title,"year":year,"url":"","chunk_text":ch})
    with open("data/chunks.jsonl","w") as f:
        for r in out: f.write(json.dumps(r)+"\n")
    print(f"wrote {len(out)} chunks from {len(files)} papers")
if __name__=="__main__": main()
