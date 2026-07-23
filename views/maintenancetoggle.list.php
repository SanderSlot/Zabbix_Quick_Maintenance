<?php declare(strict_types = 0);
/**
 * Quick maintenance — Zabbix frontend module.
 * Copyright (C) 2026 Sander Slot
 *
 * Licensed under the GNU Affero General Public License v3.0 or later.
 * See the LICENSE file in the project root, or <https://www.gnu.org/licenses/>.
 *
 * Page view: the "start a window" form and the list of currently active windows.
 *
 * @var CView $this
 * @var array $data
 */

$group_multiselect = (new CMultiSelect([
	'name' => 'groupids[]',
	'object_name' => 'hostGroup',
	'data' => [],
	'popup' => [
		'parameters' => [
			'srctbl' => 'host_groups',
			'srcfld1' => 'groupid',
			'dstfrm' => 'maintenancetoggle_form',
			'dstfld1' => 'groupids_',
			'editable' => true
		]
	]
]))
	->setId('groupids_')
	->setWidth(ZBX_TEXTAREA_MEDIUM_WIDTH);

$host_multiselect = (new CMultiSelect([
	'name' => 'hostids[]',
	'object_name' => 'hosts',
	'data' => [],
	'popup' => [
		'parameters' => [
			'srctbl' => 'hosts',
			'srcfld1' => 'hostid',
			'dstfrm' => 'maintenancetoggle_form',
			'dstfld1' => 'hostids_',
			'editable' => true
		]
	]
]))
	->setId('hostids_')
	->setWidth(ZBX_TEXTAREA_MEDIUM_WIDTH);

$duration_select = (new CTag('select', true))
	->setId('duration')
	->setAttribute('name', 'duration');

foreach ([1, 2, 3, 4, 5, 6] as $hours) {
	$duration_select->addItem(
		(new CTag('option', true, _n('%1$s hour', '%1$s hours', $hours)))->setAttribute('value', $hours)
	);
}

$start_form = (new CForm('post'))
	->setName('maintenancetoggle_form')
	->addVar('action', 'maintenancetoggle.toggle')
	->addVar(CCsrfTokenHelper::CSRF_TOKEN_NAME, $data['csrf_token'])
	->addItem(
		(new CFormGrid())
			->addItem([
				new CLabel(_('Host groups'), 'groupids__ms'),
				new CFormField($group_multiselect)
			])
			->addItem([
				new CLabel(_('Hosts'), 'hostids__ms'),
				new CFormField($host_multiselect)
			])
			->addItem(
				new CFormField((new CLabel(_('At least one host group or host must be selected.')))->setAsteriskMark())
			)
			->addItem([
				new CLabel(_('Duration'), 'duration'),
				new CFormField($duration_select)
			])
			->addItem([
				null,
				new CFormField(new CSubmitButton(_('Start maintenance')))
			])
	);

$table = (new CTableInfo())
	->setHeader([_('Host groups'), _('Hosts'), _('Active until'), ''])
	->setNoDataMessage(_('No active maintenance windows.'));

foreach ($data['maintenances'] as $maintenance) {
	$group_names = array_column($maintenance['hostgroups'], 'name');
	natcasesort($group_names);

	$host_names = array_column($maintenance['hosts'], 'name');
	natcasesort($host_names);

	$end_form = (new CForm('post'))
		->addVar('action', 'maintenancetoggle.toggle')
		->addVar('maintenanceid', $maintenance['maintenanceid'])
		->addVar(CCsrfTokenHelper::CSRF_TOKEN_NAME, $data['csrf_token'])
		->addItem((new CSubmitButton(_('End maintenance')))->addClass(ZBX_STYLE_BTN_ALT));

	$table->addRow([
		$group_names ? implode(', ', $group_names) : '',
		$host_names ? implode(', ', $host_names) : '',
		zbx_date2str(DATE_TIME_FORMAT, $maintenance['active_till']),
		$end_form
	]);
}

(new CHtmlPage())
	->setTitle(_('Quick maintenance'))
	->addItem($start_form)
	->addItem(
		(new CDiv([
			(new CTag('h4', true, _('Active maintenance windows'))),
			$table
		]))->addStyle('margin-top: 20px;')
	)
	->show();
