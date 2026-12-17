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
 * English strings.
 *
 * @package    certificateelement_flowtext
 * @copyright  2026 Wunderbyte GmbH
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['maxheight'] = 'Maximum height (mm)';
$string['maxheight_help'] = 'The text block never gets higher than this. If the content is longer, the font is reduced step by step until it fits. 0 = down to the bottom margin of the page.';
$string['minfontsize'] = 'Minimum font size';
$string['minfontsize_help'] = 'The font is never reduced below this size. If the content still does not fit, it is drawn at this size.';
$string['pluginname'] = 'Flowing text with placeholders';
$string['previewsection'] = 'Course section {$a}';
$string['privacy:metadata'] = 'The flowing text element does not store any personal data.';
$string['text'] = 'Text';
$string['text_help'] = 'HTML text that flows as one block: paragraphs and lists below a long course title move down automatically.

Placeholders:

* {firstname}, {lastname}, {fullname} - the learner
* {coursefullname}, {courseshortname}, {coursegrade}, {courseurl}
* {coursesections} - bulleted list of the visible course sections that contain activities
* {completiondate} - course completion date, or the issue date if the course has no completion
* {issuedate} - date the certificate was issued
* {coursecustomfield_SHORTNAME} - any course custom field, e.g. {coursecustomfield_ue}
* any other certificate field by its short name in curly braces

A paragraph whose placeholder is empty is left out completely.';
