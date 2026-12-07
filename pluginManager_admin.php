<?php
/**
 * Plugin Manager - Admin UI Pages
 */

/**
 * Generate plugin navigation bar
 *
 * @param string $currentPage Current page identifier
 * @return string HTML for navigation bar
 */
function pluginManager_getPluginNav(string $currentPage): string
{
	$pages = [
		'dashboard' => ['label' => t('Dashboard'), 'action' => 'pluginManager_adminDashboard'],
		'settings' => ['label' => t('Settings'), 'action' => 'pluginManager_adminSettings'],
		'help' => ['label' => t('Help'), 'action' => 'pluginManager_adminHelp'],
	];

	$html = '<nav aria-label="' . t('Plugin Manager navigation') . '"><div class="btn-group" role="group" style="margin-bottom:20px">';
	foreach ($pages as $key => $page) {
		$isActive = ($key === $currentPage);
		$btnClass = $isActive ? 'btn btn-primary' : 'btn btn-default';
		$ariaCurrent = $isActive ? ' aria-current="page"' : '';
		$html .= '<a href="?_pluginAction=' . urlencode($page['action']) . '" class="' . $btnClass . '"' . $ariaCurrent . '>' . $page['label'] . '</a>';
	}
	$html .= '</div></nav>';

	return $html;
}

/**
 * Dashboard page - Plugin overview and statistics
 */
function pluginManager_adminDashboard(): void
{
	$adminUI = [];

	$adminUI['PAGE_TITLE'] = [
		t("Plugins") => '?menu=admin&action=plugins',
		t("Plugin Manager"),
	];

	// Plugin navigation
	$content = pluginManager_getPluginNav('dashboard');

	// Render the same content as the homepage dashboard
	ob_start();
	pluginManager_renderHomeDashboard();
	$content .= ob_get_clean();

	$adminUI['CONTENT'] = $content;
	adminUI($adminUI);
}

/**
 * Settings page
 */
