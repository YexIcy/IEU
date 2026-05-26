import { transcribeAudioFile } from "../src/transcribe.js";

const filePath = process.argv[2];
const lang = process.argv[3] || "es";

if (!filePath) {
  console.error("Uso: npm run transcribe -- <archivo> [lang]");
  process.exit(1);
}

const result = await transcribeAudioFile({ filePath, lang });
console.log(JSON.stringify(result, null, 2));
