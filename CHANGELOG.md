# Changelog

Alle noemenswaardige wijzigingen aan `qopli/klic-api`. Volgt [Keep a Changelog](https://keepachangelog.com/nl/1.1.0/) en [Semantic Versioning](https://semver.org/lang/nl/).

## [0.2.0] - 2026-12-24

### Changed
- Hernoemd van `emeq/klic-api` naar `qopli/klic-api`; namespace `Qopli\KlicApi`. Geen gedragswijziging.

## [0.1.0] - 2026-12-24

### Added
- Interactieve login bij het Kadaster (scenario C, zonder certificaat): login-URL, code inwisselen en verversen met een roterend refresh-token via de `TokenStore`, onder een lock per koppeling.
- `Klic::submit()`, `Klic::resultaat()`, `Klic::leveringen()` en `Klic::downloadLevering()` voor de KLIC B2B REST API, test (ETO) en productie.
- `AanvraagResultaat::isRejected()`: een afkeuring komt van het Kadaster met HTTP 200.
