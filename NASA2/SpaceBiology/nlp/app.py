import os
import time
import json
from typing import List, Dict, Any

import orjson
from fastapi import FastAPI
from fastapi.responses import HTMLResponse, ORJSONResponse
from fastapi.staticfiles import StaticFiles
from transformers import pipeline

from retriever import Retriever


BASE_DIR = os.path.dirname(__file__)
CHAT_LOG = os.path.join(BASE_DIR, 'chat_history.json')


def orjson_dumps(v, *, default):
    return orjson.dumps(v, default=default)


app = FastAPI(default_response_class=ORJSONResponse)
static_dir = os.path.join(BASE_DIR, 'frontend')
if not os.path.isdir(static_dir):
    os.makedirs(static_dir, exist_ok=True)
app.mount("/static", StaticFiles(directory=static_dir), name="static")


retriever: Retriever = None  # type: ignore
qa = None


@app.on_event("startup")
def _load_components():
    global retriever, qa
    retriever = Retriever()
    qa = pipeline("question-answering", model="deepset/roberta-base-squad2")


def log_chat(entry: Dict[str, Any]) -> None:
    line = json.dumps(entry, ensure_ascii=False)
    with open(CHAT_LOG, 'a', encoding='utf-8') as f:
        f.write(line + "\n")


@app.post("/ask")
async def ask(payload: Dict[str, Any]):
    start = time.time()
    question: str = (payload.get("question") or "").strip()
    if not question:
        return {
            "answer": "",
            "answer_markdown": "",
            "answer_html": "",
            "sources": []
        }

    # Retrieve top docs (logic unchanged)
    top_docs = retriever.search(question, top_k=3)
    if not top_docs:
        answer = "⚠️ Sorry, I couldn’t find an answer in the SB_publication_PMC dataset."
        resp = {
            "answer": answer,
            "answer_markdown": answer,
            "answer_html": f"<p>{answer}</p>",
            "sources": []
        }
        log_chat({"q": question, "a": answer, "sources": [], "ms": int((time.time()-start)*1000)})
        return resp

    # Build context (logic unchanged)
    combined = "\n\n".join([d['text'] for d in top_docs])

    # QA extractive answer (logic unchanged)
    result = qa(question=question, context=combined)
    answer_text = (result.get('answer') or '').strip()
    score = float(result.get('score') or 0.0)

    if not answer_text or score < 0.18:  # conservative threshold
        answer_text = "⚠️ Sorry, I couldn’t find an answer in the SB_publication_PMC dataset."

    # Trim to ~2-3 sentences (keep behavior)
    parts = answer_text.split('. ')
    if len(parts) > 3:
        answer_text = '. '.join(parts[:3]).strip()
        if not answer_text.endswith('.'):
            answer_text += '.'

    sources = [
        {
            "title": d['title'],
            "pmcid": d['id'],
            "url": d.get('url') or ''
        }
        for d in top_docs
    ]

    # Build professional markdown + HTML (formatting only)
    bullet_md = "\n".join([
        f"- {s['title']} ({s['pmcid']}) – [Read more]({s['url']})" if s['url'] else f"- {s['title']} ({s['pmcid']})"
        for s in sources
    ])
    answer_md = f"{answer_text}\n\n**Sources:**\n{bullet_md}" if sources else answer_text

    bullets_html = ''.join([
        "<li>" + s['title'] + f" ({s['pmcid']})" + (f" – <a href=\"{s['url']}\" target=\"_blank\">Read more</a>" if s['url'] else '') + "</li>"
        for s in sources
    ])
    answer_html = f"<p>{answer_text}</p>" + (f"<p><strong>Sources:</strong></p><ul>{bullets_html}</ul>" if sources else '')

    resp = {
        "answer": answer_text,
        "answer_markdown": answer_md,
        "answer_html": answer_html,
        "sources": sources
    }
    log_chat({"q": question, "a": answer_text, "sources": sources, "ms": int((time.time()-start)*1000)})
    return resp


@app.get("/admin", response_class=HTMLResponse)
async def admin():
    total = 0
    times: List[int] = []
    recent: List[Dict[str, Any]] = []
    if os.path.exists(CHAT_LOG):
        with open(CHAT_LOG, 'r', encoding='utf-8') as f:
            lines = f.readlines()[-50:]
        for line in lines:
            try:
                obj = json.loads(line)
                recent.append(obj)
                total += 1
                if 'ms' in obj:
                    times.append(int(obj['ms']))
            except Exception:
                continue
    avg_ms = int(sum(times)/len(times)) if times else 0
    rows = ''.join([
        f"<tr><td>{i+1}</td><td>{e.get('q','')}</td><td>{e.get('a','')}</td><td>{e.get('ms',0)}</td></tr>"
        for i, e in enumerate(recent[::-1])
    ])
    html = f"""
    <html>
    <head>
      <title>SB_publication_PMC Admin</title>
      <style>
        body {{ font-family: Arial, sans-serif; padding: 20px; }}
        table {{ width: 100%; border-collapse: collapse; }}
        th, td {{ border: 1px solid #ccc; padding: 6px; }}
      </style>
    </head>
    <body>
      <h2>Admin Dashboard</h2>
      <div>Total recent: {total} &nbsp; | &nbsp; Avg response time: {avg_ms} ms</div>
      <h3>Recent</h3>
      <table>
        <thead><tr><th>#</th><th>Question</th><th>Answer</th><th>ms</th></tr></thead>
        <tbody>{rows}</tbody>
      </table>
    </body>
    </html>
    """
    return HTMLResponse(html)


