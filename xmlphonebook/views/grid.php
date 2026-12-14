<?php $escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<div class="container-fluid">
	<h1><?= _('XML Phonebook') ?></h1>
	<div class="well well-info">
		<?= _('Each rule lets an IP address or network read the selected Contact Manager groups. Any other address is refused. Point phones at this server\'s web port, path /xmlphonebook.') ?>
	</div>
	<?php if ($error !== null): ?>
		<div class="alert alert-danger"><?= $escape($error) ?></div>
	<?php endif; ?>
	<?php foreach ($rules as $rule): ?>
		<?php if ($rule->network->coversEveryAddress()): ?>
			<div class="alert alert-warning"><?= $escape(sprintf(_('Open access: the rule for %s lets anyone who can reach this server download its groups.'), $rule->network)) ?></div>
		<?php endif; ?>
	<?php endforeach; ?>
	<a class="btn btn-default" href="config.php?display=xmlphonebook&amp;view=form"><i class="fa fa-plus"></i> <?= _('Add rule') ?></a>
	<table class="table table-striped">
		<thead>
			<tr><th><?= _('IP or network') ?></th><th><?= _('Description') ?></th><th><?= _('Groups') ?></th><th><?= _('Actions') ?></th></tr>
		</thead>
		<tbody>
		<?php foreach ($rules as $rule): ?>
			<tr>
				<td><?= $escape($rule->network) ?></td>
				<td><?= $escape($rule->description) ?></td>
				<td><?= $escape(implode(', ', array_map(static fn (int $id): string => $groups[$id] ?? sprintf(_('Missing group %d'), $id), $rule->groupIds))) ?></td>
				<td>
					<form method="post" action="config.php?display=xmlphonebook">
						<a class="btn btn-default btn-sm" href="config.php?display=xmlphonebook&amp;view=form&amp;id=<?= $rule->id ?>"><?= _('Edit') ?></a>
						<input type="hidden" name="action" value="delete">
						<input type="hidden" name="id" value="<?= $rule->id ?>">
						<button type="submit" class="btn btn-danger btn-sm" onclick="return confirm(<?= $escape(json_encode(_('Delete this rule?'))) ?>)"><?= _('Delete') ?></button>
					</form>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>

	<h2><?= _('Settings') ?></h2>
	<form method="post" action="config.php?display=xmlphonebook">
		<input type="hidden" name="action" value="settings">
		<div class="form-group">
			<label for="contactOrder"><?= _('Contact order') ?></label>
			<select class="form-control" id="contactOrder" name="contactOrder">
				<option value="display_name"<?= $contactOrder->value === 'display_name' ? ' selected' : '' ?>><?= _('Display name (A-Z)') ?></option>
				<option value="original"<?= $contactOrder->value === 'original' ? ' selected' : '' ?>><?= _('Original') ?></option>
			</select>
			<p class="help-block"><?= _('Original keeps the order contacts were added to Contact Manager. Some phones sort the list themselves.') ?></p>
		</div>
		<div class="form-group">
			<label for="cacheMinutes"><?= _('Cache the XML for this many minutes (0 = off)') ?></label>
			<input class="form-control" type="number" id="cacheMinutes" name="cacheMinutes" min="0" max="1440" required value="<?= $cacheMinutes ?>">
			<p class="help-block"><?= _('While cached, contact changes are not served until it expires. Saving clears the cache.') ?></p>
		</div>
		<div class="form-group">
			<button type="submit" class="btn btn-primary"><?= _('Save') ?></button>
		</div>
	</form>

	<h2><?= _('Phones seen') ?></h2>
	<p><?= _('URLs end /phonebook_grandstream.xml, /phonebook_yealink.xml, /phonebook_cisco.xml, /phonebook_snom.xml, /phonebook_polycom.xml or /phonebook_zoiper.xml.') ?></p>
	<table class="table table-striped">
		<thead>
			<tr><th><?= _('IP address') ?></th><th><?= _('Last request') ?></th></tr>
		</thead>
		<tbody>
		<?php foreach ($clients as $client): ?>
			<tr>
				<td><?= $escape($client['ip']) ?></td>
				<td><?= $escape(date('Y-m-d H:i:s T', $client['seen'])) ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
