<?php declare(strict_types = 0);
/**
 * Quick maintenance — Zabbix frontend module.
 * Copyright (C) 2026 Sander Slot
 *
 * Licensed under the GNU Affero General Public License v3.0 or later.
 * See the LICENSE file in the project root, or <https://www.gnu.org/licenses/>.
 *
 * Module entry point: registers the "Quick maintenance" menu item.
 */

namespace Modules\MaintenanceToggle;

use APP;
use CMenuItem;
use CWebUser;
use Zabbix\Core\CModule;

class Module extends CModule {

	public const NAME_PREFIX = 'Quick maintenance: ';

	public function init(): void {
		if (!CWebUser::isLoggedIn() || !APP::Component()->has('menu.main')) {
			return;
		}

		$data_collection = APP::Component()->get('menu.main')->find(_('Data collection'));

		if ($data_collection !== null) {
			$data_collection->getSubMenu()->insertAfter(_('Maintenance'),
				(new CMenuItem(_('Quick maintenance')))->setAction('maintenancetoggle.list')
			);
		}
	}
}
