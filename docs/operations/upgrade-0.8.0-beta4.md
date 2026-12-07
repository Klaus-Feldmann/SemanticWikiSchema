# SWS 0.8.0-beta4 · Zieltabelle direkt in SWS filtern und sortieren

Das Upgrade setzt eine Composer-Installation von SWS 0.8.0-beta3 voraus. Die Schritte zum Upgrade und zur Rückkehr stehen in der `INSTALLATION.md` des Pakets. Die Tabellen verwenden die vorhandenen lokalen SWS-Daten. Eine Datenbankmigration ist nicht nötig.

## Prüfung auf AufEinWort

1. **Testseite SWS Tabelle** öffnen. Über den Wert **AufEinWort** in Spalte **Quelle** die verknüpfte Wertseite öffnen. Die lesbare Seitenüberschrift lautet **Feld:S11-FQ1/AufEinWort**. Darunter bleibt der tatsächliche Titel `Feld:S11-FQ1/oFeFj2FwNd3GEn5` sichtbar. Die Überschrift wird automatisch aus der Felddefinition ermittelt. Auf der Wiki-Seite wird dafür kein `DISPLAYTITLE` benötigt.
2. Die Tabellenüberschrift nennt **Vorlage (S11) · Quelle = AufEinWort**. In Zeilen auf dieser Wertseite entfällt **Quelle**. Mit **Gefilterte Spalte anzeigen** lässt sie sich einblenden. Eine Tabelle mit demselben Filter auf einer anderen Seite behält die Spalte. Die Option `|filtered-column=show` im Aufruf kann die Spalte für die Wertseite auch dauerhaft einschalten.
3. Über der Tabelle die Zeilen je Seite von **50** auf **100**, **200**, **500** oder **1.000** ändern. SWS beginnt bei Seite 1. Der Filter und eine gewählte Sortierung bleiben aktiv.
4. Über den Sortierknopf neben **Kurzbeschreibung** auf- und absteigend sortieren. SWS sortiert die gesamte gefilterte Treffermenge und teilt sie danach in Seiten auf. Der Text der Spaltenüberschrift bleibt als Link zur Feldseite verwendbar. Bei gleichen Sortierwerten entscheidet die Entitäts-ID. Leere Werte stehen am Ende. Bei Listenfeldern bestimmt der erste gespeicherte Wert die Reihenfolge.
5. Die Ausgabe eines Wiki-Links prüfen, zum Beispiel die Hauptkategorie. In der Zelle steht **SWS Entität überarbeiten**. Das Linkziel bleibt `Kategorie:SWS Entität überarbeiten`. Das gilt für Wiki-Seitenwerte in allen Namensräumen.

Die bestehende Filterabfrage auf der Seite und der gespeicherte Seitentitel bleiben erhalten. Die vollständige Sortierung einer Spalte liest die passenden SWS-Entitäten gebündelt. Bei mehr als 100 Kandidatenabschnitten mit je bis zu 200 Entitäten meldet SWS die Begrenzung, damit keine teilweise sortierte Tabelle als Ergebnis erscheint.
