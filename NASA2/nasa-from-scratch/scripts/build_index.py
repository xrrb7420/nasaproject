import json, argparse, faiss, numpy as np
from sentence_transformers import SentenceTransformer
def main():
    ap=argparse.ArgumentParser()
    ap.add_argument("--chunks", required=True)
    ap.add_argument("--out_index", required=True)
    ap.add_argument("--out_meta", required=True)
    ap.add_argument("--out_text", required=True)
    a=ap.parse_args()
    enc=SentenceTransformer("sentence-transformers/all-MiniLM-L6-v2")
    texts, meta, raw = [], [], []
    with open(a.chunks) as f:
        for line in f:
            r=json.loads(line)
            texts.append(r["chunk_text"])
            meta.append({"publication_id":r["publication_id"],"title":r.get("title"),"year":r.get("year"),"url":r.get("url")})
            raw.append({"chunk_text":r["chunk_text"]})
    embs=enc.encode(texts, batch_size=128, show_progress_bar=True, convert_to_numpy=True, normalize_embeddings=True)
    idx=faiss.IndexFlatIP(embs.shape[1]); idx.add(embs.astype(np.float32)); faiss.write_index(idx, a.out_index)
    with open(a.out_meta,"w") as f:
        for m in meta: f.write(json.dumps(m)+"\n")
    with open(a.out_text,"w") as f:
        for r in raw: f.write(json.dumps(r)+"\n")
    print("index built:", len(texts))
if __name__=="__main__": main()
