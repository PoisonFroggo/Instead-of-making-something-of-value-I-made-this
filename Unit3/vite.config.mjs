import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import fs from "node:fs";

// Where Apache serves the PHP backend
const PHP_BASE = 'http://localhost/School/Instead-of-making-something-of-value-I-made-this';

export default defineConfig({
    plugins: [react()],
    server: {
        host: '0.0.0.0',
        port: 5173,
        https: {
        key: fs.readFileSync("./certs/localhost-key.pem"),
        cert: fs.readFileSync("./certs/localhost-cert.pem")
        },
        // Forward PHP controller requests to Apache so the React page can call them
        // same-origin (the browser sends the localhost cookies along with them).
        proxy: {
            '/Controllers': {
                target: PHP_BASE,
                changeOrigin: true,
            }
        }
    }
});
