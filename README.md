# qopli/klic-api

Dunne Laravel-SDK voor de KLIC B2B REST API van het Kadaster: een aanvraag
indienen, het validatieresultaat ophalen en de levering downloaden. HTTP,
OAuth2 en DTO's, geen opslag en geen host-modellen.

Dit is geen product van het Kadaster.

> Pre-1.0: elke minor release mag breken.

## Gebruik in de host

De host bindt twee contracten: wie er inlogt en waar de tokens staan.

```php
$this->app->bind(KlicCredentialResolver::class, YourResolver::class);
$this->app->bind(TokenStore::class, YourConnectionTokenStore::class);

$klic  = app(Klic::class);
$url   = $klic->authorizeUrl($state);
$token = $klic->exchangeAuthorizationCode($code); // binnen 30 seconden; de host slaat $token op

$ingediend = $klic->submit($aanvraag);
$resultaat = $klic->resultaat($ingediend->pollUrl); // null: nog niet bekend

if ($resultaat?->isRejected()) {
    foreach ($resultaat->validatiemeldingen as $melding) {
        // $melding->code, $melding->omschrijving, $melding->jsonPointer
    }
}

if (AanvraagStatus::Aangenomen === $resultaat?->status) {
    foreach ($resultaat->giAanvraagIds as $id) {
        $nummers = $klic->nummers($id->giAanvraagId); // velden zijn null tot de productie loopt

        foreach ($klic->leveringen($id->giAanvraagId) ?? [] as $levering) { // null: nog niet gestart, []: loopt
            if (null !== $levering->giLeveringUrl()) { // null bij een geraakt veiligheidsgebied
                $zip = $klic->downloadLevering($levering->giLeveringUrl());
            }
        }
    }
}
```

`$aanvraag` is een `Aanvraag`, of de JSON-body als array. De velden staan in de specificatie van het
Kadaster, zie `docs/partners/klic/`. De SDK controleert de inhoud niet.

`KLIC_ENVIRONMENT` is `test` (standaard) of `production`.

## Fouten

| Exception | Wanneer |
|---|---|
| `ApiException` | Het Kadaster weigert de request. `status` en `meldingen` (code en omschrijving). |
| `AuthenticationException` | Inloggen of verversen mislukt. `requiresReconsent` is `true` bij een geweigerd refresh-token. |
| `TransportException` | Het Kadaster is niet bereikbaar. |
| `KlicException` | Basisklasse, ook voor een onverwacht antwoord of een URL buiten `kadaster.nl`. |

Een afgekeurde aanvraag is geen exception: het Kadaster antwoordt met HTTP 200 en
`AanvraagResultaat::isRejected()` is dan `true`.

Exceptions en dumps bevatten geen tokens, geen `client_secret` en geen downloadlink.
`omschrijving` kan wel persoonsgegevens uit de aanvraag herhalen: log alleen de codes.

## Handmatig testen

`http/klic.http` bevat alle aanroepen met variabelen. Zet de waarden in
`http/http-client.private.env.json`; dat bestand staat in `.gitignore`.

## Tests

```bash
composer install
vendor/bin/pest
```
