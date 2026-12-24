# Inloggen en tokens

Bron: [Authenticatie_via_oauth authorisation grant](https://github.com/kadaster/klic-win/blob/master/API%20management/Authenticatie_via_oauth%20authorisation%20grant.md)
(commit `819cfef5ca`, 2023-05-19). Scopes: [GIA B2B REST API §3](https://github.com/kadaster/klic-win/blob/master/Aanvragen%20gebiedsinformatie/B2B%20REST%20API/README.md#3-authenticatie-en-Autorisatie)
(commit `cd93e4adc1`, 2025-10-27). Gelezen op 2026-12-24.

De SDK gebruikt het interactieve scenario uit §3.1: de grondroerder logt zelf in
met Mijn Kadaster of eHerkenning. Daar is geen PKIoverheid-certificaat voor nodig.

## Login-URL

`GET https://authorization.kadaster.nl/auth/oauth/v2/authorize` met `response_type=code`,
`client_id`, `redirect_uri` en `scope`.

| Omgeving | Scope |
|---|---|
| Test (ETO) | `klic.eto.b2baanvraag` |
| Productie | `klic.b2baanvraag` |

De documentatie en het officiële voorbeeldprogramma zetten ook `client_secret` in deze
URL. De SDK laat hem weg, want een URL belandt in browsergeschiedenis en logs.
`authorizeUrl($state, includeClientSecret: true)` zet hem er wel in.

De redirect komt terug met `code`. Die is 30 seconden geldig.

## Tokens

`POST https://authorization.kadaster.nl/auth/oauth/v2/token`, body `application/x-www-form-urlencoded`:

- Code: `client_id`, `client_secret`, `grant_type=authorization_code`, `code`, `redirect_uri`.
- Verversen: `client_id`, `client_secret`, `grant_type=refresh_token`, `refresh_token`.

Antwoord: `access_token`, `token_type`, `expires_in` (3600), `refresh_token`, `scope`.
Verversen geeft ook een nieuw `refresh_token`.

Het voorbeeldprogramma stuurt bij verversen ook `scope` mee, de documentatie niet. De
SDK volgt de documentatie.

## Fouten

Vorm: `{ "error": "...", "error_description": "..." }`. Een onbekende scope geeft HTTP 400
`invalid_scope` ([release 2 juli 2019](https://github.com/kadaster/klic-win/blob/master/KLIC%20-%20Geplande%20werkzaamheden.md)).
Wat het token-endpoint geeft bij een geweigerd refresh-token staat er niet bij, zie
[ongedocumenteerd.md](ongedocumenteerd.md).
