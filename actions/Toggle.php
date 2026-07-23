<?php declare(strict_types = 0);
/**
 * Quick maintenance — Zabbix frontend module.
 * Copyright (C) 2026 Sander Slot
 *
 * Licensed under the GNU Affero General Public License v3.0 or later.
 * See the LICENSE file in the project root, or <https://www.gnu.org/licenses/>.
 *
 * Starts a new maintenance window for one or more host groups and/or hosts, or ends an existing one, then
 * redirects back to the list page.
 */

namespace Modules\MaintenanceToggle\Actions;

use API;
use CController;
use CControllerResponseRedirect;
use CMessageHelper;
use CRoleHelper;
use CUrl;
use CWebUser;
use Modules\MaintenanceToggle\Module;

class Toggle extends CController {

	private const ALLOWED_DURATIONS = [1, 2, 3, 4, 5, 6];

	protected function checkInput(): bool {
		$fields = [
			'groupids' =>		'array_id',
			'hostids' =>		'array_id',
			'duration' =>		'in '.implode(',', self::ALLOWED_DURATIONS),
			'maintenanceid' =>	'id'
		];

		$ret = $this->validateInput($fields);

		if ($ret && !$this->hasInput('maintenanceid') && !$this->hasInput('groupids') && !$this->hasInput('hostids')) {
			error(_('No host groups or hosts selected.'));
			$ret = false;
		}

		if (!$ret) {
			CMessageHelper::setErrorTitle(_('Invalid request.'));
			$this->setResponse(new CControllerResponseRedirect(
				(new CUrl('zabbix.php'))->setArgument('action', 'maintenancetoggle.list')
			));
		}

		return $ret;
	}

	protected function checkPermissions(): bool {
		return $this->checkAccess(CRoleHelper::UI_CONFIGURATION_MAINTENANCE)
			&& $this->checkAccess(CRoleHelper::ACTIONS_EDIT_MAINTENANCE);
	}

	protected function doAction(): void {
		$response = new CControllerResponseRedirect(
			(new CUrl('zabbix.php'))->setArgument('action', 'maintenancetoggle.list')
		);

		if ($this->hasInput('maintenanceid')) {
			$this->end($this->getInput('maintenanceid'));
		}
		else {
			$this->start(
				$this->getInput('groupids', []),
				$this->getInput('hostids', []),
				(int) $this->getInput('duration', 1)
			);
		}

		$this->setResponse($response);
	}

	private function end(string $maintenanceid): void {
		$maintenances = API::Maintenance()->get([
			'output' => ['maintenanceid', 'name'],
			'maintenanceids' => [$maintenanceid]
		]);

		if (!$maintenances) {
			CMessageHelper::setErrorTitle(_('Maintenance window not found, or no permissions to end it.'));

			return;
		}

		if (API::Maintenance()->delete([$maintenanceid])) {
			CMessageHelper::setSuccessTitle(_s('Maintenance "%1$s" ended.', $maintenances[0]['name']));
		}
		else {
			CMessageHelper::setErrorTitle(_('Cannot end maintenance'));
		}
	}

	private function start(array $groupids, array $hostids, int $duration): void {
		$group_names = [];
		$host_names = [];

		if ($groupids) {
			$groups = API::HostGroup()->get([
				'output' => ['groupid', 'name'],
				'groupids' => $groupids,
				'editable' => true
			]);

			if (count($groups) !== count(array_unique($groupids))) {
				CMessageHelper::setErrorTitle(_('No permissions to one or more of the selected host groups.'));

				return;
			}

			$group_names = array_column($groups, 'name');
			natcasesort($group_names);
		}

		if ($hostids) {
			$hosts = API::Host()->get([
				'output' => ['hostid', 'name'],
				'hostids' => $hostids,
				'editable' => true
			]);

			if (count($hosts) !== count(array_unique($hostids))) {
				CMessageHelper::setErrorTitle(_('No permissions to one or more of the selected hosts.'));

				return;
			}

			$host_names = array_column($hosts, 'name');
			natcasesort($host_names);
		}

		$since = time();
		$till = $since + $duration * SEC_PER_HOUR;
		$scope_names = array_merge($group_names, $host_names);

		$result = API::Maintenance()->create([
			'name' => Module::NAME_PREFIX.implode(', ', $scope_names).' ('.date('Y-m-d H:i:s', $since).')',
			'maintenance_type' => MAINTENANCE_TYPE_NORMAL,
			'description' => _s('Started from the Quick maintenance page by %1$s.', CWebUser::$data['username']),
			'active_since' => $since,
			'active_till' => $till,
			'groups' => array_map(static fn(string $groupid): array => ['groupid' => $groupid], $groupids),
			'hosts' => array_map(static fn(string $hostid): array => ['hostid' => $hostid], $hostids),
			'tags_evaltype' => MAINTENANCE_TAG_EVAL_TYPE_AND_OR,
			'tags' => [],
			'timeperiods' => [[
				'timeperiod_type' => TIMEPERIOD_TYPE_ONETIME,
				'start_date' => $since,
				'period' => $till - $since
			]]
		]);

		if ($result) {
			CMessageHelper::setSuccessTitle(_s('Maintenance started for %1$s.', implode(', ', $scope_names)));
		}
		else {
			CMessageHelper::setErrorTitle(_('Cannot start maintenance'));
		}
	}
}
