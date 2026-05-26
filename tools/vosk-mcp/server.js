import { McpServer } from "@modelcontextprotocol/sdk/server/mcp.js";
import { StdioServerTransport } from "@modelcontextprotocol/sdk/server/stdio.js";
import { z } from "zod";
import { ensureModel, listInstalledModels } from "./src/models.js";
import { transcribeAudioFile } from "./src/transcribe.js";

const server = new McpServer({
  name: "vosk-local",
  version: "0.1.0",
});

server.tool(
  "transcribe_audio",
  "Transcribe un archivo de audio o video local de forma offline con Vosk. Usa esta herramienta cuando necesites convertir voz a texto sin depender de APIs externas.",
  {
    filePath: z
      .string()
      .min(1)
      .describe("Ruta local absoluta o relativa del archivo de audio o video."),
    lang: z
      .string()
      .default("es")
      .describe("Codigo de idioma Vosk. Ejemplos: es, en-us."),
    includeWords: z
      .boolean()
      .default(true)
      .describe("Si es true, incluye marcas de tiempo por palabra."),
  },
  async ({ filePath, lang, includeWords }) => {
    const result = await transcribeAudioFile({ filePath, lang, includeWords });
    return {
      content: [
        {
          type: "text",
          text: JSON.stringify(result, null, 2),
        },
      ],
      structuredContent: result,
    };
  },
);

server.tool(
  "ensure_vosk_model",
  "Descarga y prepara un modelo pequeno de Vosk para un idioma concreto si aun no esta instalado.",
  {
    lang: z
      .string()
      .default("es")
      .describe("Codigo de idioma Vosk. Ejemplos: es, en-us."),
  },
  async ({ lang }) => {
    const result = await ensureModel({ lang, type: "small" });
    const payload = {
      lang,
      model: result.model.name,
      modelPath: result.modelPath,
      downloaded: result.downloaded,
    };

    return {
      content: [
        {
          type: "text",
          text: JSON.stringify(payload, null, 2),
        },
      ],
      structuredContent: payload,
    };
  },
);

server.tool(
  "list_vosk_models",
  "Lista los modelos Vosk instalados localmente dentro de esta integracion.",
  {},
  async () => {
    const installed = await listInstalledModels();
    return {
      content: [
        {
          type: "text",
          text: JSON.stringify(installed, null, 2),
        },
      ],
      structuredContent: {
        models: installed,
      },
    };
  },
);

const transport = new StdioServerTransport();
await server.connect(transport);
