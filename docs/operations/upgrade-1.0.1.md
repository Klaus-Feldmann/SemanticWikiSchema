# SemanticWikiSchema 1.0.1 – Composer-Upgrade

Voraussetzungen: MediaWiki 1.47 oder neuer, PHP 8.3 oder neuer, bestehende Composer-Installation von SWS. SchemaBaseBridge 0.21.4 ist enthalten. Class und User AI bleiben optional und eigenständig.

Für AufEinWort: das äußere ZIP nach /Users/Shared entpacken; das innere Distributionsarchiv am selben Ort belassen. Im MediaWiki-Hauptverzeichnis ausführen. Die Befehle setzen voraus, dass der entpackte Ordner genau den angegebenen Namen trägt.

```sh
cp -p composer.local.json composer.local.vor-sws-1.0.1.json
cp -p composer.lock composer.lock.vor-sws-1.0.1
python3 /Users/Shared/SemanticWikiSchema-1.0.1-Composer-Upgrade/composer-upgrade.py --input composer.local.json --output composer.local.sws-1.0.1.json
```

Die erzeugte Konfiguration prüfen und übernehmen. Persistente PHP- und Job-Prozesse während des Composer-Laufs pausieren.

```sh
cp composer.local.sws-1.0.1.json composer.local.json
COMPOSER_ROOT_VERSION=1.47.0 composer update aufeinwort/semantic-wikischema --with-dependencies --no-dev --no-scripts --prefer-dist
```

Bei einer anderen MediaWiki-Version die tatsächliche installierte Versionsnummer statt 1.47.0 angeben. Ein erfolgreiches gezieltes Composer-Update ist entscheidend: die Anforderung in composer.local.json allein ändert weder composer.lock noch installierte Extension-Dateien. Nicht mit einem alten Lockfile oder Beta-Archiv fortfahren. Danach alle drei Stände prüfen:

```sh
composer show aufeinwort/semantic-wikischema
composer show --locked aufeinwort/semantic-wikischema
php -r 'echo json_decode(file_get_contents("extensions/SemanticWikiSchema/extension.json"), true)["version"], PHP_EOL;'
composer check-platform-reqs --no-dev
```

Installierte und gesperrte Version müssen 1.0.1 lauten; der dist-Pfad muss auf SemanticWikiSchema-1.0.1-dist.zip weisen. Die letzte PHP-Ausgabe muss 1.0.1 lauten. Anderenfalls die Composer-Ausgabe prüfen und nicht weiterinstallieren.

```sh
php maintenance/run.php rebuildLocalisationCache --force
```

PHP und Jobrunner neu starten. Spezial:Version muss SemanticWikiSchema 1.0.1 anzeigen.

Beim Upgrade von SWS 1.0.0 ändern sich weder Datenbankschema noch gespeicherte Entitäten. Ein allgemeiner Rebuild oder refreshLinks ist nicht erforderlich. Bei einer älteren SWS-Version zunächst die früheren Upgrade-Hinweise beachten.

## Funktionstest

Mit Class 0.3.0-alpha.2 ist die Ladereihenfolge beider Extensions in LocalSettings.php frei. Beide bleiben eigenständig; bei SWS 1.0.1 und älterem Class die bisherige Reihenfolge (SWS vor Class) beibehalten.

Eine Seite mit einer durch ein SWS-Schema erzeugten Einordnung öffnen. Die Einordnung muss im Einordnungsblock erscheinen, nicht als gewöhnlicher Link im Seiteninhalt. Mit CategoryAboveAll soll der Block unter den Kategorien stehen; ohne Gadget an der normalen Position. Bereits zwischengespeicherte fehlerhafte Parserausgaben werden durch den Codewechsel nicht rückwirkend geändert.
