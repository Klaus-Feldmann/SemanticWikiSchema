# SemanticWikiSchema 1.0.6 – Composer-Upgrade

MediaWiki ab 1.47, PHP ab 8.3, Composer 2. [English](upgrade-1.0.6.md).

Von SWS 1.0.5 aus sind weder Datenbankupdate noch Schemamigration, RebuildData oder globales refreshLinks erforderlich. Ältere Installationen zuerst gemäß [Upgrade 1.0.4](upgrade-1.0.4.de.md) aktualisieren. Für Erstinstallationen siehe [Anleitung](install/de/README.md).

Datenbank, Extension, Composer-Konfiguration und Lockdatei sichern. Persistente PHP-/Jobprozesse beenden. Composer-Upgrade-Paket vollständig außerhalb des Webroots entpacken; das innere Distributionsarchiv bleibt beim Helfer. Aus dem MediaWiki-Wurzelverzeichnis:

```sh
python3 /Pfad/zum/Paket/composer-upgrade.py --input composer.local.json --output composer.local.sws-1.0.6.json
```

Die erzeugte Konfiguration vor dem Austausch prüfen.

```sh
cp composer.local.sws-1.0.6.json composer.local.json
COMPOSER_ROOT_VERSION=1.47.0 composer update aufeinwort/semantic-wikischema --with-dependencies --no-dev --no-scripts --prefer-dist
composer show aufeinwort/semantic-wikischema
composer show --locked aufeinwort/semantic-wikischema
php -r 'echo json_decode(file_get_contents("extensions/SemanticWikiSchema/extension.json"), true)["version"], PHP_EOL;'
composer check-platform-reqs --no-dev
```

Die tatsächliche MediaWiki-Version einsetzen. Alle drei SWS-Versionsprüfungen müssen 1.0.6 ergeben. Bei Fehlern nicht weiterarbeiten oder Plattformanforderungen umgehen. PHP- und Jobprozesse neu starten.

## Funktionsprüfung

- Spezial:Version zeigt SWS 1.0.6 und bei Verwendung des Rückfallwerts WBB 1.0.2.
- Nach vollständigem Neuladen der Suchansicht zeigen Harmonik und Hierarchie bei gespeicherten WBB-Daten einen Untertitel, ohne SWS-Entität.
- Vorhandene SWS- und native Kurzbeschreibungen haben Vorrang. DISPLAYTITLE bleibt der Anzeigename.
- Ohne WBB 1.0.2 bleibt die bisherige Suche unverändert.

15 gezielte Browser-Komponententests wurden bestanden. Das isolierte Composer-Upgrade war erfolgreich. Am 30. Dezember 2026 bestätigte der Betreiber von AufEinWort den produktiven Suchuntertitel-Fallback und die sofortige Übernahme einer geänderten SWS-Kurzbeschreibung ohne Wartungslauf oder Neuindizierung.
