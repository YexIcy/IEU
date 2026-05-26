# Vosk MCP local

Puente MCP local para usar `vosk` offline desde herramientas compatibles como Codex y OpenCode.

## Scripts

```bash
npm install
npm run bootstrap
npm run download:model:es
npm start
```

`bootstrap` descarga un Python portable local y le instala `vosk`.

## CLI de prueba

```bash
npm run transcribe -- ..\\vosk-api\\python\\example\\test.wav en-us
```

## Integracion lista

- `opencode.json` ya quedo corregido al formato actual y registra `vosk-local`.
- Codex ya quedo registrado globalmente con `codex mcp add vosk-local`.
- El modelo por defecto preparado es `es`, pero puedes pedir `en-us` u otro idioma soportado.

## Herramientas MCP

- `transcribe_audio`
- `ensure_vosk_model`
- `list_vosk_models`

## Ejemplos de uso

Pidele a Codex u OpenCode algo como:

```text
Usa la herramienta vosk-local para transcribir storage/audio/clase1.mp3 en espanol.
```

o bien:

```text
Primero asegure el modelo en-us y luego transcribe samples/test.wav.
```
