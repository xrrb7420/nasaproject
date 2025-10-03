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
