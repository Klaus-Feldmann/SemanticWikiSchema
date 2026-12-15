# SWS-Dateien und Abhängigkeiten installieren

Die [Voraussetzungen](voraussetzungen.md) prüfen. Das [Composer-Paket](https://github.com/Klaus-Feldmann/SemanticWikiSchema/releases/tag/v0.9.0) außerhalb des Webverzeichnisses entpacken und am gewählten Pfad für Composer verfügbar halten. Falls noch keine `composer.local.json` existiert, eine Datei mit dem leeren JSON-Objekt `{}` anlegen.

Im MediaWiki-Hauptordner ausführen und den Pfad zum entpackten Paket einsetzen.

```sh
python3 /Pfad/zum/Paket/composer-upgrade.py --first-install \
  --input composer.local.json --output composer.local.sws-0.9.0.json
```

Die erzeugte Datei prüfen und als `composer.local.json` übernehmen. In der Composer-Hauptkonfiguration die MediaWiki-Plugins `wikimedia/composer-merge-plugin` und `composer/installers` zulassen.

```sh
composer update aufeinwort/semantic-wikischema --with-dependencies --no-dev --no-scripts --prefer-dist
composer check-platform-reqs --no-dev
```

Composer installiert SWS und die mitgelieferte SchemaBaseBridge unter `extensions/SemanticWikiSchema`. Weiter mit [LocalSettings.php](konfiguration.md).
