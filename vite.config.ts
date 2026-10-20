import path from "path";
import { fileURLToPath } from "url";
import tailwindcss from "@tailwindcss/vite";
import react from "@vitejs/plugin-react";
import { defineConfig } from "vite";
import { viteSingleFile } from "vite-plugin-singlefile";

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

function localEnquiriesApiPlugin() {
  return {
    name: "local-enquiries-api",
    configureServer(server: any) {
      server.middlewares.use((req: any, res: any, next: any) => {
        if (req.url === "/api/enquiries" && req.method === "POST") {
          let rawData = "";
          req.on("data", (chunk: any) => {
            rawData += chunk;
          });
          req.on("end", async () => {
            try {
              const { handleEnquirySubmission } = await server.ssrLoadModule("./src/server/enquiryDelivery.ts");
              const parsed = JSON.parse(rawData);
              const ip = req.headers["x-forwarded-for"] || req.socket?.remoteAddress || "127.0.0.1";
              const result = await handleEnquirySubmission(parsed, String(ip), process.env);
              res.statusCode = result.status;
              res.setHeader("Content-Type", "application/json");
              res.end(JSON.stringify(result.body));
            } catch {
              res.statusCode = 400;
              res.setHeader("Content-Type", "application/json");
              res.end(JSON.stringify({ success: false, message: "Malformed JSON payload" }));
            }
          });
          return;
        }
        next();
      });
    },
  };
}

// https://vite.dev/config/
export default defineConfig({
  plugins: [react(), tailwindcss(), viteSingleFile(), localEnquiriesApiPlugin()],
  resolve: {
    alias: {
      "@": path.resolve(__dirname, "src"),
    },
  },
});
