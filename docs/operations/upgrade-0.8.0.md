## SemanticWikiSchema 0.8.0

Diese Version wurde auf AufEinWort mit MediaWiki 1.47.0 und Parsoid geprüft. Sie setzt PHP 8.3 oder neuer voraus.

- **Seiteneinordnungen und Tabellen.** `#sws-set` erfasst Einordnungen im Wikitext. `#sws-value` liest Feldwerte und `#sws-table` gibt sie als filterbare Tabelle aus. Feldseiten machen Werte und die zugehörigen Seiten auffindbar.
- **Parsoid.** SWS führt die im Schema hinterlegten Wikitextprogramme aus. Ihr erzeugter Inhalt bleibt beim Speichern über VisualEditor außerhalb des Seitenquelltexts.
- **Wikidata.** Bei einem noch ausstehenden Titelabruf übernimmt ein SWS-Folgejob die Zuordnung in die Seiteneigenschaften. Auf AufEinWort wurde dies mit UnlinkedWikibase und dem AufEinWort-Registrierungshelfer bestätigt. Die Q-ID wurde auf derselben veröffentlichten Revision gespeichert.
- **Graph Explorer.** Die SWS-Übersicht verlinkt auf den Graph Explorer. Die Adresse lässt sich über `MediaWiki:Sws-graph-explorer-url` konfigurieren.

### Upgrade

Für Composer-Installationen das beigefügte Composer-Upgrade verwenden. Die Anleitung im Paket erläutert, wie das Archiv in die vorhandene Composer-Konfiguration eingebunden wird. AufEinWort hat die Kombination mit UserAI und MCP-Server 0.4.2 geprüft.

Die folgenden Schritte gelten für MediaWiki 1.47 mit einer vorhandenen Composer-Installation von SWS. Das entpackte Paket bleibt außerhalb des Webverzeichnisses am gewählten Pfad. Eine lokale Graph-Explorer-Konfiguration bei Bedarf separat sichern und nach dem Composer-Lauf wieder übernehmen.

Im MediaWiki-Hauptordner ausführen. `/Pfad/zum/Upgrade` durch den absoluten Pfad zum entpackten Paket ersetzen.

```sh
python3 /Pfad/zum/Upgrade/composer-upgrade.py \
  --input composer.local.json --output composer.local.sws-0.8.0.json
```

Die erzeugte Konfiguration prüfen und als `composer.local.json` übernehmen. Anschließend die persistenten PHP- und Job-Prozesse für den Upgrade-Lauf pausieren:

```sh
composer update aufeinwort/semantic-wikischema --with-dependencies --no-dev --no-scripts --prefer-dist
composer check-platform-reqs --no-dev
php maintenance/run.php update
php maintenance/run.php rebuildLocalisationCache --force
```

Bei einer vorab installierten Fassung mit derselben Versionsnummer kann ein erneutes Installieren des Pakets aus dem aktualisierten Lockfile erforderlich sein:

```sh
composer reinstall aufeinwort/semantic-wikischema --no-scripts --prefer-dist
```

Anschließend PHP und Jobrunner neu starten. `Spezial:Version` muss SemanticWikiSchema 0.8.0 zeigen. In einer Installation mit dem AufEinWort-Registrierungshelfer und UnlinkedWikibase verarbeitet der Jobrunner auch `swsWikidataRegistrationRefresh`.
