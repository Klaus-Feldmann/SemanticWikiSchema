# SWS 0.8.0-beta3 · Schemaeigene Feld- und Wertseiten

Das Composer-Upgrade setzt die installierte Version 0.8.0-beta2 voraus. Die Befehle und die Rückkehr zur vorherigen Version stehen in `INSTALLATION.md` des Pakets. Der Namensraum `Feld:` hat weiterhin die ID 7482 und verwendet Wikitext. Das Update benötigt keine Datenbankmigration.

## Adressen und sichtbare Benennungen

| Seite | Identität und Inhalt |
|---|---|
| `Feld:S11-FK1` | Schema S11 und Feld FK1. Zeigt die aktuelle Feldbenennung, den Typ und vorhandene Beschreibungs- und Sprachangaben aus dem Schema. |
| `Feld:S11-FK1/o8knsTPwDtpAEBD` | Dasselbe Feld mit der Options-ID für **Dokumentation**. Zeigt die Angaben zum Feld und zur Option sowie eine gefilterte SWS-Tabelle. |

Die Tabellenüberschrift zeigt die Benennung des Feldes oder die für die Tabelle eingestellte Überschrift wie **Klasse**. Die Auswahlzelle zeigt die aktuelle Optionsbenennung. Die Titel werden aus den Kennungen gebildet. Technisch ungeeignete Zeichen in Kennungen werden für den Seitentitel eindeutig abgebildet. Angaben auf der Zielseite bleiben in gewöhnlichem Wikitext bearbeitbar. Eigene Metadaten der Seite können bei Bedarf über eine SWS-Entität auf der Seite gepflegt werden. Eine solche Entität wird beim Anlegen nicht automatisch erstellt.

Beta3 verwendet für automatische Links in `Feld:` die schemaeigenen Adressen. Ein früher eingetragenes Ziel wie `Feld:Dokumentation` bleibt als Wikiseite erhalten. Seine Inhalte können bei Bedarf auf die neue Wertseite übernommen oder von dort verlinkt werden. Bewusst konfigurierte Zielseiten in anderen Namensräumen werden weiterhin unterstützt. Automatische Wertlinks gelten für fest definierte SWS-Auswahloptionen. Die Einstellung zur Verlinkung von Werten wird weiterhin respektiert.

## Prüfung auf AufEinWort

1. **Testseite SWS Tabelle** öffnen und auf den Link im Spaltenkopf **Klasse** klicken. Bei einer fehlenden Seite erscheint ein roter Link. Der Editor für `Feld:S11-FK1` enthält `{{#sws_field:S11|FK1}}`. Nach dem Speichern zeigt die Seite unter anderem **Klassenzuordnung** und den Typ **Auswahl**.
2. In einer Tabellenzeile auf **Dokumentation** klicken. Der Link führt zu `Feld:S11-FK1/o8knsTPwDtpAEBD`. Bei der Neuanlage sind Feldanzeige und Filter auf die gespeicherte Options-ID vorausgefüllt. Nach dem Speichern und erneuten Laden führt der Link direkt zur Seite.
3. Auf der Wertseite prüfen, dass die Tabelle nur Dokumentationsentitäten anzeigt. Eine passende Entität auf einem späteren Abschnitt der Ausgangstabelle kann ebenfalls darin vorkommen.
4. Zum Gegencheck eine Neuanlage abbrechen und die Ausgangstabelle erneut laden. Der betreffende Link bleibt rot. MediaWiki legt die Seite beim Speichern an.
