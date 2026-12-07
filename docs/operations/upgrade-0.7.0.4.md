# Upgrade auf SWS 0.7.0.4

Das Austauschpaket unterstützt bekannte Installationen von 0.6.0, 0.7.0.2 und 0.7.0.3. Für Composer-Installationen und den Wartungsablauf ausgehend von 0.6.0 gilt das [bisherige Upgradeverfahren](upgrade-0.7.0.3.md) mit der Zielversion `0.7.0.4`. Beim Wechsel von 0.7.0.3 ist keine Datenbankmigration erforderlich.

## Ordneraustausch

1. Das Upgrade-Paket außerhalb des Webverzeichnisses entpacken und im entpackten Ordner die Vorschau ausführen.

   ```sh
   python3 upgrade.py --extension "/pfad/zu/mediawiki/extensions/SemanticWikiSchema"
   ```

2. Schreibzugriffe sperren und PHP-Webprozesse sowie dauerhafte Job-Prozesse anhalten. Den Code mit einer Sicherung außerhalb des Webverzeichnisses austauschen.

   ```sh
   python3 upgrade.py --extension "/pfad/zu/mediawiki/extensions/SemanticWikiSchema" \
     --backup-dir "/pfad/zu/privaten-sicherungen" --processes-stopped --apply
   ```

## Benennung ohne Namensraum aktivieren

In `LocalSettings.php` einstellen:

```php
$wgSWSMainSubjectLabelUseUnprefixedTitle = true;
```

Die Voreinstellung `false` verwendet den vollständigen Seitentitel. Die Einstellung gilt für Hauptentitäten mit leerer Benennung. Bei `Vorlage:BLR` ist der abgeleitete Name mit `true` dann `BLR`. Ein gespeicherter Name wie `Belarus` hat Vorrang. Ein Treffer verweist auf die tatsächliche Wiki-Seite.

Im MediaWiki-Stammverzeichnis zunächst eine Testseite aufbereiten. `SEITEN_ID` durch die numerische Seiten-ID ersetzen.

```sh
php maintenance/run.php SemanticWikiSchema:RebuildData --page SEITEN_ID
```

Nach der Prüfung der Benennung und des Linkziels den Bestand aufbereiten.

```sh
php maintenance/run.php SemanticWikiSchema:RebuildData
```

Danach die Web- und Job-Prozesse wieder starten und die Warteschlange abarbeiten lassen. Ein unterbrochener Lauf kann mit `--after SEITEN_ID` ab der zuletzt gemeldeten Seite fortgesetzt werden. Dieselbe Aufbereitung aktualisiert die Suchdaten, wenn die Einstellung später wieder auf `false` gesetzt wird.