function pluginManager_adminSettings(): void
{
	$message = '';
	$messageType = 'info';

	// Load current settings
	$settings = pluginManager_loadSettings();

	// Handle form submission
	if (($_REQUEST['saveSettings'] ?? '')) {
		security_dieOnInvalidCsrfToken();

		// Update from form
		$settings['showInactivePlugins'] = ($_POST['showInactivePlugins'] ?? '0') === '1';
		$settings['showSystemPlugins'] = ($_POST['showSystemPlugins'] ?? '0') === '1';
		$settings['groupByStatus'] = ($_POST['groupByStatus'] ?? '0') === '1';
		$settings['groupUtilityPlugins'] = ($_POST['groupUtilityPlugins'] ?? '0') === '1';
		$settings['checkForUpdates'] = ($_POST['checkForUpdates'] ?? '0') === '1';
		$settings['compactView'] = ($_POST['compactView'] ?? '0') === '1';
		
		// Validate and save default sort order
		$validSorts = ['custom', 'alphabetical', 'author', 'lastUpdated'];
		$defaultSort = $_POST['defaultSortOrder'] ?? 'custom';
		if (in_array($defaultSort, $validSorts)) {
			$settings['defaultSortOrder'] = $defaultSort;
		}

		if (pluginManager_saveSettings($settings)) {
			$message = t('Settings saved successfully.');
			$messageType = 'success';
			$settings = pluginManager_loadSettings(); // Reload
		} else {
			$message = t('Error saving settings.');
			$messageType = 'danger';
		}
	}

	$adminUI = [];
	$adminUI['PAGE_TITLE'] = [
		t("Plugins") => '?menu=admin&action=plugins',
		t("Plugin Manager") => '?_pluginAction=pluginManager_adminDashboard',
		t("Settings"),
	];

	// Use adminUI form handling
	$adminUI['FORM'] = ['name' => 'settingsForm', 'autocomplete' => 'off'];
	$adminUI['HIDDEN_FIELDS'] = [
		['name' => 'saveSettings', 'value' => '1'],
		['name' => '_pluginAction', 'value' => 'pluginManager_adminSettings'],
	];
	$adminUI['BUTTONS'] = [
		['name' => '_action=save', 'label' => t('Save Settings')],
	];

	$content = '';
	$content .= pluginManager_getPluginNav('settings');

	// Display message if any
	if ($message) {
		$content .= '<div class="alert alert-' . $messageType . '" role="alert">' . htmlencode($message) . '</div>';
	}

	// Display Options
	$content .= '<div class="separator" style="margin-top:20px"><div>' . t('Display Options') . '</div></div>';

	$content .= '<div class="form-horizontal">';

	// Show Inactive Plugins
	$content .= '<div class="form-group">';
	$content .= '<div class="col-sm-3 control-label">' . t('Plugin Visibility') . '</div>';
	$content .= '<div class="col-sm-9">';
	$content .= '<div class="checkbox"><label for="field_showInactivePlugins">';
	$content .= '<input type="hidden" name="showInactivePlugins" value="0">';
	$checked = $settings['showInactivePlugins'] ? ' checked' : '';
	$content .= '<input type="checkbox" name="showInactivePlugins" id="field_showInactivePlugins" value="1"' . $checked . '> ';
	$content .= t('Show inactive plugins on dashboard');
	$content .= '</label></div>';
	$content .= '<p class="help-block">' . t('When unchecked, only active plugins will be displayed on the dashboard.') . '</p>';
	$content .= '</div></div>';

	// Show System Plugins
	$content .= '<div class="form-group">';
	$content .= '<div class="col-sm-3 control-label"></div>';
	$content .= '<div class="col-sm-9">';
	$content .= '<div class="checkbox"><label for="field_showSystemPlugins">';
	$content .= '<input type="hidden" name="showSystemPlugins" value="0">';
	$checked = $settings['showSystemPlugins'] ? ' checked' : '';
	$content .= '<input type="checkbox" name="showSystemPlugins" id="field_showSystemPlugins" value="1"' . $checked . '> ';
	$content .= t('Show system plugins on dashboard');
	$content .= '</label></div>';
	$content .= '<p class="help-block">' . t('When unchecked, system plugins will be hidden from the dashboard. System plugins are core CMS functionality located in the "_" prefixed directories.') . '</p>';
	$content .= '</div></div>';

	// Compact View
	$content .= '<div class="form-group">';
	$content .= '<div class="col-sm-3 control-label"></div>';
	$content .= '<div class="col-sm-9">';
	$content .= '<div class="checkbox"><label for="field_compactView">';
	$content .= '<input type="hidden" name="compactView" value="0">';
	$checked = $settings['compactView'] ? ' checked' : '';
	$content .= '<input type="checkbox" name="compactView" id="field_compactView" value="1"' . $checked . '> ';
	$content .= t('Compact view (hide descriptions)');
	$content .= '</label></div>';
	$content .= '<p class="help-block">' . t('When enabled, plugin descriptions will be hidden for a more condensed view.') . '</p>';
	$content .= '</div></div>';

	// Grouping Options
	$content .= '<div class="separator" style="margin-top:20px"><div>' . t('Grouping Options') . '</div></div>';

	// Group by Status
	$content .= '<div class="form-group">';
	$content .= '<div class="col-sm-3 control-label">' . t('Plugin Grouping') . '</div>';
	$content .= '<div class="col-sm-9">';
	$content .= '<div class="checkbox"><label for="field_groupByStatus">';
	$content .= '<input type="hidden" name="groupByStatus" value="0">';
	$checked = $settings['groupByStatus'] ? ' checked' : '';
	$content .= '<input type="checkbox" name="groupByStatus" id="field_groupByStatus" value="1"' . $checked . '> ';
	$content .= t('Group plugins by status (Active/Inactive)');
	$content .= '</label></div>';
	$content .= '<p class="help-block">' . t('When enabled, plugins will be separated into "Active" and "Inactive" sections.') . '</p>';
	$content .= '</div></div>';

	// Group Utility Plugins
	$content .= '<div class="form-group">';
	$content .= '<div class="col-sm-3 control-label"></div>';
	$content .= '<div class="col-sm-9">';
	$content .= '<div class="checkbox"><label for="field_groupUtilityPlugins">';
	$content .= '<input type="hidden" name="groupUtilityPlugins" value="0">';
	$checked = $settings['groupUtilityPlugins'] ? ' checked' : '';
	$content .= '<input type="checkbox" name="groupUtilityPlugins" id="field_groupUtilityPlugins" value="1"' . $checked . '> ';
	$content .= t('Group utility plugins separately');
	$content .= '</label></div>';
	$content .= '<p class="help-block">' . t('When enabled, utility plugins (those with only a Deactivate button and no admin pages) will be separated into their own "Utility Plugins" section. This takes precedence over status grouping.') . '</p>';
	$content .= '</div></div>';

	// Sorting Options
	$content .= '<div class="separator" style="margin-top:20px"><div>' . t('Sorting Options') . '</div></div>';

	// Default Sort Order
	$content .= '<div class="form-group">';
	$content .= '<div class="col-sm-3 control-label">' . t('Default Sort Order') . '</div>';
	$content .= '<div class="col-sm-9">';
	$content .= '<select name="defaultSortOrder" id="field_defaultSortOrder" class="form-control">';
	$sortOptions = [
		'custom' => t('Custom Order (Drag & Drop)'),
		'alphabetical' => t('Alphabetical'),
		'author' => t('Author'),
		'lastUpdated' => t('Last Updated'),
	];
	foreach ($sortOptions as $value => $label) {
		$selected = ($settings['defaultSortOrder'] === $value) ? ' selected' : '';
		$content .= '<option value="' . htmlencode($value) . '"' . $selected . '>' . htmlencode($label) . '</option>';
	}
	$content .= '</select>';
	$content .= '<p class="help-block">' . t('Default sort order for the dashboard. You can temporarily change the sort order using the dropdown on the dashboard page. Custom order allows you to drag and drop plugins to arrange them.') . '</p>';
	$content .= '</div></div>';

	// Plugin Updates Section
	$content .= '<div class="separator" style="margin-top:20px"><div>' . t('Plugin Updates') . '</div></div>';

	// Check for Updates
	$content .= '<div class="form-group">';
	$content .= '<div class="col-sm-3 control-label">' . t('Update Checking') . '</div>';
	$content .= '<div class="col-sm-9">';
	$content .= '<div class="checkbox"><label for="field_checkForUpdates">';
	$content .= '<input type="hidden" name="checkForUpdates" value="0">';
	$checked = $settings['checkForUpdates'] ? ' checked' : '';
	$content .= '<input type="checkbox" name="checkForUpdates" id="field_checkForUpdates" value="1"' . $checked . '> ';
	$content .= t('Check for plugin updates automatically');
	$content .= '</label></div>';
	$content .= '<p class="help-block">' . t('When enabled, the Plugin Manager will check for updates from the Interactive Tools plugin feed. Update checks are cached for 24 hours.') . '</p>';
	$content .= '</div></div>';

	$content .= '</div>'; // end form-horizontal

	$adminUI['CONTENT'] = $content;
	adminUI($adminUI);
}

