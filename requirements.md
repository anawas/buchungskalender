Buchungskalender
================

Du bist Softwareentwickler und entwickelst mit PHP, HTML und CSS. Schreibe für eine Webseite einen Buchungskalender. Setze die Anforderungen um, die du nachfolgend findest. Plane das Vorgehen zunächst. Frage mich, wenn etwas unklar ist.

Erstelle neben den Sourcefilea auch die SQL-Skripts, mit denen man die Datenbank erstellen kann.

Funktionale Anforderungen
-------------------------
- Ein User muss sich mit E-Mail-Adresse und Passwort anmelden
- Hat der User kein Konto, muss er eines anlegen. Ein Administrator entscheidet, ob für den User ein Konto angelegt wird oder nicht
- Ein eingeloggter User kann 
   - alle bestehenden Buchungen anzeigen. Dabei sieht er nicht, wer gebucht hat
   - Für sich eine neue Buchung anlegen. Eine Buchung wird angelegt, indem entweder ein Tag angeklickt wird oder das Start- und Enddatum selektiert wird.
   - Seine Buchungen anpassen (verkürzen oder verlängern)
   - Eine oder mehrere seiner Buchungen löschen
- Buchungen werden nur tageweise gemacht. Die kleinste Einheit ist also der Tag. Keine Einteilung in Stunden nötig.
- Eine Buchung oder eine Änderung wird dem User mittels E-Mail bestätigt
- Gebuchte Tage werden im Kalender farbig hinterlegt

Nicht-funktionale Anforderungen
-------------------------------
- Als Programmiersprachen sollen PHP (8.5.7), HTML und CSS eingesetzt werden
- Das Design soll mit CSS angepasst werden können
- Als Datenbank muss MariaDB 10.11 eingesetzt werden

