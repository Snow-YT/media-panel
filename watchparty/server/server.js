// server.js
const WebSocket = require("ws");

// WebSocket-Server erstellen
const wss = new WebSocket.Server({ port: 8280 });

// aktuelle Watchparty-Infos speichern
let currentVideo = null;
let currentTime = 0;
let isPlaying = false;

// Verbindungen behandeln
wss.on("connection", (ws) => {
  console.log("🔗 Neuer Client verbunden");

  // neuen Client über aktuellen Status informieren
  if (currentVideo) {
    ws.send(JSON.stringify({ type: "load", videoId: currentVideo }));
    ws.send(JSON.stringify({ type: isPlaying ? "play" : "pause" }));
    ws.send(JSON.stringify({ type: "seek", time: currentTime }));
  }

  ws.on("message", (message) => {
    const data = JSON.parse(message);

    // aktuellen Status aktualisieren
    if (data.type === "load") currentVideo = data.videoId;
    if (data.type === "seek") currentTime = data.time;
    if (data.type === "play") isPlaying = true;
    if (data.type === "pause") isPlaying = false;

    // Broadcast an alle anderen Clients
    wss.clients.forEach((client) => {
      if (client !== ws && client.readyState === WebSocket.OPEN) {
        client.send(message);
      }
    });
  });

  ws.on("close", () => console.log("❌ Client getrennt"));
});

console.log("✅ WebSocket-Server läuft auf Port 8280");
