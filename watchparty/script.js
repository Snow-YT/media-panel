let player;
let playerReady = false;
let ws;
let videoId = null;

// -----------------------
// YouTube API
// -----------------------
function onYouTubeIframeAPIReady() {
  player = new YT.Player("player", {
    height: "480",
    width: "854",
    videoId: "",
    events: {
      onReady: () => {
        playerReady = true;
        document.getElementById("loadBtn").disabled = false;
        console.log("✅ YouTube Player bereit");
      },
      onStateChange: onPlayerStateChange
    },
  });
}

// Video-ID aus YouTube-Link extrahieren
function extractVideoId(url) {
  const match = url.match(/(?:v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/);
  return match ? match[1] : null;
}

// -----------------------
// WebSocket-Verbindung
// -----------------------
// IP deines PCs im LAN anpassen
ws = new WebSocket("ws://192.168.0.23:8280");

ws.onopen = () => console.log("✅ Verbunden mit WebSocket");
ws.onerror = (err) => console.error("❌ WebSocket-Fehler:", err);

ws.onmessage = (msg) => {
  const data = JSON.parse(msg.data);

  if (!playerReady || !player) return; // Player muss bereit sein

  switch (data.type) {
    case "load":
      if (data.videoId !== videoId) {
        videoId = data.videoId;
        player.loadVideoById(videoId);
      }
      break;
    case "play":
      player.playVideo();
      break;
    case "pause":
      player.pauseVideo();
      break;
    case "seek":
      player.seekTo(data.time, true);
      break;
  }
};

// -----------------------
// Button: Video laden
// -----------------------
const loadBtn = document.getElementById("loadBtn");
const urlInput = document.getElementById("urlInput");

// Button initial deaktivieren
loadBtn.disabled = true;

loadBtn.addEventListener("click", () => {
  const url = urlInput.value.trim();
  const id = extractVideoId(url);

  if (!id) return alert("Ungültiger YouTube-Link!");
  if (!playerReady || !player) return alert("Player ist noch nicht bereit. Bitte warten...");

  videoId = id;
  player.loadVideoById(videoId);

  if (ws.readyState === WebSocket.OPEN) {
    ws.send(JSON.stringify({ type: "load", videoId }));
  }
});

// -----------------------
// YouTube Events senden
// -----------------------
function onPlayerStateChange(event) {
  if (!playerReady || !player) return;

  if (event.data === YT.PlayerState.PLAYING) {
    if (ws.readyState === WebSocket.OPEN) ws.send(JSON.stringify({ type: "play" }));
  } else if (event.data === YT.PlayerState.PAUSED) {
    if (ws.readyState === WebSocket.OPEN) ws.send(JSON.stringify({ type: "pause" }));
  }
}

// -----------------------
// Zeit synchronisieren (optional)
// -----------------------
setInterval(() => {
  if (playerReady && player && player.getPlayerState() === YT.PlayerState.PLAYING) {
    if (ws.readyState === WebSocket.OPEN) {
      ws.send(JSON.stringify({ type: "seek", time: player.getCurrentTime() }));
    }
  }
}, 5000);
