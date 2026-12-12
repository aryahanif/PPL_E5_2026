import fs from "node:fs";
import path from "node:path";

const targetArg = process.argv[2] || "bukti/minggu-10/dry-run";
const SENSITIVE_KEY_REGEX =
    /(password|token|secret|api[-_]?key|authorization|cookie)/i;
const JWT_REGEX = /eyJ[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+/g;

function maskString(str) {
    if (typeof str !== "string") return str;
    return str
        .replace(JWT_REGEX, "<REDACTED_JWT>")
        .replace(
            /"(password|token|access_token|refresh_token|secret)"\s*:\s*"[^"]*"/gi,
            '"$1":"<REDACTED>"',
        )
        .replace(/Password123!/g, "<REDACTED>");
}

function sanitizeFile(filePath) {
    const report = JSON.parse(fs.readFileSync(filePath, "utf8"));

    // 1. Samarkan variabel environment di dalam laporan
    if (report.environment && Array.isArray(report.environment.values)) {
        report.environment.values.forEach((item) => {
            if (SENSITIVE_KEY_REGEX.test(item.key) && item.value) {
                item.value = "<REDACTED>";
            }
        });
    }

    // 2. Samarkan header, request body, dan response stream (byte array)
    if (report.run && Array.isArray(report.run.executions)) {
        report.run.executions.forEach((exec) => {
            for (const side of ["request", "response"]) {
                if (exec[side] && Array.isArray(exec[side].header)) {
                    exec[side].header.forEach((h) => {
                        if (SENSITIVE_KEY_REGEX.test(h.key) && h.value) {
                            h.value =
                                h.key.toLowerCase() === "authorization"
                                    ? "Bearer <REDACTED>"
                                    : "<REDACTED>";
                        }
                    });
                }
            }

            if (
                exec.request?.body &&
                typeof exec.request.body.raw === "string"
            ) {
                exec.request.body.raw = maskString(exec.request.body.raw);
            }

            if (
                exec.response?.stream &&
                Array.isArray(exec.response.stream.data)
            ) {
                const decoded = Buffer.from(exec.response.stream.data).toString(
                    "utf8",
                );
                const sanitized = maskString(decoded);
                exec.response.stream.data = Array.from(
                    Buffer.from(sanitized, "utf8"),
                );
            }
        });
    }

    // 3. Sapuan akhir untuk sisa token atau password
    const finalJson = maskString(JSON.stringify(report, null, 2));
    fs.writeFileSync(filePath, finalJson, "utf8");
    console.log(`Selesai disamarkan: ${filePath}`);
}

const stat = fs.statSync(targetArg);
if (stat.isDirectory()) {
    const files = fs
        .readdirSync(targetArg)
        .filter((f) => f.endsWith(".json") && f !== "env-lokal.json");

    files.forEach((file) => sanitizeFile(path.join(targetArg, file)));
} else {
    sanitizeFile(targetArg);
}
