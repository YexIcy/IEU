import fs from "node:fs/promises";
import { spawn } from "node:child_process";
import extract from "extract-zip";
import { pythonExe, pythonRoot, runtimeRoot } from "./paths.js";

const PYTHON_VERSION = "3.11.9";
const PYTHON_ZIP_URL = `https://www.python.org/ftp/python/${PYTHON_VERSION}/python-${PYTHON_VERSION}-embed-amd64.zip`;
const GET_PIP_URL = "https://bootstrap.pypa.io/get-pip.py";
let runtimePromise;

async function exists(targetPath) {
  try {
    await fs.access(targetPath);
    return true;
  } catch {
    return false;
  }
}

async function run(command, args, options = {}) {
  return new Promise((resolve, reject) => {
    let stdout = "";
    let stderr = "";
    const child = spawn(command, args, {
      windowsHide: true,
      ...options,
    });

    child.stdout?.on("data", (chunk) => {
      stdout += chunk.toString("utf8");
    });
    child.stderr?.on("data", (chunk) => {
      stderr += chunk.toString("utf8");
    });
    child.on("error", reject);
    child.on("close", (code) => {
      if (code === 0) {
        resolve({ stdout, stderr });
        return;
      }

      reject(new Error(stderr.trim() || `${command} termino con codigo ${code}.`));
    });
  });
}

async function downloadToFile(url, destination) {
  const response = await fetch(url);
  if (!response.ok || !response.body) {
    throw new Error(`No se pudo descargar ${url} (${response.status}).`);
  }

  const tempFile = `${destination}.part`;
  const fileHandle = await fs.open(tempFile, "w");
  try {
    for await (const chunk of response.body) {
      await fileHandle.write(chunk);
    }
  } finally {
    await fileHandle.close();
  }

  await fs.rename(tempFile, destination);
}

async function enableSitePackages() {
  const entries = await fs.readdir(pythonRoot);
  const pthFile = entries.find((entry) => entry.endsWith("._pth"));
  if (!pthFile) {
    return;
  }

  const pthPath = `${pythonRoot}\\${pthFile}`;
  const original = await fs.readFile(pthPath, "utf8");
  if (original.includes("import site") && !original.includes("#import site")) {
    return;
  }

  const updated = original.replace(/^#import site$/m, "import site");
  await fs.writeFile(pthPath, updated, "utf8");
}

async function installEmbeddedPython() {
  await fs.mkdir(runtimeRoot, { recursive: true });
  const archivePath = `${runtimeRoot}\\python-${PYTHON_VERSION}-embed-amd64.zip`;

  if (!(await exists(pythonExe))) {
    if (!(await exists(archivePath))) {
      await downloadToFile(PYTHON_ZIP_URL, archivePath);
    }

    await fs.mkdir(pythonRoot, { recursive: true });
    await extract(archivePath, { dir: pythonRoot });
    await enableSitePackages();
  }
}

async function installPipAndDependencies() {
  const pipMarker = `${pythonRoot}\\Lib\\site-packages\\pip`;
  if (!(await exists(pipMarker))) {
    const getPipPath = `${runtimeRoot}\\get-pip.py`;
    if (!(await exists(getPipPath))) {
      await downloadToFile(GET_PIP_URL, getPipPath);
    }

    await run(pythonExe, [getPipPath], { cwd: pythonRoot });
  }

  const voskMarker = `${pythonRoot}\\Lib\\site-packages\\vosk`;
  if (!(await exists(voskMarker))) {
    await run(
      pythonExe,
      ["-m", "pip", "install", "--disable-pip-version-check", "vosk==0.3.45"],
      {
        cwd: pythonRoot,
      },
    );
  }
}

export async function ensureRuntime() {
  runtimePromise ??= (async () => {
    await installEmbeddedPython();
    await installPipAndDependencies();

    return {
      pythonExe,
      pythonRoot,
    };
  })();

  return runtimePromise;
}
