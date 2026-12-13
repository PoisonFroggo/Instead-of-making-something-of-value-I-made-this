import express, { type Express, type Request, type Response } from 'express';
import https from 'node:https';
import fs from 'node:fs';

const app: Express = express();
const port = 3000;

// Load SSL certificate and private key
const sslOptions = {
  key: fs.readFileSync('private-key.pem'),
  cert: fs.readFileSync('certificate.pem')
};

// Define route
app.get('/', (req: Request, res: Response) => {
  res.send('Hello World over HTTPS!');
});

// Start HTTPS server
https.createServer(sslOptions, app).listen(port, () => {
  console.log(`HTTPS server listening at https://localhost:${port}`);
});