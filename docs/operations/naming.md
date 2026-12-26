# Benennungen vor der Datenerfassung festlegen

Für Administratoren, die vor der ersten Datenerfassung die nach außen verwendeten Systembegriffe festlegen. Die fachlichen Feldbezeichnungen bleiben im Schema.

## Anzeigen, Kommentare und Downloads

Die übrigen neuen Nachrichten steuern Standard-Bearbeitungskommentare, Entitätsfehlermeldungen, Lua-Fehler und Downloadnamen. Downloadmuster enthalten genau einmal `$1` für die ID, beginnen mit Buchstabe oder Ziffer und verwenden sonst nur ASCII-Buchstaben, Ziffern, `_` und `-`. Die Dateiendung wird vom Exportformat bestimmt. Ungültige Muster fallen auf einen sicheren technischen Namen zurück. Bereits exportierte Dateien oder gespeicherte Versionskommentare werden nicht umbenannt.

`Spezial:SWSJson` ist der bevorzugte Alias der Entwicklungsansicht; `NeoJson` bleibt gültig. Das ausgelieferte Lua-Hilfsmodul akzeptiert bevorzugt `entitaet=` und weiterhin `subjekt=`. Vergleiche die mitgelieferte Modulfassung mit örtlichen Anpassungen, bevor du eine Wiki-Modulseite ersetzt. Technische REST-Pfade, JSON-Schlüssel, IDs und Namensräume bleiben erhalten.
