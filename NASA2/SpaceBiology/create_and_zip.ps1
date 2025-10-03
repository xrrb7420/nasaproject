$root = "nasa-from-scratch"
New-Item -ItemType Directory -Force -Path $root, "$root/scripts", "$root/data", "$root/tokenizer", "$root/index", "$root/pretrain", "$root/sft" | Out-Null

@"
transformers==4.43.3
datasets==2.20.0
accelerate==0.33.0
sentencepiece==0.2.0
tokenizers==0.19.1
torch>=2.2.0
faiss-cpu==1.7.4
sentence-transformers==3.0.1
evaluate==0.4.2
rouge-score==0.1.2
requests==2.32.3
beautifulsoup4==4.12.3
numpy==1.26.4
"@ | Set-Content "$root/requirements.txt"

@"
Title,Link
Mice in Bion-M 1 space mission: training and selection,https://www.ncbi.nlm.nih.gov/pmc/articles/PMC4136787/
Microgravity induces pelvic bone loss through osteoclastic activity, osteocytic osteolysis, and osteoblastic cell cycle inhibition by CDKN1a/p21,https://www.ncbi.nlm.nih.gov/pmc/articles/PMC3630201/
Stem Cell Health and Tissue Regeneration in Microgravity,https://www.ncbi.nlm.nih.gov/pmc/articles/PMC11988870/
Microgravity Reduces the Differentiation and Regenerative Potential of Embryonic Stem Cells,https://www.ncbi.nlm.nih.gov/pmc/articles/PMC7998608/
Microgravity validation of a novel system for RNA isolation and multiplex quantitative real time PCR analysis of gene expression on the International Space Station,https://www.ncbi.nlm.nih.gov/pmc/articles/PMC8396460/
"@ | Set-Content "$root/data/pmc.csv"

# Write all scripts (same content as bash section)
# fetch_pmc.py
@'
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
'@ | Set-Content "$root/scripts/fetch_pmc.py"

# prepare_chunks.py
@'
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
'@ | Set-Content "$root/scripts/prepare_chunks.py"

# train_tokenizer.py
@'
import os, json, sentencepiece as spm
def main():
    os.makedirs("tokenizer", exist_ok=True)
    with open("data/chunks.jsonl") as f, open("data/corpus.txt","w") as out:
        for line in f: out.write(json.loads(line)["chunk_text"].replace("\n"," ")+"\n")
    spm.SentencePieceTrainer.Train(
        input="data/corpus.txt", model_prefix="tokenizer/spm",
        vocab_size=16000, character_coverage=0.9995, model_type="bpe",
        user_defined_symbols=["[SYSTEM]","[USER]","[ASSISTANT]"]
    )
    print("tokenizer -> tokenizer/spm.model")
if __name__=="__main__": main()
'@ | Set-Content "$root/scripts/train_tokenizer.py"

# pretrain_gpt.py
@'
import json
from datasets import load_dataset
from transformers import AutoConfig, AutoModelForCausalLM, PreTrainedTokenizerFast, Trainer, TrainingArguments, DataCollatorForLanguageModeling
SPM="tokenizer/spm.model"
def tok(): return PreTrainedTokenizerFast(tokenizer_file=SPM, bos_token="<s>", eos_token="</s>", unk_token="<unk>", pad_token="<pad>")
def make_model(vocab):
    cfg = AutoConfig.from_pretrained("gpt2", vocab_size=vocab, n_positions=2048, n_ctx=2048, n_embd=768, n_layer=12, n_head=12, bos_token_id=0, eos_token_id=1, pad_token_id=3)
    return AutoModelForCausalLM.from_config(cfg)
