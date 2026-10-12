# laravel-asaas

The words this package uses for the Asaas API inside a Laravel application. Asaas's own objects (customer, payment, subscription) keep Asaas's names and are not redefined here.

## Language

### Asaas objects

**Payment**:
Asaas's word for a charge (cobrança): one amount, one due date, one customer, settled by boleto, Pix or card. Kept as Asaas uses it, even where English would say charge.
_Avoid_: charge, invoice, bill, billing (Asaas uses `billingType` only for the means of payment)

**Subscription**:
Asaas's recurring charge (assinatura): a template that generates one payment per cycle for a customer, until an end date, a number of payments, or removal.
_Avoid_: plan (that is the application's product), recurrence, membership

**Bill**:
A boleto the account pays out of its own balance (Pague Contas), found by its digitable line; the opposite direction from a payment. `Data\Bill`, `Asaas::bills()`.
_Avoid_: bill payment (the object, not the act), payable, boleto (which also names a payment's means)

**Sandbox action**:
A thing only the sandbox can do, standing in for a customer or a bank: confirming a payment, making one overdue. `Asaas::sandbox()`, refused to a production key.
_Avoid_: test helper, mock

### Access

**Client**:
The entry point, `AsaasClient`, behind the `Asaas` facade. Hands out one resource per API section and new clients for other keys.
_Avoid_: SDK, gateway, service

**Connection**:
One API key against one environment, plus the HTTP settings every request from it shares. Resources send through it and never see the HTTP client.
_Avoid_: transport, adapter, http

**Environment**:
`Production` or `Sandbox`. Asaas issues a key per environment, with the environment in its prefix, and rejects a key used against the other one.
_Avoid_: mode, stage, homolog (Asaas's own word for sandbox, kept only in the `$aact_hmlg_` prefix)

**Account**:
A key the client can switch to: the default one from config, one passed to `withApiKey()`, or a named one reached with `for()`. Named accounts come through the `AccountResolver` contract: `asaas.accounts` by default, or a database or anything else through the class the application names in `asaas.account_resolver`; each is an `Account` with a key, an optional environment and an optional webhook token. An Asaas subaccount is an account here once its key is known.
_Avoid_: tenant (that is the application's word), connection (see above)

**Account label**:
The name an account goes by in `AccountResolver`, and so in a webhook URL, `/asaas/webhook/{account}`: the endpoint turns it into the secret to expect and `WebhookEvent::$account` carries it to listeners. Distinct from `accountId`, Asaas's own id, which no call lets a key look up for itself.
_Avoid_: tenant id, slug (the application may use one, the package does not know)

### Calls

**Resource**:
A class carrying one section of the API, named as the API names it: `Customers` for `/customers`. Methods map one to one onto endpoints.
_Avoid_: repository, service, endpoint (that is the URL)

**Request object**:
What a resource method takes for a body or a query string: `CreateCustomer`, `UpdateCustomer`, `CustomerFilters`. A field left `Optional` is not sent.
_Avoid_: DTO, payload (that is the array it becomes), params

**Response object**:
What a resource method returns, built from Asaas's JSON: `Customer`. A field Asaas left out is null.
_Avoid_: model (that is Eloquent's word), entity, resource

**Document**:
A CPF or CNPJ, as the `Cpf` and `Cnpj` value objects of `singraworks/br-fields`. Asaas keeps both in one `cpfCnpj` field; `Support\Document` tells them apart and carries them on and off the wire. An instance is proof the number checks out.
_Avoid_: tax id, taxpayer number, cpf/cnpj as a string

**Page**:
One page of a list, with Asaas's envelope: items, `totalCount`, `hasMore`, `limit`, `offset`. `list()` returns one; `cursor()` walks them all lazily.
_Avoid_: paginator, collection (that is the LazyCollection the cursor returns)

### Webhooks

**Webhook**:
A configuration Asaas holds: a URL, a secret, and the event types it posts there. `Asaas::webhooks()` manages them.
_Avoid_: hook, subscription (that is a billing object), listener (that is the application's code)

**Webhook event**:
One delivery to the endpoint: Asaas's event id, an event type, when it happened, and the resource it is about, kept raw and mapped on request. `Webhooks\WebhookEvent`.
_Avoid_: notification, message, Laravel event (see below)

**Event type**:
The name Asaas gives to what happened, `PAYMENT_RECEIVED` and the rest, as the `EventType` enum. A type the package does not know arrives as null with the raw name beside it.
_Avoid_: event (alone, which is ambiguous here), kind, action

**`WebhookReceived`**:
The one Laravel event dispatched for each webhook event, from a queued job once the event is stored. Listeners branch on its type.
_Avoid_: one Laravel event class per Asaas event type

**Received webhook**:
A webhook event as stored by the endpoint before it answers Asaas, one per event id, with how far its handling got: pending, processing, processed or failed. `Models\ReceivedWebhook`.
_Avoid_: webhook log, webhook call

**Rejection**:
Why the endpoint refused a delivery: an unknown account, a missing or wrong token, or a malformed body. `Enums\WebhookRejection`, dispatched with `WebhookRejected`; nothing of the delivery is stored.
_Avoid_: failure (that is a request to Asaas going wrong)

**Webhook issue**:
Something on Asaas's side that keeps a webhook from delivering: not registered, disabled, interrupted, penalized, or without an auth token. `asaas:webhook:check` finds them and dispatches `WebhookUnhealthy`.
_Avoid_: webhook error, webhook status

### Failure

**Request failed**:
Asaas answered with a failure status. One exception per documented status, all under `RequestFailed`, all carrying the response.
_Avoid_: API error (see below), HTTP exception

**API error**:
One `code` and `description` pair from the `errors` list Asaas sends with a 400. A `ValidationFailed` carries several.
_Avoid_: validation error (Laravel's validator has that word), message
