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

namespace certificateelement_flowtext;

use tool_certificate\customfield\issue_handler;
use tool_certificate\element_helper;

/**
 * Flowing text with placeholders.
 *
 * All variable content lives in one HTML block, so a long course title or a long list of
 * sections pushes the following paragraphs down instead of overlapping them. If the block
 * gets higher than the maximum height, the font is reduced until it fits.
 *
 * @package    certificateelement_flowtext
 * @copyright  2026 Wunderbyte GmbH
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class element extends \tool_certificate\element {
    /** @var float Step used to reduce the font size while fitting (pt). */
    const FONTSTEP = 0.5;

    /**
     * Form elements.
     *
     * @param \MoodleQuickForm $mform
     */
    public function render_form_elements($mform) {
        $mform->addElement('textarea', 'text', get_string('text', 'certificateelement_flowtext'),
            ['rows' => 14, 'cols' => 80, 'class' => 'text-monospace']);
        $mform->setType('text', PARAM_RAW);
        $mform->addHelpButton('text', 'text', 'certificateelement_flowtext');

        $mform->addElement('text', 'maxheight', get_string('maxheight', 'certificateelement_flowtext'), ['size' => 6]);
        $mform->setType('maxheight', PARAM_FLOAT);
        $mform->setDefault('maxheight', 0);
        $mform->addHelpButton('maxheight', 'maxheight', 'certificateelement_flowtext');

        $mform->addElement('text', 'minfontsize', get_string('minfontsize', 'certificateelement_flowtext'), ['size' => 6]);
        $mform->setType('minfontsize', PARAM_FLOAT);
        $mform->setDefault('minfontsize', 7);
        $mform->addHelpButton('minfontsize', 'minfontsize', 'certificateelement_flowtext');

        parent::render_form_elements($mform);
    }

    /**
     * Save the form data.
     *
     * @param \stdClass $data
     */
    public function save_form_data(\stdClass $data) {
        $data->data = json_encode([
            'text' => (string)($data->text ?? ''),
            'maxheight' => max(0, (float)($data->maxheight ?? 0)),
            'minfontsize' => max(4, (float)($data->minfontsize ?? 7)),
        ]);
        parent::save_form_data($data);
    }

    /**
     * Data for the edit form.
     *
     * @return \stdClass|array
     */
    public function prepare_data_for_form() {
        $record = parent::prepare_data_for_form();
        $config = $this->get_config();
        $record->text = $config['text'];
        $record->maxheight = $config['maxheight'];
        $record->minfontsize = $config['minfontsize'];
        return $record;
    }

    /**
     * Stored configuration with defaults.
     *
     * @return array
     */
    protected function get_config(): array {
        $config = json_decode((string)$this->get_data(), true);
        if (!is_array($config)) {
            // Plain text stored (e.g. copied from a text element).
            $config = ['text' => (string)$this->get_data()];
        }
        return $config + ['text' => '', 'maxheight' => 0, 'minfontsize' => 7];
    }

    /**
     * Render on the PDF.
     *
     * @param \pdf $pdf
     * @param bool $preview
     * @param \stdClass $user
     * @param \stdClass $issue
     */
    public function render($pdf, $preview, $user, $issue) {
        $courseid = (int)($issue->courseid ?? 0);
        $values = $preview ? $this->get_preview_values($user) : $this->get_issue_values($user, $issue);
        $html = element_helper::format_text($this->fill($this->get_config()['text'], $values), $courseid);
        $this->render_fitted($pdf, $html);
    }

    /**
     * Render in the drag and drop editor.
     *
     * @return string
     */
    public function render_html() {
        global $USER;
        $html = $this->fill($this->get_config()['text'], $this->get_preview_values($USER));
        return element_helper::render_html_content($this, format_text($html, FORMAT_HTML));
    }

    /**
     * Replace the placeholders. Paragraphs / list items whose placeholders are all empty are removed.
     *
     * @param string $text
     * @param array $values placeholder => value (values are HTML)
     * @return string
     */
    protected function fill(string $text, array $values): string {
        $pattern = '~\{([a-z0-9_]+)\}~i';
        // Drop block elements in which every placeholder is empty.
        $text = preg_replace_callback('~<(p|li|div|h[1-6])\b[^>]*>.*?</\1>~is', function ($m) use ($pattern, $values) {
            if (!preg_match_all($pattern, $m[0], $found)) {
                return $m[0];
            }
            foreach ($found[1] as $name) {
                if (trim(strip_tags($values[strtolower($name)] ?? '')) !== '') {
                    return $m[0];
                }
            }
            return '';
        }, $text);
        return preg_replace_callback($pattern, function ($m) use ($values) {
            $key = strtolower($m[1]);
            return array_key_exists($key, $values) ? $values[$key] : $m[0];
        }, $text);
    }

    /**
     * Values for an issued certificate.
     *
     * @param \stdClass $user
     * @param \stdClass $issue
     * @return array
     */
    protected function get_issue_values(\stdClass $user, \stdClass $issue): array {
        $values = $this->get_user_values($user);
        // All certificate fields stored with the issue (course name, completion date, course custom fields ...).
        $data = json_decode((string)($issue->data ?? ''), true) ?: [];
        foreach ($data as $key => $value) {
            if (is_scalar($value)) {
                $values[strtolower($key)] = s((string)$value);
            }
        }
        foreach (issue_handler::create()->get_instance_data($issue->id, true) as $fielddata) {
            $key = strtolower($fielddata->get_field()->get('shortname'));
            $value = $fielddata->export_value();
            if ((string)$value !== '') {
                $values[$key] = (string)$value;
            }
        }
        $issuedate = !empty($issue->timecreated) ? (int)$issue->timecreated : time();
        $values['issuedate'] = $this->format_date($issuedate);
        $values['completiondate'] = $this->get_completion_date($user->id, (int)($issue->courseid ?? 0)) ?? $values['issuedate'];
        $values['coursesections'] = $this->get_sections_html((int)($issue->courseid ?? 0));
        return $values;
    }

    /**
     * Values for the preview (template editor, "Preview" button).
     *
     * @param \stdClass $user
     * @return array
     */
    protected function get_preview_values(\stdClass $user): array {
        $values = $this->get_user_values($user);
        $handler = issue_handler::create();
        // Fields like coursefullname are only registered on demand (mod_coursecertificate callback).
        $handler->create_custom_fields_if_not_exist();
        foreach ($handler->get_fields() as $field) {
            $value = $field->get_configdata_property('previewvalue');
            $values[strtolower($field->get('shortname'))] = s((string)($value ?: $field->get_formatted_name()));
        }
        $values['issuedate'] = $this->format_date(time());
        $values['completiondate'] = $values['issuedate'];
        $items = '';
        foreach ([1, 2, 3] as $i) {
            $items .= '<li>' . get_string('previewsection', 'certificateelement_flowtext', $i) . '</li>';
        }
        $values['coursesections'] = '<ul>' . $items . '</ul>';
        return $values;
    }

    /**
     * Learner placeholders.
     *
     * @param \stdClass $user
     * @return array
     */
    protected function get_user_values(\stdClass $user): array {
        return [
            'firstname' => s($user->firstname ?? ''),
            'lastname' => s($user->lastname ?? ''),
            'fullname' => s(fullname($user)),
        ];
    }

    /**
     * Course completion date of the user, or null if the course has no completion for them.
     *
     * @param int $userid
     * @param int $courseid
     * @return string|null
     */
    protected function get_completion_date(int $userid, int $courseid): ?string {
        global $DB;
        if (!$courseid) {
            return null;
        }
        $time = $DB->get_field('course_completions', 'timecompleted', ['course' => $courseid, 'userid' => $userid]);
        return $time ? $this->format_date((int)$time) : null;
    }

    /**
     * Date as dd.mm.yyyy (or the locale format for other languages).
     *
     * @param int $time
     * @return string
     */
    protected function format_date(int $time): string {
        return userdate($time, get_string('strftimedatefullshort', 'langconfig') === '%d.%m.%y'
            ? '%d.%m.%Y' : get_string('strftimedate', 'langconfig'));
    }

    /**
     * Bulleted list of the visible sections (except the general section) that contain activities.
     *
     * @param int $courseid
     * @return string
     */
    protected function get_sections_html(int $courseid): string {
        if (!$courseid) {
            return '';
        }
        try {
            $modinfo = get_fast_modinfo($courseid, -1);
        } catch (\moodle_exception $e) {
            return '';
        }
        $items = [];
        foreach ($modinfo->get_section_info_all() as $section) {
            if ($section->section == 0 || !$section->visible || empty($modinfo->sections[$section->section])) {
                continue;
            }
            // Skip sections that only hold the certificate itself.
            $cms = array_map(fn($cmid) => $modinfo->cms[$cmid]->modname, $modinfo->sections[$section->section]);
            if (!array_diff($cms, ['coursecertificate', 'label'])) {
                continue;
            }
            $items[] = '<li>' . s(get_section_name($courseid, $section)) . '</li>';
        }
        return $items ? '<ul>' . implode('', $items) . '</ul>' : '';
    }

    /**
     * Draw the HTML at the element position, reducing the font until it fits the maximum height.
     *
     * @param \pdf $pdf
     * @param string $html
     */
    protected function render_fitted($pdf, string $html): void {
        $config = $this->get_config();
        $page = $this->get_page()->to_record();
        $y = (float)$this->get_posy();
        $maxheight = (float)$config['maxheight'] ?: max(1, $page->height - $page->bottommargin - $y);
        $basesize = (float)$this->get_fontsize();
        $minsize = min($basesize, (float)$config['minfontsize']);

        $size = $basesize;
        while ($size > $minsize && $this->measure($pdf, $html, $size / $basesize) > $maxheight) {
            $size = max($minsize, $size - self::FONTSTEP);
        }
        $this->draw($pdf, $html, $size / $basesize);
    }

    /**
     * Height (mm) the HTML would take at the given scale.
     *
     * @param \pdf $pdf
     * @param string $html
     * @param float $scale
     * @return float
     */
    protected function measure($pdf, string $html, float $scale): float {
        $pdf->startTransaction();
        $startpage = $pdf->getPage();
        $this->draw($pdf, $html, $scale);
        $height = $pdf->GetY() - (float)$this->get_posy();
        if ($pdf->getPage() != $startpage) {
            // Overflowed onto a new page: definitely too high.
            $height = PHP_INT_MAX;
        }
        $pdf->rollbackTransaction(true);
        return $height;
    }

    /**
     * Draw the HTML (like element_helper::render_content, but with ln = 1 so that GetY() is the bottom).
     *
     * @param \pdf $pdf
     * @param string $html
     * @param float $scale factor for the element font size and all font sizes inside the HTML
     */
    protected function draw($pdf, string $html, float $scale): void {
        [$font, $attr] = element_helper::get_font($this);
        $pdf->setFont($font, $attr, $this->get_fontsize() * $scale);
        $colour = \TCPDF_COLORS::convertHTMLColorToDec($this->get_colour(), $colour);
        $pdf->SetTextColor($colour['R'], $colour['G'], $colour['B']);

        if ($scale != 1) {
            $html = preg_replace_callback('~font-size\s*:\s*([0-9.]+)\s*(pt|px|mm)~i', function ($m) use ($scale) {
                return 'font-size:' . round((float)$m[1] * $scale, 2) . $m[2];
            }, $html);
        }

        $page = $this->get_page()->to_record();
        $x = (float)$this->get_posx();
        $w = (float)$this->get_width();
        $align = 'L';
        if ($this->get_refpoint() == element_helper::CUSTOMCERT_REF_POINT_TOPRIGHT) {
            $align = 'R';
            $w = $w ?: ($x - $page->leftmargin);
            $x = $x - $w;
        } else if ($this->get_refpoint() == element_helper::CUSTOMCERT_REF_POINT_TOPCENTER) {
            $align = 'C';
            $w = $w ?: min($x - $page->leftmargin, $page->width - $page->rightmargin - $x) * 2;
            $x = $x - $w / 2;
        } else {
            $w = $w ?: max(0, $page->width - $page->rightmargin - $x);
        }
        $pdf->setCellPaddings(0, 0, 0, 0);
        $pdf->writeHTMLCell($w + 0.0001, 0, $x, (float)$this->get_posy(), $html, 0, 1, false, true, $align);
    }
}
