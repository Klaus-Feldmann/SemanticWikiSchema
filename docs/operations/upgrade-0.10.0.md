# SemanticWikiSchema 0.10.0 – Composer-Upgrade

Voraussetzungen: MediaWiki 1.47 oder neuer, PHP 8.3 oder neuer, vorhandene Composer-Installation von SWS. SchemaBaseBridge 0.21.4 ist enthalten. Für Knotenzusätze ist Class optional; der Zugriff über User AI ist unabhängig.

Entpacke das Upgrade außerhalb des Webverzeichnisses und belasse das Distributionsarchiv am gewählten Pfad. Im MediaWiki-Hauptordner ausführen (`/Pfad/zum/Upgrade` durch den absoluten Pfad zum entpackten Ordner ersetzen):

```sh
cp -p composer.local.json composer.local.vor-sws-0.10.0.json
python3 /Pfad/zum/Upgrade/composer-upgrade.py --input composer.local.json --output composer.local.sws-0.10.0.json
```

Die neue Konfiguration prüfen und übernehmen. Persistente PHP- und Job-Prozesse während des Composer-Laufs pausieren.

```sh
cp composer.local.sws-0.10.0.json composer.local.json
composer update aufeinwort/semantic-wikischema --with-dependencies --no-dev --no-scripts --prefer-dist
composer show aufeinwort/semantic-wikischema
composer check-platform-reqs --no-dev
```

Die angezeigte Version muss 0.10.0 sein. Die Konfiguration enthält eine exakte Versionsanforderung und das Distributionsrepository. Nicht auf eine ältere Version ausweichen. PHP und Jobrunner anschließend neu starten. Spezial:Version muss SemanticWikiSchema 0.10.0 anzeigen.

Beim Upgrade von 0.10.0-beta.1 mit dem Textlink-Patch ändern sich weder das Datenbankschema noch die gespeicherten Entitäten oder Parserprojektionen. Ein allgemeiner Rebuild oder refreshLinks ist daher nicht erforderlich. Falls eine ältere oder anderweitig abweichende SWS-Version installiert war, die üblichen MediaWiki-Update- und Lokalisierungsschritte durchführen:

```sh
php maintenance/run.php update
php maintenance/run.php rebuildLocalisationCache --force
```

Wenn auf einer Seite mit Entität eine bereits im Wikitext gesetzte Fallback-Auswahl nicht im Parserindex vorhanden ist, die betreffende Seite gezielt neu aufbauen:

```sh
php maintenance/run.php SemanticWikiSchema:RebuildData --page 12345
```

Ersetze `12345` durch die betroffene Seiten-ID. Bei einem vorhandenen UAI 0.4.11 lässt sich die Speicherung über `get-page-properties` mit `prefix: "sws-"` prüfen.
