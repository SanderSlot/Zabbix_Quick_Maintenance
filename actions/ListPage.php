<?php declare(strict_types = 0);
/**
 * Quick maintenance — Zabbix frontend module.
 * Copyright (C) 2026 Sander Slot
 *
 * Licensed under the GNU Affero General Public License v3.0 or later.
 * See the LICENSE file in the project root, or <https://www.gnu.org/licenses/>.
 *
 * Shows the "start a window" form and the list of currently active windows.
 */

namespace Modules\MaintenanceToggle\Actions;

use API;
use CCsrfTokenHelper;
use CController;
use CControllerResponseData;
use Modules\MaintenanceToggle\Module;

class ListPage extends CController {

	protected function init(): void {
		$this->disableCsrfValidation();
	}

	protected function checkInput(): bool {
		return true;
	}

	protected function checkPermissions(): bool {
		return $this->getUserType() >= USER_TYPE_ZABBIX_USER;
	}

	protected function doAction(): void {
		$maintenances = API::Maintenance()->get([
			'output' => ['maintenanceid', 'name', 'active_till'],
			'selectHostGroups' => ['groupid', 'name'],
			'selectHosts' => ['hostid', 'name'],
			'search' => ['name' => Module::NAME_PREFIX],
			'startSearch' => true
		]);

		usort($maintenances, static fn(array $a, array $b): int => $a['active_till'] <=> $b['active_till']);

		$this->setResponse(new CControllerResponseData([
			'maintenances' => $maintenances,
			'csrf_token' => CCsrfTokenHelper::get('maintenancetoggle.toggle')
		]));
	}
}
