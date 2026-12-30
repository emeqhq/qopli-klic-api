# Levering ophalen

Bronnen, gelezen op 2026-12-24:

- [Uitleveren B2B REST API](https://github.com/kadaster/klic-win/blob/master/Uitleveren/B2B%20REST%20API/README.md) (commit `630eddd1ff`, 2025-12-10)
- [Swagger 2.0 van de levering](https://service10.kadaster.nl/klic/api-docs/levering-api.json) (versie 2.0)
- [Externe Test Omgeving](https://github.com/kadaster/klic-win/blob/master/Externe%20Test%20Omgeving%20(ETO)/README.md) (commit `c6ec5681bf`, 2025-05-12)

## `GET /gebiedsinformatieleveringen?giAanvraagId={giAanvraagId}`

| Status | Betekenis |
|---|---|
| 404 | De productie is nog niet gestart, of het id bestaat niet |
| 200, lege lijst | De productie loopt |
| 200, lijst | Leveringen in `gebiedsinformatieLeveringen` |

Velden: `giAanvraagId`, `leveringsvolgnummer`, `isVeiligheidsgebiedGeraakt`,
`datumLeveringSamengesteld`, `indicatieLeveringCompleet`, `giLeveringUrl`. De
voorbeelden sturen booleans en nummers als tekst, de Swagger als boolean en integer.
De SDK leest beide.

- `indicatieLeveringCompleet` is `false` bij een deellevering. Er volgt dan een levering
  met een hoger volgnummer. Deelleveringen bestaan niet in de ETO.
- Bij een geraakt veiligheidsgebied ontbreken datum, volledigheid en `giLeveringUrl`. De
  grondroerder moet dan contact zoeken met de beheerder.
- Het antwoord is gepagineerd (`limiet`, standaard 50). De SDK vraagt één aanvraag op en
  haalt alleen de eerste pagina.

Fouten (400, 401, 403) hebben een `FoutMelding`: `status`, `meldingCode`,
`gebruikerMelding`, `ontwikkelaarMelding`. De SDK geeft `meldingCode` en
`gebruikerMelding` door.

## `GET /gebiedsinformatieAanvragen/{giAanvraagId}`

Let op de hoofdletter A in het pad. Het antwoord herhaalt de hele aanvraag, met
persoonsgegevens. De SDK leest alleen `klicMeldnummer` en `ordernummer`; die zijn er vanaf
`giInProductie`. Het Kadaster gebruikt een cache: wacht meer dan een minuut tussen twee
aanroepen.

## Zip downloaden

`giLeveringUrl` is een link naar het zipbestand, 20 werkdagen geldig. Behandel hem als
geheim: het voorbeeld heeft `/download/public/` in het pad.

De SDK volgt alleen https-URL's op `kadaster.nl` en geen redirects. Hij vraagt de zip
eerst zonder token. Alleen op `service10.kadaster.nl` probeert hij het na 401 of 403 nog
één keer met token. De SDK streamt de zip en zet hem niet op schijf.
