# Changelog

## [Unreleased]

## [0.1.0] - 2026-12-17

### Added

- Blocks "OWC Mijn Vergunningen" (overview) and "OWC Vergunning" (detail page at /vergunning/{zaaknummer}/).
- Progress per phase for omgevingsvergunningen and conceptverzoeken, mapped from Actuele_Status with a fallback on the dates.
- Field visibility per zaaktype, warnings for opschorting and verlenging, info texts and leges.
- Settings page with info texts, legesverordening, data age notice, login page, an optional short per-user cache and logging.
- Pages with a block are never cached and redirect to the login page without a DigiD session.