def main():
    t=tok()
    with open("data/chunks.jsonl") as f, open("data/corpus.txt","w") as out:
        for line in f: out.write(json.loads(line)["chunk_text"].replace("\n"," ")+"\n")
    ds = load_dataset("text", data_files={"train":"data/corpus.txt"})["train"]
    tok_ds = ds.map(lambda ex: t(ex["text"], truncation=True, max_length=1024), batched=True, remove_columns=["text"])
    m = make_model(t.vocab_size); m.resize_token_embeddings(t.vocab_size)
    args = TrainingArguments(output_dir="pretrain", per_device_train_batch_size=2, gradient_accumulation_steps=8, num_train_epochs=2, learning_rate=3e-4, warmup_steps=50, logging_steps=10, save_steps=200, max_steps=800)
    coll = DataCollatorForLanguageModeling(t, mlm=False)
    Trainer(model=m, args=args, train_dataset=tok_ds, data_collator=coll).train()
    m.save_pretrained("pretrain"); print("pretrain -> pretrain/")
if __name__=="__main__": main()
'@ | Set-Content "$root/scripts/pretrain_gpt.py"

# gen_synth_qa.py
@'
import json, random, os
def qgen(title, txt):
    s=[x.strip() for x in txt.split(".") if len(x.split())>6]
    if not s: return None
    claim=random.choice(s); topic=" ".join(claim.split()[:3])
    q=f"What does {title} report about {topic}?"; a=f"{claim} [{title} 2016]."
    return q,a
def main():
    os.makedirs("synth", exist_ok=True)
    ex=[]
    with open("data/chunks.jsonl") as f:
        for line in f:
            r=json.loads(line); qa=qgen(r["title"], r["chunk_text"])
            if qa:
                q,a=qa
                ex.append({"id":r["publication_id"],"question":q,"contexts":[r],"answer":a,"citations":[r["publication_id"]]})
    random.shuffle(ex); split=int(0.9*len(ex)) if len(ex)>10 else max(1,len(ex)-1)
    with open("synth/train.jsonl","w") as f:
        for e in ex[:split]: f.write(json.dumps(e)+"\n")
    with open("synth/val.jsonl","w") as f:
        for e in ex[split:]: f.write(json.dumps(e)+"\n")
    print(f"train={split}, val={len(ex)-split}")
if __name__=="__main__": main()
'@ | Set-Content "$root/scripts/gen_synth_qa.py"

# sft_qa.py
@'
from datasets import load_dataset
from transformers import PreTrainedTokenizerFast, AutoModelForCausalLM, Trainer, TrainingArguments
SPM="tokenizer/spm.model"
def tok(): return PreTrainedTokenizerFast(tokenizer_file=SPM, bos_token="<s>", eos_token="</s>", unk_token="<unk>", pad_token="<pad>")
def fmt(ex):
    ctx="\n---\n".join([f"[{c['title']} {c.get('year','')}]\n{c['chunk_text']}" for c in ex["contexts"]])
    sys="Answer only using the context. Cite as [Title Year]. If unknown, say you don't know."
    user=f"Context:\n{ctx}\n\nQuestion: {ex['question']}"
    return f"<s>[SYSTEM]\n{sys}\n[/SYSTEM]\n[USER]\n{user}\n[/USER]\n[ASSISTANT]\n{ex['answer']}\n[/ASSISTANT]</s>"
def main():
    t=tok(); m=AutoModelForCausalLM.from_pretrained("pretrain")
    ds=load_dataset("json", data_files={"train":"synth/train.jsonl","validation":"synth/val.jsonl"})
    ds=ds.map(lambda ex: {"text": fmt(ex)}).map(lambda ex: t(ex["text"], truncation=True, max_length=1024), batched=True, remove_columns=["text"])
    args=TrainingArguments(output_dir="sft", per_device_train_batch_size=2, gradient_accumulation_steps=8, num_train_epochs=1, learning_rate=1e-4, logging_steps=10, save_steps=200, evaluation_strategy="steps", eval_steps=200)
    Trainer(model=m, args=args, train_dataset=ds["train"], eval_dataset=ds["validation"]).train()
    m.save_pretrained("sft"); print("sft -> sft/")
if __name__=="__main__": main()
'@ | Set-Content "$root/scripts/sft_qa.py"

# build_index.py
@'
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
'@ | Set-Content "$root/scripts/build_index.py"

# inference_cli.py
@'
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
'@ | Set-Content "$root/scripts/inference_cli.py"

Compress-Archive -Force -Path $root -DestinationPath "nasa-from-scratch.zip"
Write-Output "Created nasa-from-scratch.zip"