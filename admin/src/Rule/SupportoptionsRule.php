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
use JoomlaTR\Component\JtForum\Administrator\Helper\SupportFields;

\defined('_JEXEC') or die;

/**
 * Validate the mode and its sibling list together, even when the list is empty.
 *
 * @since  1.1.0
 */
final class SupportoptionsRule extends FormRule
{
	/**
	 * Check the list for the selected version field.
	 *
	 * @param   \SimpleXMLElement  $element  Field definition.
	 * @param   mixed              $value    Selected mode.
	 * @param   string|null        $group    Category parameter group.
	 * @param   Registry|null      $input    Submitted parameters.
	 * @param   Form|null          $form     Category form.
	 *
	 * @return  boolean
	 *
	 * @since   1.1.0
	 */
	public function test(\SimpleXMLElement $element, $value, $group = null, ?Registry $input = null, ?Form $form = null): bool
	{
		if ($value === 'off')
		{
			return true;
		}

		$lines = $input?->get($group . '.' . $element['name'] . '_options', '');

		if (!in_array($value, ['required', 'optional'], true) || !is_string($lines) || mb_strlen($lines) > 4000)
		{
			return false;
		}

		$options = SupportFields::choices($lines);

		foreach ($options as $option)
		{
			if (mb_strlen($option) > 80 || preg_match('/[\x00-\x1f\x7f]/', $option))
			{
				return false;
			}
		}

		return (bool) $options;
	}
}
