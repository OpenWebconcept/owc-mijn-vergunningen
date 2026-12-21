# Changelog

## [0.1.1] - 2026-12-21

### Fixed

- An aanvraag is only shown as afgerond with proof: a final status, or a decision of which the Einddatum has passed and the bezwaartermijn is over. An Einddatum by itself can be a planned date. The overview, the phases and the "Afgerond op" label now use the same rule.
- A status such as "Toetsing wet- en regelgeving afgerond" is no longer mapped to the Afgerond phase: final statuses only count when they are the whole status, keywords can only select an earlier phase.
- The Bezwaartermijn phase is no longer selected by a keyword when there is no decision yet.
- The Afgerond phase no longer shows a date while the aanvraag is still in an earlier phase.

### Changed

- The status from CLO is always shown above the phases.
- Every status that is not in the exact map is logged once a day, also when a keyword matched.

## [0.1.0] - 2026-12-17

### Added

- Blocks "OWC Mijn Vergunningen" (overview) and "OWC Vergunning" (detail page at /vergunning/{zaaknummer}/).
- Progress per phase for omgevingsvergunningen and conceptverzoeken, mapped from Actuele_Status with a fallback on the dates.
- Field visibility per zaaktype, warnings for opschorting and verlenging, info texts and leges.
- Settings page with info texts, legesverordening, data age notice, login page, an optional short per-user cache and logging.
- Pages with a block are never cached and redirect to the login page without a DigiD session.
