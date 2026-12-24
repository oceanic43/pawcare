# Temporary Filament dependency exception

The project owner approved this exception for a local academic demonstration using synthetic data. Standard resolution of `filament/filament:^5.0` was blocked because Filament 5.12.7 requires OpenSpout 4.x through `filament/actions`. The approved resolution locks `openspout/openspout` at 4.33.0.

Composer advisory `PKSA-fzw3-cjhk-3239` and [GHSA-84qc-g7hh-cwgg](https://github.com/openspout/openspout/security/advisories/GHSA-84qc-g7hh-cwgg) identify the same high-severity denial-of-service issue. OpenSpout's ODS and XLSX readers can exhaust PHP memory when reading a malicious spreadsheet. Versions 3.4.0 through 5.16.0 are affected. The first patched release is 5.16.1. OpenSpout 4.33.0 remains affected.

The exception lives in `composer.json` under `config.policy.advisories.ignore-id.PKSA-fzw3-cjhk-3239`. In Composer 2.11.4, `on-block: true` applies this ignore rule during dependency resolution. `on-audit: false` keeps the advisory in audits. `composer audit --locked` is expected to report this advisory and exit with code 1 while it is present. Investigate any other advisory separately.

Keep this installation local. Leave spreadsheet import and export actions disabled and keep untrusted spreadsheet files away from OpenSpout readers. Public hosting and production deployment fall outside this exception.

When an official stable Filament v5 and patched OpenSpout combination is available, first resolve `filament/filament:^5.0` against copies of the Composer manifests with the exception removed. Once that resolution succeeds and `composer audit --locked` is clean, update the project lock file without the exception and record its removal here. The exception expires when the local demonstration ends. Remove the affected dependency or return to a securely resolvable dependency set if a compatible fix remains unavailable then.
