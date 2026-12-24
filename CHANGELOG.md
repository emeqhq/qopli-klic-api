# Changelog

Alle noemenswaardige wijzigingen aan `emeq/klic-api`. Volgt [Keep a Changelog](https://keepachangelog.com/nl/1.1.0/) en [Semantic Versioning](https://semver.org/lang/nl/).

## [Unreleased]

### Added
- Interactieve login bij het Kadaster (scenario C, zonder certificaat): login-URL, code inwisselen en verversen met een roterend refresh-token via de `TokenStore`, onder een lock per koppeling.
- `Klic::submit()`, `Klic::resultaat()`, `Klic::leveringen()` en `Klic::downloadLevering()` voor de KLIC B2B REST API, test (ETO) en productie.
- `AanvraagResultaat::isRejected()`: een afkeuring komt van het Kadaster met HTTP 200.
