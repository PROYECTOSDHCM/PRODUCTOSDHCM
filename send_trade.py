#!/usr/bin/env python3
"""
send_trade.py
Simula el envío de trades desde MetaTrader 5 a la API REST de Laravel.
No requiere dependencias externas — solo stdlib de Python 3.9+.

Uso:
    python send_trade.py
"""

import json
import sys
from datetime import date
import urllib.request
import urllib.error

# ── Configuración ─────────────────────────────────────────────────────────────
API_BASE_URL = "http://127.0.0.1:8000/api"
API_KEY      = "b2e7fb6a3a313b90b968f8ecd0f53e72cd78835b932e8a6c81ada616a5d20376"
# ──────────────────────────────────────────────────────────────────────────────


def make_request(method: str, endpoint: str, payload: dict | None = None) -> dict:
    """Envía una petición autenticada y devuelve la respuesta JSON parseada."""
    url  = f"{API_BASE_URL}{endpoint}"
    data = json.dumps(payload).encode("utf-8") if payload else None

    req = urllib.request.Request(
        url,
        data=data,
        method=method,
        headers={
            "X-API-Key":    API_KEY,
            "Content-Type": "application/json",
            "Accept":       "application/json",
        },
    )

    try:
        with urllib.request.urlopen(req) as response:
            body = response.read().decode("utf-8")
            return json.loads(body)
    except urllib.error.HTTPError as exc:
        body = exc.read().decode("utf-8")
        print(f"ERROR HTTP {exc.code} {exc.reason}")
        try:
            print(json.dumps(json.loads(body), indent=2))
        except json.JSONDecodeError:
            print(body)
        sys.exit(1)


def send_trade(trade: dict) -> None:
    """POST un trade a la API."""
    print("Enviando trade a la API...")
    result = make_request("POST", "/trades", trade)
    print("Trade registrado correctamente.")
    print(json.dumps(result, indent=2))


def list_trades(filters: dict | None = None) -> None:
    """GET trades de la API con filtros opcionales."""
    endpoint = "/trades"
    if filters:
        params   = "&".join(f"{k}={v}" for k, v in filters.items())
        endpoint = f"{endpoint}?{params}"

    print(f"Consultando {endpoint} ...")
    result = make_request("GET", endpoint)

    trades = result.get("data", [])
    meta   = result.get("meta", {})

    print(f"Total: {meta.get('total', '?')}  |  "
          f"Página {meta.get('current_page', '?')} de {meta.get('last_page', '?')}")
    print("-" * 65)

    for t in trades:
        status = "ABIERTO" if t.get("exit_price") is None else "CERRADO"
        pl     = t.get("profit_loss") or "N/A"
        print(f"  [{t['id']:>4}]  {t['currency_pair']:<8}  "
              f"{t['type'].upper():<4}  "
              f"entrada={t['entry_price']}  "
              f"P/L={pl}  "
              f"[{status}]  {t['traded_at']}")


if __name__ == "__main__":
    # ── Ejemplo 1: envío de trade abierto (sin exit_price ni profit_loss) ─────
    trade_abierto = {
        "currency_pair": "EURUSD",
        "type":          "buy",
        "entry_price":   1.08542,
        "exit_price":    None,      # None → null JSON → trade abierto
        "lots":          0.10,
        "profit_loss":   None,
        "traded_at":     str(date.today()),
    }
    send_trade(trade_abierto)
    print()

    # ── Ejemplo 2: envío de trade cerrado con P/L ─────────────────────────────
    trade_cerrado = {
        "currency_pair": "GBPUSD",
        "type":          "sell",
        "entry_price":   1.27345,
        "exit_price":    1.26890,
        "lots":          0.20,
        "profit_loss":   91.00,
        "traded_at":     str(date.today()),
    }
    send_trade(trade_cerrado)
    print()

    # ── Ejemplo 3: listar todos los trades ────────────────────────────────────
    list_trades()
    print()

    # ── Ejemplo 4: filtrar solo trades buy abiertos ───────────────────────────
    list_trades(filters={"type": "buy", "status": "open"})
