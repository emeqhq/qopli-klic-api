# Aanvraag indienen en resultaat ophalen

Bronnen, gelezen op 2026-12-24:

- [GIA B2B REST API](https://github.com/kadaster/klic-win/blob/master/Aanvragen%20gebiedsinformatie/B2B%20REST%20API/README.md) (commit `cd93e4adc1`, 2025-10-27)
- [GIA-POST-API_specificatie_v0.89.xlsx](https://github.com/kadaster/klic-win/blob/master/Aanvragen%20gebiedsinformatie/B2B%20REST%20API/GIA-POST-API_specificatie_v0.89.xlsx): velden, waardelijsten en meldingscodes
- [Swagger 2.0 van de aanvraag](https://service10.kadaster.nl/klic/api-docs/gia-post-api.json) (versie 1.0)

| Omgeving | Basis-URL |
|---|---|
| Test (ETO) | `https://service10.kadaster.nl/klic/ntd/aanvragen/v1` |
| Productie | `https://service10.kadaster.nl/klic/aanvragen/v1` |

De paden zijn hoofdlettergevoelig.

## `POST /gebiedsinformatieaanvragen`

De body heeft `bestelling` (met `postId`, een GUID van de aanvrager) en
`gebiedsinformatieAanvragen`. Hetzelfde `postId` wordt maar één keer verwerkt, dus
opnieuw sturen na een netwerkfout mag. Sinds 9 december 2026 mag `startDatum` niet
vandaag zijn ([Geplande werkzaamheden](https://github.com/kadaster/klic-win/blob/master/KLIC%20-%20Geplande%20werkzaamheden.md), commit `0c432c0f3e`).

| Status | Inhoud |
|---|---|
| 202 | `{ postId, pollUrl }`. Ontvangen, nog niet gevalideerd. |
| 400 | `COR9000`: de JSON past niet op het model |
| 406 | `COR9001`: geen geldig `postId` |
| 422 | `COR9004`: relatienummer hoort niet bij de gebruiker |
| 403 | `COR9005`: orderblokkade |
| 401 | `{ error, error_description }` |
| 503 | tekst, geen JSON |

`COR9003` (scope past niet bij de aanvraag) staat in de specificatie zonder HTTP-status.

De meldingen staan volgens de Excel in `validatiemeldingen` en volgens de Swagger in
`Validatiemeldingen`. De SDK leest beide.

## `GET {pollUrl}`

Het Kadaster mag de opbouw van deze URL wijzigen. Gebruik daarom altijd de URL uit het
antwoord. De SDK volgt hem alleen op `https://service10.kadaster.nl`, omdat het token meegaat.

`status` is `Nieuw`, `Aangenomen`, `Afgewezen` of `Mislukt`, altijd met HTTP 200.
`Mislukt` hoort bij `COR9002`: valideren kon niet omdat de service niet beschikbaar was.
HTTP 404 betekent dat de aanvraag (nog) niet bekend is.

- `giAanvraagIds`: `[{ positienummer, giAanvraagId }]`, bij `Aangenomen`.
- `validatiemeldingen`: `[{ gradatie, code, omschrijving, jsonPointer }]`. `gradatie` is
  `ERROR` of `WARNING`; alleen een `WARNING` blokkeert niet. Bij een geraakt
  veiligheidsgebied komt `WAR0001` mee.
- `belanghebbendeNetbeheerders`: alleen bij een calamiteitenmelding. De SDK geeft door:
  `organisatieNaam` en per belang `alleenInInformatiepolygoon`,
  `isBeheerderVeiligheidsgebied`, `themas` (zonder URI) en `contactAanvraag` met `naam`,
  `telefoon` en `email`. Het zijn persoonsgegevens: niet loggen.
