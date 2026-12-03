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
 * Text-only worksheet and teacher-key rendering.
 *
 * @package qformat_paperpractice
 * @copyright 2026 VLideas
 * @license https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Convert supported question markup to escaped plain text.
 *
 * @param string $html Question or answer text from Moodle.
 * @param array $labels Localized strings provided by the Moodle adapter.
 * @return string Escaped text retaining line boundaries.
 * @throws InvalidArgumentException When rich content cannot be represented faithfully.
 */
function qformat_paperpractice_text(string $html, array $labels): string {
    // Keep the text-only promise explicit: never silently flatten markup that carries
    // mathematical, tabular, emphasis, or link meaning.
    if (
        preg_match(
            '~<(?:img|script|style|iframe|object|embed|svg|math|audio|video|table|thead|tbody|tr|td|th|sup|sub|strong|b|em|i|a)\b'
            . '|@@PLUGINFILE@@|\\\\\(|\\\\\[|\$\$~i',
            $html
        )
    ) {
        throw new InvalidArgumentException($labels['unsupportedcontent']);
    }
    $html = preg_replace('~<br\s*/?>|</(?:p|div|li|h[1-6])>~i', "\n", $html);
    return htmlspecialchars(
        trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}
/**
 * Render a printable worksheet or its separate teacher key.
 *
 * @param array $questions Normalized multiple-choice questions.
 * @param bool $key Whether to include stored grading fractions.
 * @param array $labels Localized strings provided by the Moodle adapter.
 * @param string $language Supported output language code.
 * @return string Complete HTML document.
 * @throws InvalidArgumentException When question data or language is unsupported.
 */
function qformat_paperpractice_render(array $questions, bool $key, array $labels, string $language = 'en'): string {
    if (!in_array($language, ['en', 'it'], true) || !$questions) {
        throw new InvalidArgumentException($labels['invalidrenderrequest']);
    }
    $title = htmlspecialchars($labels[$key ? 'teacherkey' : 'studentworksheet'], ENT_QUOTES, 'UTF-8');
    $result = '<!doctype html><html lang="' . $language . '"><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1"><title>' . $title . '</title>';
    $result .= '<style>body{font:18px/1.5 system-ui;max-width:760px;margin:2rem auto;padding:1rem}'
        . 'section{break-inside:avoid;margin:2rem 0}.text{white-space:pre-wrap}li{margin:.5rem 0}'
        . '@media print{body{margin:0;font-size:12pt}}</style><body><h1>' . $title . '</h1>';
    foreach (array_values($questions) as $index => $question) {
        if (
            ($question['type'] ?? '') !== 'multichoice' || !isset($question['single']) || !is_bool($question['single'])
            || empty($question['answers']) || count($question['answers']) < 2
        ) {
            throw new InvalidArgumentException($labels['invalidquestion']);
        }
        $instruction = htmlspecialchars($labels[$question['single'] ? 'chooseone' : 'choosemultiple'], ENT_QUOTES, 'UTF-8');
        $result .= '<section><h2>' . ($index + 1) . '</h2><p class="text">'
            . qformat_paperpractice_text((string)$question['text'], $labels) . '</p><p>' . $instruction . '</p><ol type="A">';
        foreach ($question['answers'] as $answer) {
            if (
                !isset($answer['text'], $answer['fraction']) || !is_numeric($answer['fraction'])
                || !is_finite((float)$answer['fraction']) || (float)$answer['fraction'] < -1 || (float)$answer['fraction'] > 1
            ) {
                throw new InvalidArgumentException($labels['invalidanswer']);
            }
            $result .= '<li><span class="text">' . qformat_paperpractice_text((string)$answer['text'], $labels) . '</span>';
            if ($key) {
                $fraction = htmlspecialchars((string)round((float)$answer['fraction'] * 100, 5), ENT_QUOTES, 'UTF-8');
                $result .= ' <strong>(' . htmlspecialchars($labels['storedfraction'], ENT_QUOTES, 'UTF-8')
                    . ' ' . $fraction . '%)</strong>';
            }
            $result .= '</li>';
        }
        $result .= '</ol></section>';
    }
    return $result . '</body></html>';
}
