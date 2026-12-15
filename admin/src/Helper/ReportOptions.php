<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Administrator\Helper;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** Keep the stored reason codes independent of their translated display labels. */
final class ReportOptions
{
    private const BUILT_IN = ['spam', 'abuse', 'other'];

    public static function text(string $field): string
    {
        $value = ComponentHelper::getParams('com_jtforum')->get('report_' . $field);
        if (is_string($value) && trim($value) !== '') {
            return trim($value);
        }

        return Text::_($field === 'button' ? 'COM_JTFORUM_REPORT' : 'COM_JTFORUM_REPORT_' . strtoupper($field));
    }

    public static function reasons(): array
    {
        $reasons = [];
        foreach (self::BUILT_IN as $code) {
            $reasons[$code] = self::text($code);
        }

        $extra = ComponentHelper::getParams('com_jtforum')->get('report_extra', []);
        return $reasons + self::extraReasons((array) $extra);
    }

    public static function extraReasons(array $rows): array
    {
        $reasons = [];
        foreach (array_slice($rows, 0, 12) as $row) {
            $row = (array) $row;
            $code = $row['code'] ?? '';
            $label = $row['label'] ?? '';
            if (!is_string($code) || !preg_match('/^[a-z][a-z0-9_]{0,15}$/D', $code)
                || in_array($code, self::BUILT_IN, true) || isset($reasons[$code])
                || !is_string($label) || trim($label) === '' || mb_strlen(trim($label), 'UTF-8') > 80) {
                continue;
            }

            $reasons[$code] = trim($label);
        }

        return $reasons;
    }
}
