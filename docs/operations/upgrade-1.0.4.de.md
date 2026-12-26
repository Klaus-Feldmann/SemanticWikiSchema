# SemanticWikiSchema 1.0.4 – Erstinstallation und Upgrade

Voraussetzungen: MediaWiki ab 1.47, PHP ab 8.3, Composer 2. [English](upgrade-1.0.4.md).

| Installierte Version | Vorgehen |
| --- | --- |
| SWS noch nicht installiert | [Erstinstallation](install/de/README.md) |
| 1.0.0 (bisherige öffentliche Version), 1.0.1 | Vollständige Migration gemäß dieser Anleitung |
| 1.0.2 | [Bridge-Migration](upgrade-1.0.3.md) mit dem Paket 1.0.4 und WBB 1.0.0-alpha.3; kein zusätzlicher SWS-Rebuild |
| 1.0.3 | Nur Composer-Aktualisierung und Neustart von PHP/Jobrunnern |
| Ältere Version | Zunächst die entsprechende [historische Upgrade-Anleitung](upgrading.md) befolgen |

SWS und WikiBaseBridge (WBB) sind jetzt eigenständige Extensions. WBB ist für eine SWS-Erstinstallation optional; bei bisheriger Nutzung der Wikidata-Anbindung ist die Migration erforderlich. Class und User AI bleiben eigenständige Extensions.

## 1. Vorbereitung

Datenbank, Konfiguration, Extension-Verzeichnisse, composer.local.json und composer.lock sichern und Wiederherstellbarkeit prüfen. Bei 1.0.0/1.0.1 zusätzlich den **persistenten bisherigen UnlinkedWikibase-Cache samt Schlüsseln, Cache-Selector und Quell-URL** sichern. Eine Datenbanksicherung enthält nicht notwendigerweise Redis-/Memcached-Inhalte. Vor der Migration keinen Cache leeren. Abgelaufene oder fehlende Cache-Einträge kann der Importer nicht wiederherstellen.

