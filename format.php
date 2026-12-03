<?php
// This file is part of Moodle - http://moodle.org/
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
 * Question-bank exporter producing separate student and teacher documents.
 *
 * @package qformat_paperpractice
 * @copyright 2026 VLideas
 * @license https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Moodle question-format exporter. The standard export pipeline supplies each question.
defined('MOODLE_INTERNAL') || die();
require_once($CFG->dirroot . '/question/format.php');
require_once(__DIR__ . '/renderer.php');

/**
 * Export text-only multiple-choice questions through Moodle's normal export pipeline.
 *
 * @package qformat_paperpractice
 * @copyright 2026 VLideas
 * @license https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qformat_paperpractice extends qformat_default {
    /** @var array Normalized questions accumulated for this export. */
    private $items = [];

    /**
     * Whether this format imports question-bank content.
     *
     * @return bool Always false.
     */
    public function provide_import() {
        return false;
    }
    /**
     * Whether this format exports question-bank content.
     *
     * @return bool Always true.
     */
    public function provide_export() {
        return true;
    }
    /**
     * Get the extension of the generated archive.
     *
     * @return string File extension including its leading dot.
     */
    public function export_file_extension() {
        return '.zip';
    }
    /**
     * Get the MIME type of the generated archive.
     *
     * @return string Archive MIME type.
     */
    public function mime_type() {
        return 'application/zip';
    }

    /**
     * Normalize a question supplied by the core export pipeline.
     *
     * @param object $question Question with its answer options loaded.
     * @param int|null $contextid Context supplied by Moodle.
     * @return string|null Empty output for questions, or null for category markers.
     * @throws \moodle_exception When the question type is unsupported.
     */
    protected function writequestion($question, $contextid = null) {
        if (($question->qtype ?? '') === 'category') {
            return null;
        }
        if (($question->qtype ?? '') !== 'multichoice' || !isset($question->options->single)) {
            throw new \moodle_exception('unsupportedquestion', 'qformat_paperpractice');
        }
        $answers = [];
        foreach (($question->options->answers ?? []) as $answer) {
            $answers[] = ['text' => (string)($answer->answer ?? ''), 'fraction' => (float)($answer->fraction ?? 0)];
        }
        $this->items[] = ['type' => 'multichoice', 'text' => (string)($question->questiontext ?? ''),
            'single' => (bool)$question->options->single, 'answers' => $answers];
        return '';
    }

    /**
     * Assemble the accumulated questions into a two-document archive.
     *
     * @param string $content Intermediate output from the core export pipeline.
     * @return string Binary ZIP archive.
     * @throws \moodle_exception When no questions or a valid archive are available.
     */
    protected function presave_process($content) {
        if (!$this->items) {
            throw new \moodle_exception('noquestions', 'qformat_paperpractice');
        }
        if (!class_exists('ZipArchive')) {
            throw new \moodle_exception('missingzip', 'qformat_paperpractice');
        }
        $tmp = tempnam(make_temp_directory('qformat_paperpractice'), 'export');
        $zip = new \ZipArchive();
        if ($zip->open($tmp, \ZipArchive::OVERWRITE) !== true) {
            @unlink($tmp);
            throw new \moodle_exception('archiveerror', 'qformat_paperpractice');
        }
        try {
            $language = function_exists('current_language') ? current_language() : 'en';
            if (!in_array($language, ['en', 'it'], true)) {
                $language = 'en';
            }
            $labels = [];
            foreach (
                [
                'studentworksheet', 'teacherkey', 'chooseone', 'choosemultiple', 'storedfraction',
                'unsupportedcontent', 'invalidrenderrequest', 'invalidquestion', 'invalidanswer',
                ] as $identifier
            ) {
                $labels[$identifier] = get_string($identifier, 'qformat_paperpractice');
            }
            $zip->addFromString('student-worksheet.html', qformat_paperpractice_render($this->items, false, $labels, $language));
            $zip->addFromString('teacher-key.html', qformat_paperpractice_render($this->items, true, $labels, $language));
            $zip->close();
            $data = file_get_contents($tmp);
        } finally {
            @unlink($tmp);
        }
        if ($data === false) {
            throw new \moodle_exception('archiveerror', 'qformat_paperpractice');
        }
        return $data;
    }
}
