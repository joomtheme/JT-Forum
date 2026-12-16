<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use Joomla\CMS\Language\Text;
use JoomlaTR\Component\JtForum\Administrator\Helper\SupportFields;

\defined('_JEXEC') or die;

$fields = $displayData['fields'] ?? [];
$topic  = $displayData['topic'] ?? null;
$stored = SupportFields::stored($topic ?? []);
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$label  = static fn (string $name): string => Text::_('COM_JTFORUM_SUPPORT_' . strtoupper($name));

if (!$fields)
{
	return;
}

if (!isset($displayData['draft'])) :
	$details = array_intersect_key($stored, $fields);
	if ($details) : ?>
		<section class="jtforum-technical border rounded p-3 my-3" aria-labelledby="jtforum-technical-title">
			<h2 class="h6 mb-2" id="jtforum-technical-title"><?php echo $escape($label('details')); ?></h2>
			<dl class="row g-2 small mb-0">
				<?php foreach ($details as $name => $value) : ?>
					<div class="col-12 col-md-6">
						<dt><?php echo $escape($label($name)); ?></dt>
						<dd class="text-break mb-0"><?php echo $escape($value); ?></dd>
					</div>
				<?php endforeach; ?>
			</dl>
		</section>
	<?php endif; ?>
<?php else : ?>
	<fieldset class="jtforum-support border rounded px-3 pb-3 mb-3">
		<legend class="h6 float-none w-auto px-1"><?php echo $escape($label('details')); ?></legend>
		<div class="row g-3">
			<?php foreach ($fields as $name => $field) : ?>
				<?php
				$id       = 'jtforum-support-' . $name;
				$old      = $stored[$name] ?? '';
				$value    = $displayData['draft'][$name] ?? $old;
				$required = $field['required'] && ($topic === null || $old !== '');
				$options  = $field['options'];

				if ($options !== null && $old !== '' && !in_array($old, $options, true))
				{
					$options[] = $old;
				}
				?>
				<div class="col-12 col-md-6">
					<label class="form-label" for="<?php echo $id; ?>">
						<?php echo $escape($label($name)); ?>
						<?php if ($required) : ?><span aria-hidden="true">*</span><?php endif; ?>
					</label>
					<?php if ($options !== null) : ?>
						<select class="form-select" id="<?php echo $id; ?>" name="jform[support][<?php echo $name; ?>]"
							<?php echo $required ? ' required' : ''; ?>>
							<option value=""><?php echo $escape($label('choose')); ?></option>
							<?php foreach ($options as $option) : ?>
								<option value="<?php echo $escape($option); ?>"
									<?php echo $option === $value ? ' selected' : ''; ?>><?php echo $escape($option); ?></option>
							<?php endforeach; ?>
						</select>
					<?php else : ?>
						<input class="form-control" type="<?php echo $name === 'website' ? 'url' : 'text'; ?>"
							id="<?php echo $id; ?>" name="jform[support][<?php echo $name; ?>]"
							value="<?php echo $escape($value); ?>" maxlength="<?php echo (int) $field['limit']; ?>"
							<?php echo $required ? 'required' : ''; ?>
							<?php echo $name === 'website' ? 'aria-describedby="jtforum-website-help"' : ''; ?>>
						<?php if ($name === 'website') : ?>
							<div class="form-text" id="jtforum-website-help"><?php echo $escape($label('website_help')); ?></div>
						<?php endif; ?>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	</fieldset>
<?php endif; ?>
