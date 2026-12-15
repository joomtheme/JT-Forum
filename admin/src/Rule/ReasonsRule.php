<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Administrator\Rule;

use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormRule;
use Joomla\Registry\Registry;
use JoomlaTR\Component\JtForum\Administrator\Helper\ReportOptions;

\defined('_JEXEC') or die;

/** Reject the entire edit if any reason would be dropped or overwrite another. */
final class ReasonsRule extends FormRule
{
    public function test(\SimpleXMLElement $element, $value, $group = null, ?Registry $input = null, ?Form $form = null): bool
    {
        // Joomla's Registry can supply the keyed rows as an object.
        $rows = (array) $value;

        return count(ReportOptions::extraReasons($rows)) === count($rows);
    }
}
