import path from "node:path";
import { fileURLToPath } from "node:url";

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

export const projectRoot = path.resolve(__dirname, "..");
export const modelsRoot = path.join(projectRoot, "models");
export const modelCacheFile = path.join(projectRoot, "models.json");
export const runtimeRoot = path.join(projectRoot, "runtime");
export const pythonRoot = path.join(runtimeRoot, "python");
export const pythonExe = path.join(pythonRoot, "python.exe");
export const pythonScript = path.join(projectRoot, "python", "transcribe.py");