Wir empfehlen optional [User AI (UAI)](https://www.mediawiki.org/wiki/Extension:User_AI) 0.6.0 mit einem zugeordneten Bearbeiterkonto. Das Werkzeug `sws-get-upgrade-status` ermittelt vor und nach dem Upgrade Versionen, Tabellen, alte Zuordnungsinformationen, Jobzustände und veraltete Schema-Optionen. Alle Seiten des Schemascans bis zum Ende prüfen. UAI kann weder Sicherungen und Cache-Inhalte noch den tatsächlichen Stillstand von PHP-Prozessen bestätigen und führt keine Serverbefehle aus. Falls UAI neu installiert werden soll, zuerst den alten Cache sichern; eine UAI-Neuinstallation ist keine Voraussetzung für die Migration.

Wiki für Bearbeitungen sperren, mit der bisherigen Installation prüfen:

```sh
php maintenance/run.php showJobs --group
```

Noch registrierte und anstehende alte Jobtypen mit der bisherigen Installation abarbeiten, soweit erforderlich: `runJobs --type swsWikidataRegistrationRefresh`, `runJobs --type UnlinkedWikibaseFetch` bzw. `runJobs --type swsbaseWikidataRefresh`. Diese können Quellenabfragen auslösen. Keine unbekannten Jobs oder Tabellen löschen. Ein nicht registrierter Jobtyp oder eine leere Warteschlange beweist keinen Stillstand. Vor der Umstellung automatische Jobrunner und Web-/PHP-Prozesse tatsächlich pausieren.

## 2. Schemabereinigung nur bei 1.0.0/1.0.1

Das vollständige Composer-Paket außerhalb des Webverzeichnisses entpacken; das innere ZIP dort belassen. Im MediaWiki-Hauptordner mit dem **noch installierten alten SWS** zunächst nur prüfen (Pfad und Benutzernamen ersetzen):

```sh
MW_INSTALL_PATH="$PWD" php maintenance/run.php /Pfad/zum/Paket/RemoveLegacyFieldNoteAnnotations.php --user DeinAdmin
```

Veraltete boolesche Optionen `propertyDefinitions.*.fieldNotes.annotate` werden ermittelt. Ungültige Werte oder nicht lesbare Schemata sind zunächst zu klären. Nur wenn Änderungen erforderlich sind:

```sh
MW_INSTALL_PATH="$PWD" php maintenance/run.php /Pfad/zum/Paket/RemoveLegacyFieldNoteAnnotations.php --user DeinAdmin --apply
```

Den ersten Befehl wiederholen: Erwartet sind 0 betroffene Schemata und 0 obsolete flags. Feldanmerkungen, Feldwerte, Kennungen und alte Revisionen bleiben erhalten. Gegebenenfalls dadurch entstandene alte Jobs vor der Umstellung abschließen.

## 3. Composer-Aktualisierung

Der Helfer erzeugt eine neue, prüfbare Composer-Konfiguration:

```sh
python3 /Pfad/zum/Paket/composer-upgrade.py --input composer.local.json --output composer.local.sws-1.0.4.json
```

Nach Prüfung übernehmen:

```sh
cp composer.local.sws-1.0.4.json composer.local.json
COMPOSER_ROOT_VERSION=1.47.0 composer update aufeinwort/semantic-wikischema --with-dependencies --no-dev --no-scripts --prefer-dist
composer show aufeinwort/semantic-wikischema
composer show --locked aufeinwort/semantic-wikischema
php -r 'echo json_decode(file_get_contents("extensions/SemanticWikiSchema/extension.json"), true)["version"], PHP_EOL;'
composer check-platform-reqs --no-dev
```

Die tatsächliche MediaWiki-Version einsetzen. Alle drei SWS-Angaben müssen 1.0.4 ergeben. Bei Fehlern nicht weiterarbeiten; Plattformanforderungen nicht umgehen. Composer-Sicherheitsmeldungen berücksichtigen, auch wenn sie MediaWiki-Kernabhängigkeiten betreffen. Diese über die offiziellen MediaWiki-Sicherheitsupdates beheben, nicht durch willkürliche Änderungen von Kernabhängigkeiten für SWS.

Bei 1.0.3 ist damit die technische Aktualisierung abgeschlossen: PHP und Jobrunner neu starten, Funktionsprüfung gemäß Abschnitt 5. Kein Datenbankupdate, RebuildData oder globales refreshLinks erforderlich.

## 4. Bridge-Migration bei 1.0.0–1.0.2

[WikiBaseBridge 1.0.0-alpha.3](https://github.com/Klaus-Feldmann/WikiBaseBridge/releases) nach extensions/WikiBaseBridge entpacken, soweit Wikidata genutzt wird. Die Ladeanweisung für die mitgelieferte SchemaBaseBridge entfernen und, sofern keine unabhängige Nutzung besteht, den alten UnlinkedWikibase-Loader ebenfalls. SWS-Ladeanweisung genau einmal belassen. Bei WBB-Nutzung `wfLoadExtension( 'WikiBaseBridge' );` ergänzen. Keine konkurrierenden Bridges laden.

Nur vorhandene Einstellungen mit Präfix `$wgSWSBaseBridge` in `$wgWikiBaseBridge` umbenennen; Werte beibehalten ([Parameterübersicht](upgrade-1.0.3.md)). Die obsolete SWS-SMW-Mapping-Konfiguration und den alten Registrierungshelfer entfernen. Eigenständig genutzte SMW-/Wikibase-Dienste und deren Daten nicht unbesehen entfernen. Direkte Verwendungen alter UnlinkedWikibase-Parser- und Bibliotheksfunktionen prüfen. Die SWS-Funktion `#sws-wikidata` bleibt unterstützt.

Bei 1.0.0/1.0.1 den alten Cache-Selector `$wgUnlinkedWikibaseCache` und die Quell-URL für den Import beibehalten. Bei 1.0.2 werden vorhandene Bridge-Tabellen umbenannt. Existieren alte und neue Tabellen zugleich, abbrechen und Bestand klären, nichts löschen.

```sh
php maintenance/run.php update
php maintenance/run.php rebuildLocalisationCache --force
```

Updater-Ausgabe prüfen: WBB legt bei 1.0.0/1.0.1 die neuen Tabellen an und übernimmt verfügbare unterstützte Cache-Datensätze; bei 1.0.2 benennt es vier vorhandene Tabellen um. Historische page_props-Kennungen bleiben bewußt bestehen. Fehlende Cache-Datensätze prüfen und Quellen nur bei Bedarf gezielt aktualisieren.

Nur für 1.0.0/1.0.1 anschließend einmal:

```sh
php maintenance/run.php SemanticWikiSchema:RebuildData
```

Ein globales refreshLinks oder ein erzwungener Gesamtabruf von Wikidata ist nicht erforderlich. Erst nach erfolgreichem Update PHP-Prozesse und normale Jobrunner neu starten und das Wiki nach Prüfung freigeben. Bei Rückkehr nach einer Datenmigration die zusammengehörige Sicherung aus Datenbank, Cache, Konfiguration, Lockdatei und Code wiederherstellen, nicht nur ältere Extension-Dateien.

## 5. Funktionsprüfung

- Spezial:Version: SWS 1.0.4, bei Verwendung WBB 1.0.0-alpha.3, keine mitgelieferte SchemaBaseBridge.
- Repräsentative Schemata, Entitäten, Feldwerte, Feldanmerkungen, Quellanzeigen und Zuordnungen vergleichen.
- UAI optional: `sws-get-upgrade-status`, `wbb-get-wikidata-status` und `sws-get-processing-status`.
- Auf einer neu verarbeiteten SWS-Seite: `categoryReconciliation.status=verified`, keine fehlenden oder überzähligen Kategorien. Bei alten Verarbeitungsständen kann der neue Nachweis fehlen.

CategoryReconciliation vergleicht den finalen ParserOutput mit dem tatsächlich auf der primären Datenbank gespeicherten Kategorienbestand und wiederholt bei Bedarf einmal das native MediaWiki-LinksUpdate. Schlägt auch das fehl, wird ein Fehler berichtet. SWS schreibt nicht unmittelbar in categorylinks und verändert keine Sortierschlüssel.

Prüfstand: Die direkte Migration von der tatsächlichen öffentlichen 1.0.0 auf 1.0.4 einschließlich wiederholter Wartung wurde auf isoliertem MediaWiki 1.47 mit SQLite und MariaDB 13.1.2 geprüft. Erhalten blieben synthetische persistente Wikidata-Daten, Entitätswerte und Anmerkungen, Schema-Revisionen, Seitenzuordnungen und Kategorien. Unter MariaDB wurde der tatsächliche Composer-Paketwechsel mit der MediaWiki-Composer-Konfiguration ausgeführt. Die Composer-Erstinstallation wurde separat geprüft. PostgreSQL und eine Migration in Produktionsgröße wurden nicht geprüft. SWS 1.0.4 und die UAI-0.6.0-Diagnose wurden auf AufEinWort erprobt.
