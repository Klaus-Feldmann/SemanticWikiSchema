# SemanticWikiSchema 1.0.5 – Composer-Upgrade

MediaWiki ab 1.47, PHP ab 8.3, Composer 2. [English](upgrade-1.0.5.md).

Von SWS 1.0.4 aus sind weder Datenbankupdate noch Schemamigration, RebuildData oder globales refreshLinks erforderlich. Ältere Installationen zuerst gemäß [Upgrade 1.0.4](upgrade-1.0.4.de.md) aktualisieren. Für Erstinstallationen siehe [Anleitung](install/de/README.md).

Datenbank, Extension, Composer-Konfiguration und Lockdatei sichern. Persistente PHP-/Jobprozesse beenden. Composer-Upgrade-Paket vollständig außerhalb des Webroots entpacken; das innere Distributionsarchiv bleibt beim Helfer. Aus dem MediaWiki-Wurzelverzeichnis:

```sh
python3 /Pfad/zum/Paket/composer-upgrade.py --input composer.local.json --output composer.local.sws-1.0.5.json
```

Die erzeugte Konfiguration vor dem Austausch prüfen.

```sh
cp composer.local.sws-1.0.5.json composer.local.json
COMPOSER_ROOT_VERSION=1.47.0 composer update aufeinwort/semantic-wikischema --with-dependencies --no-dev --no-scripts --prefer-dist
composer show aufeinwort/semantic-wikischema
composer show --locked aufeinwort/semantic-wikischema
php -r 'echo json_decode(file_get_contents("extensions/SemanticWikiSchema/extension.json"), true)["version"], PHP_EOL;'
composer check-platform-reqs --no-dev
```

Die tatsächliche MediaWiki-Version einsetzen. Alle drei SWS-Versionsprüfungen müssen 1.0.5 ergeben. Bei Fehlern nicht weiterarbeiten oder Plattformanforderungen umgehen. PHP- und Jobprozesse neu starten.

## Funktionsprüfung

- Spezial:Version zeigt 1.0.5.
- Bestehende Tabellen mit `meta=label` zeigen verlinkte Entitätsbenennungen unter Entität.
- Für die Seitenspalte `page` zur Metadatenauswahl hinzufügen, z. B. `{{#sws-table:S11|meta=label,page|sort=name}}`. Entität und Seite verlinken auf die jeweiligen unterschiedlichen Ziele. Die Seitenspalte durchsuchen, filtern und sortieren.
- Eine Einordnungstabelle (`#sws-table:Einordnungen`) auf direkte Seitenlinks prüfen.

Gezielte PHP-Abfrage- und jsdom-Browsertests, Systemnachrichtenprüfung und isolierter Composer-Paketwechsel von 1.0.4 bestanden. Die Sicherheitsabfrage war im Offline-Test nicht verfügbar. Die Prüfung in der produktiven 1.0.5-Installation steht aus.
