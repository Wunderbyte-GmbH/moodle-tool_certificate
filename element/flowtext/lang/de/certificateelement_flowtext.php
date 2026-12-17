<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * German strings.
 *
 * @package    certificateelement_flowtext
 * @copyright  2026 Wunderbyte GmbH
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['maxheight'] = 'Maximale Höhe (mm)';
$string['maxheight_help'] = 'Der Textblock wird nie höher als dieser Wert. Ist der Inhalt länger, wird die Schrift schrittweise verkleinert, bis alles hineinpasst. 0 = bis zum unteren Seitenrand.';
$string['minfontsize'] = 'Minimale Schriftgröße';
$string['minfontsize_help'] = 'Kleiner als diese Schriftgröße wird nicht verkleinert. Passt der Inhalt dann immer noch nicht, wird er in dieser Größe ausgegeben.';
$string['pluginname'] = 'Fließtext mit Platzhaltern';
$string['previewsection'] = 'Kursabschnitt {$a}';
$string['privacy:metadata'] = 'Das Element Fließtext speichert keine personenbezogenen Daten.';
$string['text'] = 'Text';
$string['text_help'] = 'HTML-Text, der als ein Block fließt: Absätze und Listen unter einem langen Kurstitel rücken automatisch nach unten.

Platzhalter:

* {firstname}, {lastname}, {fullname} – die Teilnehmer:in
* {coursefullname}, {courseshortname}, {coursegrade}, {courseurl}
* {coursesections} – Aufzählung der sichtbaren Kursabschnitte mit Aktivitäten
* {completiondate} – Datum des Kursabschlusses bzw. Ausstellungsdatum, wenn der Kurs keinen Abschluss hat
* {issuedate} – Ausstellungsdatum des Zertifikats
* {coursecustomfield_KURZNAME} – jedes Kursfeld, z. B. {coursecustomfield_ue}
* jedes weitere Zertifikatsfeld mit seinem Kurznamen in geschweiften Klammern

Ein Absatz, dessen Platzhalter leer ist, entfällt ganz.';
