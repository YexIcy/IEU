import fs from "node:fs/promises";
import { constants as fsConstants } from "node:fs";
import path from "node:path";
import { spawn } from "node:child_process";
import ffmpegPath from "ffmpeg-static";
import { ensureModel } from "./models.js";
import { ensureRuntime } from "./runtime.js";
import { pythonExe, pythonScript } from "./paths.js";

const DEFAULT_SAMPLE_RATE = 16000;
const DEFAULT_CHUNK_SIZE = 4000;

async function assertReadableFile(filePath) {
  await fs.access(filePath, fsConstants.R_OK);
}

export async function transcribeAudioFile({
  filePath,
  lang = "es",
  includeWords = true,
  maxAlternatives = 0,
} = {}) {
  if (!filePath) {
    throw new Error("Debes indicar la ruta del archivo de audio.");
  }

  if (!ffmpegPath) {
    throw new Error("No se encontro ffmpeg-static en esta instalacion.");
  }

  const absoluteFilePath = path.resolve(filePath);
  await assertReadableFile(absoluteFilePath);
  await ensureRuntime();

  const meta = await ensureModel({ lang, type: "small" });

  const segments = [];
  let pythonStdout = "";
  let pythonStderr = "";

  const ffmpegArgs = [
    "-nostdin",
    "-hide_banner",
    "-loglevel",
    "error",
    "-i",
    absoluteFilePath,
    "-vn",
    "-ac",
    "1",
    "-ar",
    String(DEFAULT_SAMPLE_RATE),
    "-f",
    "s16le",
    "-",
  ];

  const pythonArgs = [
    pythonScript,
    "--model",
    meta.modelPath,
    "--sample-rate",
    String(DEFAULT_SAMPLE_RATE),
    "--chunk-size",
    String(DEFAULT_CHUNK_SIZE),
    "--max-alternatives",
    String(maxAlternatives),
  ];

  if (includeWords) {
    pythonArgs.push("--include-words");
  }

  const ffmpeg = spawn(ffmpegPath, ffmpegArgs, {
    stdio: ["ignore", "pipe", "pipe"],
    windowsHide: true,
  });

  const python = spawn(pythonExe, pythonArgs, {
    stdio: ["pipe", "pipe", "pipe"],
    windowsHide: true,
  });

  let stderr = "";
  ffmpeg.stderr.on("data", (chunk) => {
    stderr += chunk.toString("utf8");
  });

  ffmpeg.stdout.pipe(python.stdin);

  python.stdout.on("data", (chunk) => {
    pythonStdout += chunk.toString("utf8");
  });
  python.stderr.on("data", (chunk) => {
    pythonStderr += chunk.toString("utf8");
  });

  const ffmpegExitCode = await new Promise((resolve, reject) => {
    ffmpeg.on("error", reject);
    ffmpeg.on("close", resolve);
  });

  const pythonExitCode = await new Promise((resolve, reject) => {
    python.on("error", reject);
    python.on("close", resolve);
  });

  if (ffmpegExitCode !== 0) {
    throw new Error(stderr.trim() || `ffmpeg termino con codigo ${ffmpegExitCode}.`);
  }

  if (pythonExitCode !== 0) {
    throw new Error(pythonStderr.trim() || `Python termino con codigo ${pythonExitCode}.`);
  }

  let payload;
  try {
    payload = JSON.parse(pythonStdout);
  } catch {
    throw new Error(`No pude parsear la respuesta del transcriptor Python.\n${pythonStdout}`);
  }

  if (Array.isArray(payload.segments)) {
    segments.push(...payload.segments);
  }

  return {
    filePath: absoluteFilePath,
    lang: lang.toLowerCase(),
    modelName: meta.model.name,
    modelPath: meta.modelPath,
    downloadedModelNow: meta.downloaded,
    text: payload.text || "",
    words: Array.isArray(payload.words) ? payload.words : [],
    segments,
  };
}
