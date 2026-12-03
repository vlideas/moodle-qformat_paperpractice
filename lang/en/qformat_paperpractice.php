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
 * English strings for the Paper practice question format.
 *
 * @package qformat_paperpractice
 * @copyright 2026 VLideas
 * @license https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'Paper practice (student sheet + teacher key)';
$string['pluginname_help'] = 'Exports text-only multiple-choice questions into one ZIP containing a student worksheet and a separate teacher key.';
$string['pluginname_link'] = 'question/format/paperpractice';
$string['unsupportedquestion'] = 'Only multiple-choice questions are supported; no export was created.';
$string['noquestions'] = 'No supported multiple-choice questions were found.';
$string['missingzip'] = 'PHP ZipArchive is required to create the export.';
$string['archiveerror'] = 'The export archive could not be created.';
$string['privacy:metadata'] = 'This plugin stores no personal data.';

$string['studentworksheet'] = 'Practice worksheet';
$string['teacherkey'] = 'Teacher key';
$string['chooseone'] = 'Choose one answer.';
$string['choosemultiple'] = 'You may choose more than one answer.';
$string['storedfraction'] = 'stored fraction:';
$string['unsupportedcontent'] = 'Unsupported media, formula or rich-text meaning; export was not generated.';
$string['invalidrenderrequest'] = 'A supported language and at least one question are required.';
$string['invalidquestion'] = 'Only complete text multiple-choice questions are supported.';
$string['invalidanswer'] = 'Invalid answer or stored fraction.';
