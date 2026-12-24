# Wat het Kadaster niet documenteert

Stand 2026-12-24. Meet deze punten in de testomgeving en pas dan de SDK of deze lijst aan.

| Punt | Wat de SDK nu doet |
|---|---|
| Hoe lang een `refresh_token` geldig blijft, en of die termijn bij elke verversing opnieuw begint | Niets aangenomen. `forceRefresh()` maakt periodiek verversen mogelijk. |
| Welke fout een geweigerd `refresh_token` geeft | `requiresReconsent` is alleen `true` bij `invalid_grant` (RFC 6749 §5.2). Het Kadaster wijkt elders af van de RFC, dus controleer ook `status` en `error`. |
| Of verversen vóór het verlopen mag | Ververst 300 seconden vooraf. |
| Of het oude `refresh_token` na een verversing nog werkt | Gaat uit van niet: één verversing tegelijk per koppeling. |
| Of een `invalid_grant` door de klant komt of door een eigen mislukte opslag | De SDK ziet het verschil niet. Mislukt `TokenStore::put()` na een verversing, dan is het nieuwe token verloren en kan de volgende verversing `invalid_grant` geven. Log zo'n mislukking in de host. |
| Of een verversing altijd een nieuw `refresh_token` geeft | Zonder nieuw token blijft het oude bewaard. |
| Of inloggen werkt zonder `client_secret` in de URL | Laat hem weg, met een optie om hem toe te voegen. |
| Of het Kadaster `state` terugstuurt | Stuurt altijd `state` mee. |
| Wat de redirect bevat als de gebruiker weigert | Niets: dat verwerkt de host. |
| Of de zip een token nodig heeft | Eerst zonder, zie [levering.md](levering.md). |
| Of de download doorverwijst | Volgt geen redirect en geeft een `ApiException` met de 3xx-status. |
| Of `Aangenomen` altijd `giAanvraagIds` heeft | De voorbeelden in de Excel (v0.89) tonen ze, maar geen tekst of verplicht veld in de Swagger zegt dat ze er altijd zijn. De SDK geeft dan een lege lijst. |
| HTTP-status bij `COR9003` | Elke status behalve 202 is een weigering. |
| Hoe vaak je de `pollUrl` mag opvragen | Niets aangenomen; de host bepaalt het tempo. |
| Limieten op het aantal requests | Niets aangenomen; er is geen automatische herhaling. |
