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