/**
 * Help page
 */
function pluginManager_adminHelp(): void
{
	$adminUI = [];

	$adminUI['PAGE_TITLE'] = [
		t("Plugins") => '?menu=admin&action=plugins',
		t("Plugin Manager") => '?_pluginAction=pluginManager_adminDashboard',
		t("Help"),
	];

	$content = '';

	// Plugin navigation
	$content .= pluginManager_getPluginNav('help');

	// Overview Section
	$content .= '<div class="separator"><div>' . t('Overview') . '</div></div>';
	$content .= '<p>' . t('The Plugin Manager provides an enhanced dashboard for managing all your CMS Builder plugins from one central location.') . '</p>';
	$content .= '<p><strong>' . t('Features:') . '</strong></p>';
	$content .= '<ul>';
	$content .= '<li><strong>Plugin Dashboard</strong> - Visual grid displaying all installed plugins with status badges</li>';
	$content .= '<li><strong>Search & Filter</strong> - Search plugins by name, description, or author with real-time highlighting</li>';
	$content .= '<li><strong>Flexible Sorting</strong> - Sort alphabetically, by author, by last updated, or custom drag-and-drop order</li>';
	$content .= '<li><strong>Favorites</strong> - Star your most-used plugins to keep them at the top</li>';
	$content .= '<li><strong>Utility Plugins</strong> - Automatically group simple utility plugins separately</li>';
	$content .= '<li><strong>Compact View</strong> - Toggle compact view to hide descriptions and see more plugins at once</li>';
	$content .= '<li><strong>Direct Access</strong> - Quick links to each plugin\'s admin pages and settings</li>';
	$content .= '<li><strong>Plugin Statistics</strong> - Overview of total, active, inactive, utility, and system plugins</li>';
	$content .= '<li><strong>Update Notifications</strong> - Check for newer plugin versions automatically</li>';
	$content .= '</ul>';

	// Quick Start
	$content .= '<div class="separator"><div>' . t('Quick Start Guide') . '</div></div>';
	$content .= '<ol>';
	$content .= '<li><strong>' . t('Search') . '</strong> - Use the search bar at the top to find plugins by name, description, or author. Matching text will be highlighted in yellow.</li>';
	$content .= '<li><strong>' . t('Sort') . '</strong> - Use the "Sort by" dropdown to change how plugins are organized. Choose from Custom Order, Alphabetical, Author, or Last Updated.</li>';
	$content .= '<li><strong>' . t('Favorite') . '</strong> - Click the star icon on any plugin card to mark it as a favorite. Favorites always appear at the top regardless of sorting.</li>';
	$content .= '<li><strong>' . t('Compact View') . '</strong> - Toggle the "Compact View" checkbox to hide plugin descriptions and see more cards at once.</li>';
	$content .= '<li><strong>' . t('Drag & Drop') . '</strong> - When "Custom Order" is selected, you can drag and drop plugin cards to arrange them however you like.</li>';
	$content .= '<li><strong>' . t('Activate/Deactivate') . '</strong> - Click the green Activate or red Deactivate button on any plugin card to change its status.</li>';
	$content .= '</ol>';

	// Configuration Section
	$content .= '<div class="separator"><div>' . t('Configuration') . '</div></div>';
	$content .= '<p>All settings are configured through <strong>Plugins &gt; Plugin Manager &gt; Settings</strong>.</p>';
	$content .= '<div class="table-responsive">';
	$content .= '<table class="table table-striped">';
	$content .= '<thead><tr><th>' . t('Setting') . '</th><th>' . t('Description') . '</th><th>' . t('Default') . '</th></tr></thead>';
	$content .= '<tbody>';
	$content .= '<tr><td>Show inactive plugins</td><td>Display inactive plugins on dashboard</td><td>Enabled</td></tr>';
	$content .= '<tr><td>Show system plugins</td><td>Display system/core plugins on dashboard</td><td>Enabled</td></tr>';
	$content .= '<tr><td>Compact view</td><td>Hide plugin descriptions for condensed display</td><td>Disabled</td></tr>';
	$content .= '<tr><td>Group by status</td><td>Separate plugins into Active/Inactive sections</td><td>Disabled</td></tr>';
	$content .= '<tr><td>Group utility plugins</td><td>Separate utility plugins into their own section</td><td>Enabled</td></tr>';
	$content .= '<tr><td>Default sort order</td><td>How plugins are sorted by default</td><td>Custom Order</td></tr>';
	$content .= '<tr><td>Check for updates</td><td>Automatically check RSS feeds for newer versions</td><td>Enabled</td></tr>';
	$content .= '</tbody></table>';
	$content .= '</div>';

	// Features Detail
	$content .= '<div class="separator" style="margin-top:25px"><div>' . t('Features in Detail') . '</div></div>';
	
	$content .= '<p><strong>Search & Highlighting:</strong></p>';
	$content .= '<ul>';
	$content .= '<li>Search across plugin names, descriptions, authors, and versions</li>';
	$content .= '<li>Matching text is highlighted in yellow for easy scanning</li>';
	$content .= '<li>Click "Show All" button to clear search and return to full list</li>';
	$content .= '<li>Search query persists when changing sort order</li>';
	$content .= '</ul>';

	$content .= '<p><strong>Flexible Sorting:</strong></p>';
	$content .= '<ul>';
	$content .= '<li><strong>Custom Order:</strong> Drag and drop cards to arrange them. Order is saved automatically.</li>';
	$content .= '<li><strong>Alphabetical:</strong> Sort plugins A-Z by name (respects grouping settings)</li>';
	$content .= '<li><strong>Author:</strong> Group plugins by author, then alphabetically by name</li>';
	$content .= '<li><strong>Last Updated:</strong> Newest modifications first, helpful for tracking recent changes</li>';
	$content .= '<li>Sort order can be changed temporarily with dropdown, or set permanently in Settings</li>';
	$content .= '</ul>';

	$content .= '<p><strong>Favorites System:</strong></p>';
	$content .= '<ul>';
	$content .= '<li>Star icon on each plugin card to mark as favorite (gold when favorited, gray when not)</li>';
	$content .= '<li>Favorites always appear in their own section at the top of the dashboard</li>';
	$content .= '<li>Favorites remain at top regardless of sort order or grouping settings</li>';
	$content .= '<li>Great for keeping your most-used plugins easily accessible</li>';
	$content .= '</ul>';

	$content .= '<p><strong>Utility Plugins:</strong></p>';
	$content .= '<ul>';
	$content .= '<li>Automatically detects plugins with no admin pages (only Deactivate button)</li>';
	$content .= '<li>Groups these simple utility plugins into their own section</li>';
	$content .= '<li>Helps distinguish full-featured plugins from simple add-ons</li>';
	$content .= '<li>Can be disabled in Settings if you prefer not to separate them</li>';
	$content .= '</ul>';

	$content .= '<p><strong>Plugin Cards:</strong></p>';
	$content .= '<ul>';
	$content .= '<li>Visual cards with status badges (Active, Inactive, System, Utility)</li>';
	$content .= '<li>Display plugin name, version, author, and description</li>';
	$content .= '<li>Last Modified date for tracking recent updates</li>';
	$content .= '<li>Action buttons for each plugin\'s admin pages (Dashboard, Settings, etc.)</li>';
	$content .= '<li>Update notification badges when newer versions available</li>';
	$content .= '<li>Activate/Deactivate buttons with confirmation dialogs</li>';
	$content .= '</ul>';

	$content .= '<p><strong>Update Checking:</strong></p>';
	$content .= '<ul>';
	$content .= '<li>Checks the Interactive Tools plugin feed</li>';
	$content .= '<li>Update badges displayed on plugin cards when newer versions available</li>';
	$content .= '<li>24-hour cache to minimize external requests</li>';
	$content .= '<li>Can be disabled in Settings</li>';
	$content .= '</ul>';

	// Requirements Section
	$content .= '<div class="separator"><div>' . t('Requirements') . '</div></div>';
	$content .= '<ul>';
	$content .= '<li>CMS Builder 3.50 or higher</li>';
	$content .= '<li>PHP 7.1 or higher (for nullable type hints)</li>';
	$content .= '<li>Write access to plugin directory (for settings.json)</li>';
	$content .= '<li>JavaScript enabled for interactive features</li>';
	$content .= '<li>External CDN access for SortableJS (for drag-and-drop)</li>';
	$content .= '</ul>';

	// Troubleshooting
	$content .= '<div class="separator" style="margin-top:30px"><div>' . t('Troubleshooting') . '</div></div>';
	$content .= '<p><strong>Settings Not Saving</strong></p>';
	$content .= '<ul>';
	$content .= '<li>Check write permissions on the <code>pluginManager</code> folder</li>';
	$content .= '<li>Verify <code>pluginManager_settings.json</code> is writable</li>';
	$content .= '<li>Check PHP error logs for permission issues</li>';
	$content .= '</ul>';
	$content .= '<p><strong>Search Not Working</strong></p>';
	$content .= '<ul>';
	$content .= '<li>Verify JavaScript is enabled in your browser</li>';
	$content .= '<li>Try clearing browser cache and reload</li>';
	$content .= '<li>Check for JavaScript errors in browser console</li>';
	$content .= '</ul>';
	$content .= '<p><strong>Drag and Drop Not Working</strong></p>';
	$content .= '<ul>';
	$content .= '<li>Ensure "Custom Order" is selected in sort dropdown</li>';
	$content .= '<li>Verify JavaScript is enabled in your browser</li>';
	$content .= '<li>Check that SortableJS CDN is accessible</li>';
	$content .= '<li>Try clearing browser cache and reload</li>';
	$content .= '</ul>';
	$content .= '<p><strong>Favorites Not Saving</strong></p>';
	$content .= '<ul>';
	$content .= '<li>Check write permissions on plugin directory</li>';
	$content .= '<li>Verify settings file can be updated</li>';
	$content .= '<li>Look for JavaScript errors in browser console</li>';
	$content .= '</ul>';

	// Support
	$content .= '<div class="separator"><div>' . t('Version Information') . '</div></div>';
	$content .= '<p><strong>Version:</strong> ' . htmlencode($GLOBALS['PLUGINMANAGER_VERSION']) . '</p>';
	$content .= '<p><strong>Author:</strong> <a href="https://www.sagentic.com" target="_blank" rel="noopener">Sagentic Web Design <span class="sr-only">' . t('(opens in new tab)') . '</span></a></p>';

	$adminUI['CONTENT'] = $content;
	adminUI($adminUI);
}
