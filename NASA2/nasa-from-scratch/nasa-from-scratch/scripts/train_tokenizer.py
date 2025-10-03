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
