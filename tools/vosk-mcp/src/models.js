import fs from "node:fs/promises";
import path from "node:path";
import extract from "extract-zip";
import { modelsRoot } from "./paths.js";

const MODEL_LIST_URL = "https://alphacephei.com/vosk/models/model-list.json";

function normalizeLang(lang) {
  return (lang || "es").trim().toLowerCase();
}

export async function fetchModelCatalog() {
  const response = await fetch(MODEL_LIST_URL);
  if (!response.ok) {
    throw new Error(`No se pudo descargar el catalogo de modelos (${response.status}).`);
  }

  return response.json();
}

export function pickModel(models, lang, type = "small") {
  const normalizedLang = normalizeLang(lang);
  const match = models.find(
    (model) =>
      model.lang === normalizedLang &&
      model.type === type &&
      model.obsolete === "false",
  );

  if (!match) {
    throw new Error(`No encontre un modelo ${type} activo para el idioma "${normalizedLang}".`);
  }

  return match;
}

export async function ensureModelDir() {
  await fs.mkdir(modelsRoot, { recursive: true });
}

export async function resolveInstalledModelByName(modelName) {
  const target = path.join(modelsRoot, modelName);

  try {
    const stats = await fs.stat(target);
    if (stats.isDirectory()) {
      return target;
    }
  } catch {
    return null;
  }

  return null;
}

export async function listInstalledModels() {
  await ensureModelDir();
  const entries = await fs.readdir(modelsRoot, { withFileTypes: true });
  return entries
    .filter((entry) => entry.isDirectory())
    .map((entry) => ({
      name: entry.name,
      path: path.join(modelsRoot, entry.name),
    }));
}

export async function ensureModel({ lang = "es", type = "small" } = {}) {
  await ensureModelDir();

  const models = await fetchModelCatalog();
  const model = pickModel(models, lang, type);
  const existingPath = await resolveInstalledModelByName(model.name);

  if (existingPath) {
    return {
      downloaded: false,
      model,
      modelPath: existingPath,
    };
  }

  const zipPath = path.join(modelsRoot, `${model.name}.zip`);
  const tempPath = `${zipPath}.part`;

  const response = await fetch(model.url);
  if (!response.ok || !response.body) {
    throw new Error(`No se pudo descargar ${model.name} (${response.status}).`);
  }

  const fileHandle = await fs.open(tempPath, "w");
  try {
    for await (const chunk of response.body) {
      await fileHandle.write(chunk);
    }
  } finally {
    await fileHandle.close();
  }

  await fs.rename(tempPath, zipPath);
  await extract(zipPath, { dir: modelsRoot });
  await fs.unlink(zipPath);

  return {
    downloaded: true,
    model,
    modelPath: path.join(modelsRoot, model.name),
  };
}
