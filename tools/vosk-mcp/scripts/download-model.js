import { ensureModel } from "../src/models.js";

function parseArgs(argv) {
  const args = { lang: "es" };

  for (let index = 0; index < argv.length; index += 1) {
    const current = argv[index];
    if (current === "--lang" && argv[index + 1]) {
      args.lang = argv[index + 1];
      index += 1;
    }
  }

  return args;
}

const options = parseArgs(process.argv.slice(2));
const result = await ensureModel({ lang: options.lang, type: "small" });

console.log(
  JSON.stringify(
    {
      lang: options.lang,
      model: result.model.name,
      modelPath: result.modelPath,
      downloaded: result.downloaded,
    },
    null,
    2,
  ),
);
