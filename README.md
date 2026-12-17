# OWC Mijn Vergunningen

Shows vergunningsaanvragen from Centric CLO in the Mijn-omgeving, via the read-only [Centric Dataplatform](https://dataplatform.centric.eu). The counterpart of [OWC Mijn Services](https://github.com/OpenWebconcept/plugin-owc-mijn-services) for zaken in ZGW-registers.

The data comes from [owc/centric-api](https://github.com/OpenWebconcept/owc-centric-api). Currently that's the maatwerkview of Roosendaal (`[apiportalv02].[Zaakoverview]`), which returns one row per zaak for a BSN.

## Requirements

- PHP 8.1+, WordPress 6.7+
- [CMB2](https://wordpress.org/plugins/cmb2/)
- DigiD login through [owc/idp-userdata](https://github.com/OpenWebconcept/idp-userdata) or the Yard DigiD plugin

## Installation

```sh
composer install   # Also runs Strauss, which prefixes php-di and BladeOne in vendor-prefixed/.
npm install && npm run build
```

`php-di` stays in `vendor/` as well (`delete_vendor_packages: false`), because owc/centric-api uses the unprefixed version. Monolog is not prefixed, so the `FilterBsnProcessor` of owc/centric-api can be used.

## Configuration

1. **Settings → Centric API instellingen**: add a client with the tenant, token endpoint, credentials and the client certificate (outside the webroot). Use **Controleer $metadata** to compare the fields of the view with the expected fields.
2. **Settings → OWC Mijn Vergunningen**: info texts, legesverordening, the data age notice, the login page and, optionally, a short cache.
3. Add the **OWC Mijn Vergunningen** block to a page. On activation a page `/vergunning/` with the **OWC Vergunning** block is created; the detail page of an aanvraag is `/vergunning/{zaaknummer}/`.

## Phases

| Omgevingsvergunning | Conceptverzoek |
| ------------------- | -------------- |
| Aanvraag            | Aanvraag       |
| Intake              | Intake         |
| Toetsen             | Toetsen        |
| Ontwerpbesluit (uitgebreide procedure only) | |
| Besluiten           | Beoordeling    |
| Bezwaartermijn      |                |
| Afgerond            | Afgerond       |

Statuses are not a fixed list: they follow the CLO configuration. The phase of an aanvraag is determined in this order:

1. An exact match of `Actuele_Status` in the status map. By default this only contains the final statuses (`StatusPhaseMapper::DEFAULT_STATUS_MAP`).
2. Afgerond, when both the `Resultaatdatum` and the `Einddatum` have passed and the bezwaartermijn is over. An `Einddatum` by itself is no proof, because it can be a planned date.
3. Keywords in the status (`StatusPhaseMapper::DEFAULT_KEYWORDS`). Keywords never select Afgerond, and only select Bezwaartermijn when there is a decision.
4. The other dates.

The phase can be an estimate, so the status is always shown literally above the phases. Every status without an exact match is logged once a day. Add the exact mapping with a filter:

```php
add_filter('owcmv::phases/status-map', fn () => [
    'controle volledigheid' => 'intake',     // Lowercase status => phase key.
    'advies welstand' => 'toetsen',
]);
```

## Hooks

| Hook | Description |
| ---- | ----------- |
| `owcmv::phases/status-map` | Exact mapping of (lowercase) statuses to phase keys. |
| `owcmv::phases/status-keywords` | Keywords per phase key, checked in order. Keywords for `afgerond` are ignored. |
| `owcmv::phases/is-conceptverzoek` | Whether a zaak is a conceptverzoek (default: the zaaktype contains "concept"). |
| `owcmv::presenter/hidden-fields` | Fields of the view that are not shown for a zaak. |
| `owcmv::view/template-paths` | Paths of the Blade views, to override templates. |
| `owcmv::exception/intercept` | Action with every logged exception, e.g. for Sentry. |
| `owcmv::logger/rotating_filer_handler_max_files` | Number of log files to keep. |

## Privacy

- The service account can probably read every zaak in the view. Every request filters server-side on the BSN of the DigiD session, and owc/centric-api discards rows of other BSNs.
- The BSN is never shown and is filtered from the logs.
- Pages with a block are sent with no-cache headers and `X-Robots-Tag: noindex`.
- The cache is disabled by default. When enabled, it stores the rows of the view for at most 15 minutes under an HMAC of the BSN; the BSN itself is not stored.
- The Adviezen HTML is parsed to text; it is never output as HTML.

A DPIA or a check of the processing agreement is probably needed before going live.

## Tests

```sh
composer test
```
