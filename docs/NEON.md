# Neon

Proyecto `old-cherry-47129980` (Carpintería), branch `production`, región `aws-us-east-2`.
Provisionado con `npx neon@latest deploy` desde `neon.ts`.

## Servicios y estado real

| Servicio | Estado | Evidencia / límite |
|---|---|---|
| **Postgres** | ✅ En uso | `pgsql`, 31 tablas; auth, guardado, versiones y PDF probados en producción |
| **Functions** | ✅ Desplegada | `hello` responde `200 Hello from Neon Functions` |
| **Auth** | ⚠️ Solo diagnóstico | JWKS responde `200` con 1 llave; **no** está integrado al auth PHP |
| **AI Gateway** | ❌ Completions bloqueadas | `/v1/models` responde `200` con 70 modelos, pero `/v1/chat/completions` da `403 paid_plan_required` |
| **Realtime** | ⚠️ Solo reachable | `NEON_REALTIME_URL` responde `400` a HTTP; no hay cliente WebSocket ni feature en la app |

## Variables (en `.env`, nunca en git)

```
DATABASE_URL, DATABASE_URL_UNPOOLED
NEON_BRANCH, NEON_BRANCH_ID
NEON_AUTH_BASE_URL, NEON_AUTH_JWKS_URL
NEON_FUNCTION_HOST_SUFFIX
NEON_AI_GATEWAY_BASE_URL, NEON_AI_GATEWAY_TOKEN
NEON_REALTIME_URL, NEON_REALTIME_SECRET
```

`neon deploy` las escribe en `.env.local`; para producción se copian a `.env.produccion` y el deploy las sube como `.env`.

## Diagnóstico

```bash
curl https://ample-lightsalmon-jay-80.hostingersite.com/api/v1/neon/estado
```

Devuelve `postgres`, `functions`, `auth`, `ai_gateway` y `realtime` sin exponer tokens. `ai_gateway.ok` es `false` mientras el plan no habilite completions.

## Lo que falta

1. **AI Gateway**: comprar créditos/habilitar el servicio en Billing. Después se puede agregar el asistente (endpoint PHP + UI) usando `NEON_AI_GATEWAY_BASE_URL` y `NEON_AI_GATEWAY_TOKEN`.
2. **Auth**: decidir entre mantener el auth PHP actual (recomendado) o construir una capa Node/Next con Managed Better Auth.
3. **Realtime**: no hay feature de tiempo real; si se quiere colaboración en vivo, hace falta cliente JS y una tabla/trigger.
4. **Functions**: hoy solo `hello`; sirve como sidecar HTTP, no para ejecutar el motor PHP.

## Comandos

```bash
npx neon@latest login
npx neon@latest deploy -y          # aplica neon.ts y jala .env.local
npx neon@latest checkout dev --create
```
