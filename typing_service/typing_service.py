import uuid
import threading
import time
import requests
from flask import Flask, request, jsonify

app = Flask(__name__)

# Green-API credentials for mebel-alatau.kz
INSTANCE_ID  = "7107627932"
API_TOKEN    = "4fc0c36d51c343bda9143d43d89b74f831405442160c4022af"
HOST_PREFIX  = "7107"

TYPING_INTERVAL  = 6      # send sendTyping every 6 seconds
TYPING_TIME_MS   = 7000   # typingTime param for Green-API (7 sec)
AUTO_STOP_SEC    = 240    # auto-stop after 4 minutes

GREENAPI_URL = (
    f"https://{HOST_PREFIX}.api.greenapi.com"
    f"/waInstance{INSTANCE_ID}/sendTyping/{API_TOKEN}"
)

sessions = {}   # session_id -> {"stop_event": Event, "thread": Thread}
sessions_lock = threading.Lock()


def typing_loop(chat_id: str, stop_event: threading.Event, session_id: str):
    deadline = time.time() + AUTO_STOP_SEC
    while not stop_event.is_set() and time.time() < deadline:
        try:
            requests.post(
                GREENAPI_URL,
                json={"chatId": chat_id, "typingType": "recording", "typingTime": TYPING_TIME_MS},
                timeout=5,
            )
        except Exception:
            pass
        stop_event.wait(timeout=TYPING_INTERVAL)

    with sessions_lock:
        sessions.pop(session_id, None)


@app.route("/api/start-typing", methods=["POST"])
def start_typing():
    data = request.get_json(silent=True) or {}
    chat_id = data.get("chatId") or data.get("chat_id", "")
    if not chat_id:
        return jsonify({"ok": False, "error": "chatId required"}), 400

    session_id = str(uuid.uuid4())
    stop_event = threading.Event()
    t = threading.Thread(target=typing_loop, args=(chat_id, stop_event, session_id), daemon=True)

    with sessions_lock:
        sessions[session_id] = {"stop_event": stop_event, "thread": t, "chat_id": chat_id}

    t.start()
    return jsonify({"ok": True, "session_id": session_id})


@app.route("/api/stop-typing", methods=["POST"])
def stop_typing():
    data = request.get_json(silent=True) or {}
    session_id = data.get("session_id", "")

    with sessions_lock:
        session = sessions.get(session_id)

    if not session:
        return jsonify({"ok": False, "error": "session not found"}), 404

    session["stop_event"].set()
    return jsonify({"ok": True})


@app.route("/api/status", methods=["GET"])
def status():
    with sessions_lock:
        active = [
            {"session_id": sid, "chat_id": s["chat_id"]}
            for sid, s in sessions.items()
        ]
    return jsonify({"ok": True, "active_sessions": len(active), "sessions": active})


if __name__ == "__main__":
    app.run(host="0.0.0.0", port=5001, debug=False)
