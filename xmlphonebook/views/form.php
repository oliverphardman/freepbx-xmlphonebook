<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$selected = array_map('intval', (array) ($values['groups'] ?? []));
?>
<div class="container-fluid">
	<h1><?= $id > 0 ? _('Edit rule') : _('Add rule') ?></h1>
	<?php if ($error !== null): ?>
		<div class="alert alert-danger"><?= $escape($error) ?></div>
	<?php endif; ?>
	<form method="post" action="config.php?display=xmlphonebook">
		<input type="hidden" name="action" value="save">
		<input type="hidden" name="id" value="<?= $id ?>">
		<div class="form-group">
			<label for="network"><?= _('IP address or network') ?></label>
			<input class="form-control" id="network" name="network" required maxlength="43" placeholder="10.20.0.50 or 10.20.0.0/24" value="<?= $escape($values['network'] ?? '') ?>">
			<p class="help-block"><?= _('Use 0.0.0.0/0 (IPv4) or ::/0 (IPv6) to let any address read the selected groups.') ?></p>
		</div>
		<div class="form-group">
			<label for="description"><?= _('Description') ?></label>
			<input class="form-control" id="description" name="description" maxlength="100" value="<?= $escape($values['description'] ?? '') ?>">
		</div>
		<fieldset class="form-group">
			<legend><?= _('Visible contact groups') ?></legend>
			<?php foreach ($groups as $groupId => $name): ?>
				<div class="checkbox">
					<label><input type="checkbox" name="groups[]" value="<?= $groupId ?>"<?= in_array($groupId, $selected, true) ? ' checked' : '' ?>> <?= $escape($name) ?></label>
				</div>
			<?php endforeach; ?>
		</fieldset>
		<button type="submit" class="btn btn-primary"><?= _('Save') ?></button>
		<a class="btn btn-default" href="config.php?display=xmlphonebook"><?= _('Cancel') ?></a>
	</form>
</div>
