import { ensureRuntime } from "../src/runtime.js";

const runtime = await ensureRuntime();
console.log(JSON.stringify(runtime, null, 2));
