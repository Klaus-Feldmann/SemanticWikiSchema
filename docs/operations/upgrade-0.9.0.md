# SemanticWikiSchema 0.9.0

Vorausgesetzt sind MediaWiki 1.47.0 oder neuer und PHP 8.3 oder neuer. Das Composer-Upgrade enthält SchemaBaseBridge 0.21.4. Die zugehörige Version für den Zugriff über User AI ist 0.4.5 für Erweiterung und MCP-Server.

Die folgenden Schritte gelten für MediaWiki 1.47 mit einer vorhandenen Composer-Installation von SWS. Das entpackte Paket bleibt außerhalb des Webverzeichnisses am gewählten Pfad. Eine lokale Graph-Explorer-Konfiguration bei Bedarf separat sichern und nach dem Composer-Lauf wieder übernehmen.

Im MediaWiki-Hauptordner ausführen. `/Pfad/zum/Upgrade` durch den absoluten Pfad zum entpackten Paket ersetzen.

```sh
python3 /Pfad/zum/Upgrade/composer-upgrade.py \
  --input composer.local.json --output composer.local.sws-0.9.0.json
```

Die erzeugte Konfiguration prüfen und als `composer.local.json` übernehmen. Anschließend die persistenten PHP- und Job-Prozesse für den Upgrade-Lauf pausieren:

```sh
composer update aufeinwort/semantic-wikischema --with-dependencies --no-dev --no-scripts --prefer-dist
composer check-platform-reqs --no-dev
php maintenance/run.php update
php maintenance/run.php rebuildLocalisationCache --force
```

Falls Composer eine aus einem Archiv installierte MediaWiki-Version als `1.0.0+no-version-set` meldet, den Composer-Befehl mit der tatsächlichen MediaWiki-Version ausführen. Für MediaWiki 1.47.0 lautet die Umgebungsvariable `COMPOSER_ROOT_VERSION=1.47.0`.

Bei einer vorab installierten Fassung mit derselben Versionsnummer kann ein erneutes Installieren des Pakets aus dem aktualisierten Lockfile erforderlich sein:

```sh
composer reinstall aufeinwort/semantic-wikischema --no-scripts --prefer-dist
```

Anschließend PHP und Jobrunner neu starten. `Spezial:Version` zeigt SemanticWikiSchema 0.9.0 und bei geladener Bridge SchemaBaseBridge 0.21.4. Vorhandene SWS-Daten brauchen keine Konvertierung. Der Parsoid-Fix ist in SWS enthalten.

Für Wikidata die [Anbindung mit SchemaBaseBridge und UnlinkedWikibase](install/de/erweiterungen.md#wikidata-ohne-lokales-wikibase) einrichten. Für eine Standardtabelle eine Wikiseite mit `{{#sws-table:S12|meta=label}}` anlegen und ihren Titel im Schemaeditor unter **Tabellenseite** hinterlegen. `S12` steht hier für die ID des eigenen Schemas.
