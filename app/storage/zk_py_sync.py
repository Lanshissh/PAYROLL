import json
import sys
import traceback
from zk import ZK


def fail(step: str, exc: Exception, extra: dict | None = None, code: int = 1):
    payload = {
        "error": f"{type(exc).__name__}: {str(exc)}",
        "step": step,
        "trace": traceback.format_exc(limit=6),
    }
    if extra:
        payload.update(extra)
    print(json.dumps(payload))
    return code


def normalize_logs(logs):
    out = []
    for log in logs or []:
        ts = getattr(log, "timestamp", None)
        uid = str(getattr(log, "user_id", "")).strip()
        if not uid or not ts:
            continue
        out.append({
            "uid": uid,
            "time": ts.strftime("%Y-%m-%d %H:%M:%S"),
        })
    return out


def run_read(ip: str, port: int, password: int, timeout: int, try_time: bool, try_disable: bool):
    conn = None
    steps = []

    try:
        steps.append("zk_init")
        zk = ZK(
            ip,
            port=port,
            timeout=timeout,
            password=password,
            force_udp=True,
        )

        steps.append("connect")
        conn = zk.connect()

        device_time = None

        if try_time:
            try:
                steps.append("get_time")
                dt = conn.get_time()
                if dt:
                    device_time = dt.strftime("%Y-%m-%d %H:%M:%S")
            except Exception:
                steps.append("get_time_failed_ignored")

        if try_disable:
            try:
                steps.append("disable_device")
                conn.disable_device()
            except Exception:
                steps.append("disable_device_failed_ignored")

        steps.append("get_attendance")
        logs = conn.get_attendance() or []

        steps.append("normalize_logs")
        out = normalize_logs(logs)

        return {
            "ok": True,
            "device_time": device_time,
            "count": len(out),
            "logs": out,
            "steps": steps,
        }

    finally:
        try:
            if conn:
                try:
                    steps.append("enable_device")
                    conn.enable_device()
                except Exception:
                    steps.append("enable_device_failed_ignored")
                try:
                    steps.append("disconnect")
                    conn.disconnect()
                except Exception:
                    steps.append("disconnect_failed_ignored")
        except Exception:
            pass


def main():
    if len(sys.argv) < 5:
        print(json.dumps({"error": "Usage: zk_py_sync.py <ip> <port> <password> <timeout>"}))
        return 1

    ip = sys.argv[1]
    port = int(sys.argv[2])
    password = int(sys.argv[3])
    timeout = int(sys.argv[4])

    # Attempt 1: try reading device time and disabling device before attendance read
    try:
        result = run_read(
            ip=ip,
            port=port,
            password=password,
            timeout=timeout,
            try_time=True,
            try_disable=True,
        )
        print(json.dumps({
            "error": None,
            "device_time": result["device_time"],
            "count": result["count"],
            "logs": result["logs"],
            "steps": result["steps"],
            "mode": "time+disable+attendance",
        }))
        return 0
    except Exception as e1:
        first_error = {
            "attempt_1_error": f"{type(e1).__name__}: {str(e1)}",
            "attempt_1_trace": traceback.format_exc(limit=6),
            "attempt_1_mode": "time+disable+attendance",
        }

    # Attempt 2: connect and read attendance only, no get_time, no disable_device
    try:
        result = run_read(
            ip=ip,
            port=port,
            password=password,
            timeout=timeout,
            try_time=False,
            try_disable=False,
        )
        print(json.dumps({
            "error": None,
            "device_time": result["device_time"],
            "count": result["count"],
            "logs": result["logs"],
            "steps": result["steps"],
            "mode": "attendance_only",
            **first_error,
        }))
        return 0
    except Exception as e2:
        return fail(
            step="attendance_only",
            exc=e2,
            extra={
                "ip": ip,
                "port": port,
                "mode": "attendance_only",
                **first_error,
            },
        )


if __name__ == "__main__":
    raise SystemExit(main())