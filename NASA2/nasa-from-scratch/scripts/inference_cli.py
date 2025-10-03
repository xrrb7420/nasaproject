import json, faiss, numpy as np, argparse
from typing import List, Dict
from transformers import AutoTokenizer, AutoModelForCausalLM
from sentence_transformers import SentenceTransformer
SPM="tokenizer/spm.model"; MODEL_DIR="sft"
META="index/meta.jsonl"; TEXT="index/text.jsonl"; INDEX="index/faiss.index"
def load_meta()->List[Dict]: return [json.loads(l) for l in open(META)]
def load_texts()->List[str]: return [json.loads(l)["chunk_text"] for l in open(TEXT)]
def retrieve(q: str, k: int):
    enc=SentenceTransformer("sentence-transformers/all-MiniLM-L6-v2")
    qv=enc.encode([q], normalize_embeddings=True)
    idx=faiss.read_index(INDEX); scores, idxs = idx.search(qv.astype(np.float32), k)
    meta, texts = load_meta(), load_texts()
    out=[]
    for i,s in zip(idxs[0], scores[0]):
        m=dict(meta[i]); m["score"]=float(s); m["chunk_text"]=texts[i]; out.append(m)
    return out
def prompt(q, chunks):
    ctx="\n\n---\n".join([f"[{c.get('title','Unknown')} {c.get('year','')}]\n{c.get('chunk_text','')}" for c in chunks])
    sys="Answer only using the context. Cite like [Title Year]. If unknown, say you don't know."
    user=f"Context:\n{ctx}\n\nQuestion: {q}"
    return f"<s>[SYSTEM]\n{sys}\n[/SYSTEM]\n[USER]\n{user}\n[/USER]\n[ASSISTANT]\n"
def main():
    ap=argparse.ArgumentParser()
    ap.add_argument("--question", required=True); ap.add_argument("--top_k", type=int, default=8); ap.add_argument("--max_new_tokens", type=int, default=256)
    a=ap.parse_args()
    tok=AutoTokenizer.from_pretrained(SPM, use_fast=True)
    model=AutoModelForCausalLM.from_pretrained(MODEL_DIR)
    chunks=retrieve(a.question, a.top_k)
    if not chunks: print("No supporting passages retrieved."); return
    p=prompt(a.question, chunks); ids=tok(p, return_tensors="pt").to(model.device)
    out=model.generate(**ids, max_new_tokens=a.max_new_tokens, do_sample=False, temperature=0.2, repetition_penalty=1.1)
    txt=tok.decode(out[0], skip_special_tokens=True); print(txt.split("[ASSISTANT]")[-1].strip())
if __name__=="__main__": main()
