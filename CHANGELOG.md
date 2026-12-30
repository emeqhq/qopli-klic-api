# Changelog

Alle noemenswaardige wijzigingen aan `qopli/klic-api`. Volgt [Keep a Changelog](https://keepachangelog.com/nl/1.1.0/) en [Semantic Versioning](https://semver.org/lang/nl/).

## [0.3.1] - 2026-12-30

### Fixed
- `Klic::downloadLevering()` leest rechtstreeks van het Kadaster. Eerder kwam een zip boven 2 MB eerst in een tijdelijk bestand op schijf. De stream is daardoor één keer te lezen, zonder `rewind()`. `getSize()` geeft de grootte als het Kadaster die meestuurt.

### Changed
- `klic.http.download_timeout` telt seconden zonder nieuwe data en staat standaard op 30.

## [0.3.0] - 2026-12-30

### Added
- `Aanvraag` met `Partij`, `Contactpersoon`, `Adres`, `AanvraagSoort`, `SoortWerkzaamheden` en `Landcode`: bouwt de JSON-body. `Klic::submit()` neemt een `Aanvraag` of nog steeds een array.
- `Klic::nummers()`: het KLIC-meldnummer en ordernummer van een aangenomen aanvraag.
- `AanvraagResultaat::$belanghebbendeNetbeheerders`: wie te bellen bij een calamiteit.

## [0.2.0] - 2026-12-24

### Changed
- Hernoemd van `emeq/klic-api` naar `qopli/klic-api`; namespace `Qopli\KlicApi`. Geen gedragswijziging.

## [0.1.0] - 2026-12-24

### Added
- Interactieve login bij het Kadaster (scenario C, zonder certificaat): login-URL, code inwisselen en verversen met een roterend refresh-token via de `TokenStore`, onder een lock per koppeling.
- `Klic::submit()`, `Klic::resultaat()`, `Klic::leveringen()` en `Klic::downloadLevering()` voor de KLIC B2B REST API, test (ETO) en productie.
- `AanvraagResultaat::isRejected()`: een afkeuring komt van het Kadaster met HTTP 200.
