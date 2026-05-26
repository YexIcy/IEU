import argparse
import json
import sys

from vosk import KaldiRecognizer, Model, SetLogLevel


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("--model", required=True)
    parser.add_argument("--sample-rate", type=float, default=16000)
    parser.add_argument("--chunk-size", type=int, default=4000)
    parser.add_argument("--max-alternatives", type=int, default=0)
    parser.add_argument("--include-words", action="store_true")
    args = parser.parse_args()

    SetLogLevel(-1)

    model = Model(args.model)
    recognizer = KaldiRecognizer(model, args.sample_rate)
    recognizer.SetMaxAlternatives(args.max_alternatives)
    recognizer.SetWords(args.include_words)
    recognizer.SetPartialWords(False)

    segments = []

    while True:
        chunk = sys.stdin.buffer.read(args.chunk_size)
        if not chunk:
            break

        if recognizer.AcceptWaveform(chunk):
            result = json.loads(recognizer.Result())
            text = result.get("text", "").strip()
            words = result.get("result", [])
            if text or words:
                segments.append({
                    "text": text,
                    "words": words,
                })

    final_result = json.loads(recognizer.FinalResult())
    final_text = final_result.get("text", "").strip()
    final_words = final_result.get("result", [])
    if final_text or final_words:
        segments.append({
            "text": final_text,
            "words": final_words,
        })

    text = " ".join(segment["text"] for segment in segments if segment["text"]).strip()
    words = []
    for segment in segments:
        words.extend(segment.get("words", []))

    payload = {
        "text": text,
        "words": words,
        "segments": segments,
    }
    sys.stdout.write(json.dumps(payload))


if __name__ == "__main__":
    main()
