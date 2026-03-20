from fastapi import FastAPI, HTTPException
from pydantic import BaseModel
from typing import List, Dict, Any
from zk import ZK
import traceback

app = FastAPI(title="ZKBridge (pyzk)")

class ZKRequest(BaseModel):
    ip: str
    port: int = 4370
    password: int = 0
    timeout: int = 60
    force_udp: bool = True

@app.get("/ping")
def ping():
    return {"ok": True}

def _connect(req: ZKRequest):
    zk = ZK(
        req.ip,
        port=req.port,
        timeout=req.timeout,
        password=req.password,
        force_udp=req.force_udp,
    )
    return zk.connect()

@app.post("/device-info")
def device_info(req: ZKRequest):
    conn = None
    try:
        conn = _connect(req)
        return {
            "platform": conn.get_platform(),
            "firmware": conn.get_firmware_version(),
            "serial": conn.get_serialnumber(),
            "device_name": conn.get_device_name(),
        }
    except Exception as e:
        detail = f"{type(e).__name__}: {str(e)}\n{traceback.format_exc(limit=6)}"
        raise HTTPException(status_code=500, detail=detail)
    finally:
        try:
            if conn:
                conn.disconnect()
        except Exception:
            pass

@app.post("/attendance")
def attendance(req: ZKRequest):
    conn = None
    try:
        conn = _connect(req)

        # optional: stop punches while reading logs
        try:
            conn.disable_device()
        except Exception:
            pass

        logs = conn.get_attendance() or []

        out: List[Dict[str, Any]] = []
        for log in logs:
            ts = getattr(log, "timestamp", None)
            uid = str(getattr(log, "user_id", "")).strip()
            if not uid or not ts:
                continue
            out.append({
                "uid": uid,
                "time": ts.strftime("%Y-%m-%d %H:%M:%S"),
            })

        return {"count": len(out), "logs": out}

    except Exception as e:
        detail = f"{type(e).__name__}: {str(e)}\n{traceback.format_exc(limit=6)}"
        raise HTTPException(status_code=500, detail=detail)

    finally:
        try:
            if conn:
                try:
                    conn.enable_device()
                except Exception:
                    pass
                conn.disconnect()
        except Exception:
            pass