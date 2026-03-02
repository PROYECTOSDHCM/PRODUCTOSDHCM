# Trading API — Documentación

Base URL (desarrollo): `http://127.0.0.1:8000/api`

---

## Autenticación

Todos los endpoints requieren una API key en la cabecera HTTP:

```
X-API-Key: tu-clave-de-64-caracteres
```

### Generar una clave

```bash
php artisan make:apikey usuario@ejemplo.com --name="MetaTrader5-Live"
```

La clave se muestra una sola vez en la consola. Guárdala en un lugar seguro.

### Alcance según rol de usuario

| Rol del usuario de la clave | Trades visibles             |
|-----------------------------|-----------------------------|
| `admin`                     | Todos los trades            |
| `trader`                    | Solo sus propios trades     |

---

## Endpoints

### GET /api/trades

Lista trades con paginación (15 por página).

**Parámetros de query (todos opcionales)**

| Parámetro | Valores           | Descripción                        |
|-----------|-------------------|------------------------------------|
| `type`    | `buy`, `sell`     | Filtra por dirección del trade     |
| `status`  | `open`, `closed`  | Filtra por estado abierto/cerrado  |
| `page`    | entero            | Número de página (default: 1)      |

**Ejemplo de petición**

```bash
curl -H "X-API-Key: TU_CLAVE" \
     "http://127.0.0.1:8000/api/trades?type=buy&status=open"
```

**Respuesta exitosa — 200 OK**

```json
{
  "data": [
    {
      "id": 1,
      "user_id": 2,
      "currency_pair": "EURUSD",
      "type": "buy",
      "entry_price": "1.08542",
      "exit_price": null,
      "lots": "0.10",
      "profit_loss": null,
      "traded_at": "2026-03-01",
      "created_at": "2026-03-01T10:00:00.000000Z",
      "updated_at": "2026-03-01T10:00:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 3,
    "per_page": 15,
    "total": 42
  },
  "links": {
    "first": "http://127.0.0.1:8000/api/trades?page=1",
    "last":  "http://127.0.0.1:8000/api/trades?page=3",
    "prev":  null,
    "next":  "http://127.0.0.1:8000/api/trades?page=2"
  }
}
```

---

### POST /api/trades

Crea un nuevo trade.

**Cabeceras requeridas**

```
X-API-Key: TU_CLAVE
Content-Type: application/json
Accept: application/json
```

**Cuerpo de la petición (JSON)**

| Campo           | Tipo    | Requerido | Restricciones                       |
|-----------------|---------|-----------|-------------------------------------|
| `currency_pair` | string  | Sí        | máx. 10 chars (ej. `"EURUSD"`)     |
| `type`          | string  | Sí        | `"buy"` o `"sell"`                  |
| `entry_price`   | numeric | Sí        | min 0                               |
| `exit_price`    | numeric | No        | min 0; `null` = trade abierto       |
| `lots`          | numeric | Sí        | min 0.01                            |
| `profit_loss`   | numeric | No        | puede ser negativo; `null` permitido|
| `traded_at`     | string  | Sí        | formato fecha (ej. `"2026-03-01"`)  |

**Ejemplo de petición**

```bash
curl -X POST \
     -H "X-API-Key: TU_CLAVE" \
     -H "Content-Type: application/json" \
     -H "Accept: application/json" \
     -d '{
       "currency_pair": "EURUSD",
       "type": "buy",
       "entry_price": 1.08542,
       "exit_price": null,
       "lots": 0.10,
       "profit_loss": null,
       "traded_at": "2026-03-01"
     }' \
     http://127.0.0.1:8000/api/trades
```

**Respuesta exitosa — 201 Created**

```json
{
  "message": "Trade created successfully.",
  "data": {
    "id": 43,
    "user_id": 2,
    "currency_pair": "EURUSD",
    "type": "buy",
    "entry_price": "1.08542",
    "exit_price": null,
    "lots": "0.10",
    "profit_loss": null,
    "traded_at": "2026-03-01",
    "created_at": "2026-03-01T10:05:00.000000Z",
    "updated_at": "2026-03-01T10:05:00.000000Z"
  }
}
```

---

## Respuestas de error

| Código HTTP | Causa                                           |
|-------------|-------------------------------------------------|
| 401         | Cabecera `X-API-Key` ausente o inválida         |
| 422         | El cuerpo de la petición no pasa la validación  |
| 429         | Límite de peticiones excedido (60 req/minuto)   |
| 500         | Error interno del servidor                      |

**Error 401 — clave ausente**
```json
{ "error": "API key missing. Provide the X-API-Key header." }
```

**Error 401 — clave inválida**
```json
{ "error": "Invalid API key." }
```

**Error 422 — validación fallida**
```json
{
  "message": "The currency pair field is required.",
  "errors": {
    "currency_pair": ["The currency pair field is required."]
  }
}
```

---

## Script de prueba (Python)

El archivo `send_trade.py` en la raíz del proyecto simula el envío desde MetaTrader 5:

1. Abre `send_trade.py`
2. Sustituye `PEGA_AQUI_TU_CLAVE_DE_64_CARACTERES` por tu API key
3. Ejecuta:

```bash
python send_trade.py
```

El script envía dos trades de ejemplo (uno abierto, uno cerrado) y luego lista todos los trades con filtros.

---

## Flujo completo desde cero

```bash
# 1. Generar una API key para el trader
php artisan make:apikey trader@trading.com --name="MT5-Test"

# 2. (Copiar la clave mostrada en pantalla)

# 3. Verificar que las rutas existen
php artisan route:list --path=api

# 4. Probar GET
curl -H "X-API-Key: TU_CLAVE" http://127.0.0.1:8000/api/trades

# 5. Probar POST
curl -X POST \
     -H "X-API-Key: TU_CLAVE" \
     -H "Content-Type: application/json" \
     -H "Accept: application/json" \
     -d '{"currency_pair":"EURUSD","type":"buy","entry_price":1.085,"lots":0.1,"traded_at":"2026-03-01"}' \
     http://127.0.0.1:8000/api/trades

# 6. Ejecutar el script Python
python send_trade.py
```
