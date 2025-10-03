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
