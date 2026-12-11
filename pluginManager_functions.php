<?php

/**
 * Plugin Manager - Helper Functions
 */

/**
 * Load plugin settings from JSON file
 *
 * @return array Settings array
 */
function pluginManager_loadSettings(): array
{
	$file = __DIR__ . '/pluginManager_settings.json';
	$defaults = pluginManager_getDefaultSettings();

	if (!file_exists($file)) {
		pluginManager_saveSettings($defaults);
		return $defaults;
	}

	$json = file_get_contents($file);
	$settings = json_decode($json, true);

	return array_merge($defaults, $settings ?: []);
}

/**
 * Save plugin settings to JSON file
 *
 * @param array $settings Settings to save
 * @return bool Success status
 */
function pluginManager_saveSettings(array $settings): bool
{
	$file = __DIR__ . '/pluginManager_settings.json';
	$json = json_encode($settings, JSON_PRETTY_PRINT);
	return file_put_contents($file, $json) !== false;
}

/**
 * Get default settings
 *
 * @return array Default settings
 */
function pluginManager_getDefaultSettings(): array
{
	return [
		'showInactivePlugins' => true,
		'showSystemPlugins' => true,
		'groupByStatus' => false,
		'groupUtilityPlugins' => true,
		'checkForUpdates' => true,
		'compactView' => false,
		'defaultSortOrder' => 'custom',
		'customSortOrder' => [],
		'favorites' => [],
	];
}

/**
 * Get all plugins with their action menu items and metadata
 *
 * @return array Array of plugins with their actions and metadata
 */
/**
 * The HTML of a plugin's links on the Plugins menu, the way the CMS prints them on that plugin's row.
 *
 * CMS 3.x kept them in $GLOBALS['PLUGIN_ACTION_MENU_LINKS']; CMS 4.0 removed that global and prints them from the
 * plugin_actions hook. Both versions run that hook with the plugin's filename, so capturing it works on either.
 */
function pluginManager_getActionLinksHtml(string $pluginFilename): string
{
	ob_start();
	\Itools\Cmsb\Plugin::action('plugin_actions', $pluginFilename);
	return (string) ob_get_clean();
}

/**
 * The plugin action links in that HTML: [[handler, label], ...]. Matches both 3.x links (href="?_pluginAction=x">)
 * and 4.0's (href='?_pluginAction=x' data-method='post'>).
 */
function pluginManager_parseActionLinks(string $html): array
{
	$links = [];
	if (preg_match_all('/<a\b[^>]*\bhref=(["\'])\?_pluginAction=([^"\'&]+)[^"\']*\1[^>]*>(.*?)<\/a>/is', $html, $matches, PREG_SET_ORDER)) {
		foreach ($matches as $m) {
			$links[] = [urldecode(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8')), html_entity_decode(strip_tags($m[3]), ENT_QUOTES, 'UTF-8')];
		}
	}
	return $links;
}

function pluginManager_getPluginsWithActions(): array
{
	global $APP;

	$allPlugins = getPluginList();

	$plugins = [];

	foreach ($allPlugins as $pluginPath => $pluginInfo) {
		// Use the isActive flag from getPluginList()
		$isActive = $pluginInfo['isActive'] ?? false;
		$pluginFile = $pluginInfo['filename'] ?? $pluginPath;
		$isSystem = (strpos($pluginFile, '/plugins/_') !== false) || (strpos($pluginFile, '_') === 0);
		$actions = [];

		// Get plugin action menu links if active
		if ($isActive) {
			foreach (pluginManager_parseActionLinks(pluginManager_getActionLinksHtml($pluginFile)) as [$handler, $label]) {
				$actions[] = ['label' => $label, 'handler' => $handler];
			}
		}

		// Get last modified date
		$lastModified = null;
		$fullPath = CMS_DIR . '/plugins/' . $pluginFile;
		if (file_exists($fullPath)) {
			$lastModified = filemtime($fullPath);
		}

		// Determine if utility plugin (only deactivate button, no other actions)
		$isUtility = $isActive && empty($actions);

		$plugins[$pluginPath] = [
			'path' => $pluginPath,
			'name' => $pluginInfo['name'] ?? basename($pluginPath),
			'description' => $pluginInfo['description'] ?? '',
			'version' => $pluginInfo['version'] ?? '',
			'author' => $pluginInfo['author'] ?? '',
			'authorUri' => $pluginInfo['authorUri'] ?? '',
			'file' => $pluginFile,
			'isActive' => $isActive,
			'isSystem' => $isSystem,
			'isUtility' => $isUtility,
			'actions' => $actions,
			'lastModified' => $lastModified,
		];
	}

	return $plugins;
}

/**
 * Get plugin statistics
 *
 * @return array Statistics array
 */
function pluginManager_getStats(): array
{
	$plugins = pluginManager_getPluginsWithActions();

	$stats = [
		'total' => count($plugins),
		'active' => 0,
		'inactive' => 0,
		'system' => 0,
		'utility' => 0,
	];

	foreach ($plugins as $plugin) {
		if ($plugin['isActive']) {
			$stats['active']++;
		} else {
			$stats['inactive']++;
		}

		if ($plugin['isSystem']) {
			$stats['system']++;
		}

		if ($plugin['isUtility']) {
			$stats['utility']++;
		}
	}

	return $stats;
}

/**
 * Filter plugins by search query
 *
 * @param array $plugins Plugins array
 * @param string $searchQuery Search query
 * @return array Filtered plugins
 */
function pluginManager_filterBySearch(array $plugins, string $searchQuery): array
{
	if (trim($searchQuery) === '') {
		return $plugins;
	}

	$query = strtolower(trim($searchQuery));
	$filtered = [];

	foreach ($plugins as $path => $plugin) {
		$searchableText = strtolower(
			$plugin['name'] . ' ' .
				$plugin['description'] . ' ' .
				$plugin['author'] . ' ' .
				$plugin['version']
		);

		if (strpos($searchableText, $query) !== false) {
			$filtered[$path] = $plugin;
		}
	}

	return $filtered;
}

/**
 * Highlight search terms in text
 *
 * @param string $text Text to highlight
 * @param string $searchQuery Search query
 * @return string HTML with highlighted terms
 */
function pluginManager_highlightSearch(string $text, string $searchQuery): string
{
	if (trim($searchQuery) === '') {
		return htmlencode($text);
	}

	$query = trim($searchQuery);
	$escapedText = htmlencode($text);
	$escapedQuery = htmlencode($query);

	// Case-insensitive highlighting
	$pattern = '/(' . preg_quote($escapedQuery, '/') . ')/i';
	$highlighted = preg_replace(
		$pattern,
		'<mark style="background-color:#fff3cd;padding:2px 4px;border-radius:2px;">$1</mark>',
		$escapedText
	);

	return $highlighted;
}

/**
 * Sort plugins by specified method
 *
 * @param array $plugins Plugins array
 * @param string $sortMethod Sort method: 'custom', 'alphabetical', 'author', 'lastUpdated'
 * @param array $customOrder Custom sort order (plugin paths)
 * @return array Sorted plugins
 */
function pluginManager_sortPlugins(array $plugins, string $sortMethod, array $customOrder = []): array
{
	switch ($sortMethod) {
		case 'alphabetical':
			uasort($plugins, function ($a, $b) {
				return strcasecmp($a['name'], $b['name']);
			});
			break;

		case 'author':
			uasort($plugins, function ($a, $b) {
				$authorCompare = strcasecmp($a['author'], $b['author']);
				if ($authorCompare === 0) {
					return strcasecmp($a['name'], $b['name']);
				}
				return $authorCompare;
			});
			break;

		case 'lastUpdated':
			uasort($plugins, function ($a, $b) {
				$aTime = $a['lastModified'] ?? 0;
				$bTime = $b['lastModified'] ?? 0;
				return $bTime - $aTime; // Newest first
			});
			break;

		case 'custom':
			if (!empty($customOrder)) {
				$ordered = [];
				// Add plugins in custom order first
				foreach ($customOrder as $path) {
					if (isset($plugins[$path])) {
						$ordered[$path] = $plugins[$path];
					}
				}
				// Add any remaining plugins not in custom order
				foreach ($plugins as $path => $plugin) {
					if (!isset($ordered[$path])) {
						$ordered[$path] = $plugin;
					}
				}
				$plugins = $ordered;
			}
			break;
	}

	return $plugins;
}

/**
 * Check if plugin is favorited
 *
 * @param string $pluginPath Plugin path
 * @param array $favorites Array of favorited plugin paths
 * @return bool True if favorited
 */
function pluginManager_isFavorite(string $pluginPath, array $favorites): bool
{
	return in_array($pluginPath, $favorites);
}

/**
 * Toggle favorite status for a plugin
 *
 * @param string $pluginPath Plugin path
 * @param array $favorites Current favorites array
 * @return array Updated favorites array
 */
function pluginManager_toggleFavorite(string $pluginPath, array $favorites): array
{
	if (pluginManager_isFavorite($pluginPath, $favorites)) {
		// Remove from favorites
		$favorites = array_values(array_diff($favorites, [$pluginPath]));
	} else {
		// Add to favorites
		$favorites[] = $pluginPath;
	}
	return $favorites;
}

/**
 * Separate favorites from other plugins
 *
 * @param array $plugins Plugins array
 * @param array $favorites Favorited plugin paths
 * @return array ['favorites' => [], 'others' => []]
 */
function pluginManager_separateFavorites(array $plugins, array $favorites): array
{
	$favoritePlugins = [];
	$otherPlugins = [];

	foreach ($plugins as $path => $plugin) {
		if (pluginManager_isFavorite($path, $favorites)) {
			$favoritePlugins[$path] = $plugin;
		} else {
			$otherPlugins[$path] = $plugin;
		}
	}

	return [
		'favorites' => $favoritePlugins,
		'others' => $otherPlugins,
	];
}

/**
 * Render the home dashboard (used by both homepage and admin dashboard)
 *
 * @return void
 */
function pluginManager_renderHomeDashboard(): void
{
	$settings = pluginManager_loadSettings();
	$allPlugins = pluginManager_getPluginsWithActions();
	$stats = pluginManager_getStats();

	// Get search query and current sort
	$searchQuery = trim($_GET['search'] ?? '');
	$currentSort = $_GET['sort'] ?? $settings['defaultSortOrder'];

	// Validate sort method
	$validSorts = ['custom', 'alphabetical', 'author', 'lastUpdated'];
	if (!in_array($currentSort, $validSorts)) {
		$currentSort = $settings['defaultSortOrder'];
	}

	// Filter by search
	if ($searchQuery !== '') {
		$allPlugins = pluginManager_filterBySearch($allPlugins, $searchQuery);
	}

	// Check for updates if enabled
	$updates = [];
	if ($settings['checkForUpdates']) {
		$updates = pluginManager_checkForUpdates();
	}

	// Statistics Cards
	echo '<div class="row" style="margin-bottom:20px">';

	// Search Bar
	echo '<div class="col-md-12" style="margin-bottom:15px">';
	echo '<form method="GET" action="" style="margin:0">';
	echo '<input type="hidden" name="_pluginAction" value="pluginManager_adminDashboard">';
	if ($currentSort !== $settings['defaultSortOrder']) {
		echo '<input type="hidden" name="sort" value="' . htmlencode($currentSort) . '">';
	}
	echo '<div class="input-group">';
	echo '<input type="text" name="search" class="form-control" placeholder="' . t('Search plugins...') . '" value="' . htmlencode($searchQuery) . '" aria-label="' . t('Search plugins') . '">';
	echo '<span class="input-group-btn">';
	echo '<button class="btn btn-default" type="submit" aria-label="' . t('Search') . '">';
	echo '<i class="fa-duotone fa-solid fa-magnifying-glass"></i> ' . t('Search');
	echo '</button>';
	if ($searchQuery !== '') {
		echo '<a href="?_pluginAction=pluginManager_adminDashboard' . ($currentSort !== $settings['defaultSortOrder'] ? '&sort=' . urlencode($currentSort) : '') . '" class="btn btn-warning" title="' . t('Clear search') . '">';
		echo '<i class="fa-duotone fa-solid fa-xmark"></i> ' . t('Show All');
		echo '</a>';
	}
	echo '</span>';
	echo '</div>';
	echo '</form>';
	echo '</div>';

	// Sort Dropdown
	echo '<div class="col-md-12" style="margin-bottom:15px">';
	echo '<form method="GET" action="" id="sortForm" style="display:inline-block;margin-right:15px">';
	echo '<input type="hidden" name="_pluginAction" value="pluginManager_adminDashboard">';
	if ($searchQuery !== '') {
		echo '<input type="hidden" name="search" value="' . htmlencode($searchQuery) . '">';
	}
	echo '<label for="sortSelect" style="display:inline-block;margin-right:8px;margin-bottom:0;font-weight:normal;">' . t('Sort by:') . '</label>';
	echo '<select name="sort" id="sortSelect" class="form-control" style="display:inline-block;width:auto" onchange="document.getElementById(\'sortForm\').submit()">';
	$sortOptions = [
		'custom' => t('Custom Order'),
		'alphabetical' => t('Alphabetical'),
		'author' => t('Author'),
		'lastUpdated' => t('Last Updated'),
	];
	foreach ($sortOptions as $value => $label) {
		$selected = ($value === $currentSort) ? ' selected' : '';
		echo '<option value="' . htmlencode($value) . '"' . $selected . '>' . htmlencode($label) . '</option>';
	}
	echo '</select>';
	echo '</form>';

	// Compact View Toggle
	echo '<label style="display:inline-block;margin-bottom:0;font-weight:normal;cursor:pointer">';
	echo '<input type="checkbox" id="compactViewToggle" ' . ($settings['compactView'] ? 'checked' : '') . '> ';
	echo t('Compact View');
	echo '</label>';
	echo '</div>';

	// Stats Cards
	echo '<div class="col-md-3">';
	echo '<div class="panel panel-default">';
	echo '<div class="panel-body text-center">';
	echo '<h3 style="margin-top:0">' . $stats['total'] . '</h3>';
	echo '<p style="margin-bottom:0">' . t('Total Plugins') . '</p>';
	echo '</div></div></div>';

	echo '<div class="col-md-3">';
	echo '<div class="panel panel-success">';
	echo '<div class="panel-body text-center">';
	echo '<h3 style="margin-top:0">' . $stats['active'] . '</h3>';
	echo '<p style="margin-bottom:0">' . t('Active') . '</p>';
	echo '</div></div></div>';

	echo '<div class="col-md-3">';
	echo '<div class="panel panel-default">';
	echo '<div class="panel-body text-center">';
	echo '<h3 style="margin-top:0">' . $stats['inactive'] . '</h3>';
	echo '<p style="margin-bottom:0">' . t('Inactive') . '</p>';
	echo '</div></div></div>';

	echo '<div class="col-md-3">';
	echo '<div class="panel panel-info">';
	echo '<div class="panel-body text-center">';
	echo '<h3 style="margin-top:0">' . $stats['utility'] . '</h3>';
	echo '<p style="margin-bottom:0">' . t('Utility Plugins') . '</p>';
	echo '</div></div></div>';

	echo '</div>'; // end stats row

	// Filter plugins based on settings
	$displayPlugins = $allPlugins;

	// Remove inactive if setting disabled
	if (!$settings['showInactivePlugins']) {
		$displayPlugins = array_filter($displayPlugins, function ($plugin) {
			return $plugin['isActive'];
		});
	}

	// Remove system if setting disabled
	if (!$settings['showSystemPlugins']) {
		$displayPlugins = array_filter($displayPlugins, function ($plugin) {
			return !$plugin['isSystem'];
		});
	}

	// Sort plugins
	$displayPlugins = pluginManager_sortPlugins($displayPlugins, $currentSort, $settings['customSortOrder']);

	// Separate favorites if any
	$separated = pluginManager_separateFavorites($displayPlugins, $settings['favorites']);
	$favorites = $separated['favorites'];
	$others = $separated['others'];

	// Render favorites section if any
	if (!empty($favorites)) {
		echo '<div class="separator"><div><i class="fa-duotone fa-solid fa-star"></i> ' . t('Favorite Plugins') . '</div></div>';
		echo '<div id="favoritePlugins" class="row plugin-grid">';
		foreach ($favorites as $path => $plugin) {
			pluginManager_renderPluginCard($plugin, $updates, $settings, $searchQuery);
		}
		echo '</div>';
	}

	// Group plugins or show all together
	if ($settings['groupByStatus'] || $settings['groupUtilityPlugins']) {
		$groups = [];

		// Always separate inactive plugins
		$groups['inactive'] = ['label' => t('Inactive Plugins'), 'plugins' => []];

		if ($settings['groupUtilityPlugins']) {
			$groups['utility'] = ['label' => t('Utility Plugins'), 'plugins' => []];
			$groups['configurable'] = ['label' => t('Configurable Plugins'), 'plugins' => []];
		} else {
			$groups['active'] = ['label' => t('Active Plugins'), 'plugins' => []];
		}

		// Categorize plugins
		foreach ($others as $path => $plugin) {
			// Inactive plugins always go to inactive group
			if (!$plugin['isActive']) {
				$groups['inactive']['plugins'][$path] = $plugin;
			}
			// Active plugins grouped by setting
			elseif ($settings['groupUtilityPlugins']) {
				if ($plugin['isUtility']) {
					$groups['utility']['plugins'][$path] = $plugin;
				} else {
					$groups['configurable']['plugins'][$path] = $plugin;
				}
			} else {
				$groups['active']['plugins'][$path] = $plugin;
			}
		}

		// Render each group in specific order (inactive always last)
		$groupOrder = $settings['groupUtilityPlugins']
			? ['configurable', 'utility', 'inactive']
			: ['active', 'inactive'];

		foreach ($groupOrder as $groupKey) {
			if (empty($groups[$groupKey]['plugins'])) {
				continue;
			}

			$group = $groups[$groupKey];
			echo '<div class="separator"><div>' . $group['label'] . '</div></div>';
			echo '<div id="' . htmlencode($groupKey) . 'Plugins" class="row plugin-grid">';
			foreach ($group['plugins'] as $path => $plugin) {
				pluginManager_renderPluginCard($plugin, $updates, $settings, $searchQuery);
			}
			echo '</div>';
		}
	} else {
		// No grouping - show all together
		if (!empty($others)) {
			echo '<div class="separator"><div>' . t('All Plugins') . '</div></div>';
			echo '<div id="allPlugins" class="row plugin-grid">';
			foreach ($others as $path => $plugin) {
				pluginManager_renderPluginCard($plugin, $updates, $settings, $searchQuery);
			}
			echo '</div>';
		}
	}

	// Empty state
	if (empty($favorites) && empty($others)) {
		echo '<div class="alert alert-info" role="alert">';
		if ($searchQuery !== '') {
			echo '<i class="fa-duotone fa-solid fa-magnifying-glass"></i> ';
			echo t('No plugins match your search.');
		} else {
			echo t('No plugins to display with current filter settings.');
		}
		echo '</div>';
	}

	// Drag-and-drop JavaScript (only for custom sort)
	if ($currentSort === 'custom') {
		pluginManager_renderSortableScript();
	}

	// Compact view toggle JavaScript
	pluginManager_renderCompactViewScript();
}

/**
 * Render individual plugin card
 *
 * @param array $plugin Plugin data
 * @param array $updates Available updates
 * @param array $settings Plugin settings
 * @param string $searchQuery Search query for highlighting
 * @return void
 */
function pluginManager_renderPluginCard(array $plugin, array $updates, array $settings, string $searchQuery = ''): void
{
	$compactClass = $settings['compactView'] ? ' compact-card' : '';
	$isFavorite = pluginManager_isFavorite($plugin['path'], $settings['favorites']);

	echo '<div class="col-lg-3 col-md-4 col-sm-6 plugin-card-wrapper' . $compactClass . '" data-plugin-path="' . htmlencode($plugin['path']) . '" style="display:flex;margin-bottom:20px">';
	echo '<div class="panel panel-default plugin-card" style="display:flex;flex-direction:column;height:100%;width:100%;margin-bottom:0">';

	// Card Header with Status Badge
	echo '<div class="panel-heading" style="position:relative">';

	// Favorite Star (top right)
	echo '<button type="button" class="favorite-toggle" data-plugin-path="' . htmlencode($plugin['path']) . '" style="position:absolute;top:8px;right:8px;background:none;border:none;font-size:18px;cursor:pointer;padding:0;line-height:1;color:' . ($isFavorite ? '#f39c12' : '#ccc') . '" title="' . ($isFavorite ? t('Remove from favorites') : t('Add to favorites')) . '" aria-label="' . ($isFavorite ? t('Remove from favorites') : t('Add to favorites')) . '">';
	echo '<i class="fa-duotone fa-solid fa-star"></i>';
	echo '</button>';

	echo '<h3 class="panel-title" style="padding-right:30px">';
	echo pluginManager_highlightSearch($plugin['name'], $searchQuery);

	// Description tooltip icon
	if ($plugin['description']) {
		$tooltipId = 'tooltip-' . md5($plugin['path']);
		echo ' <span class="plugin-description-icon" data-tooltip-id="' . $tooltipId . '" style="cursor:help;color:#999" title="' . htmlencode(strip_tags($plugin['description'])) . '">';
		echo '<i class="fa fa-circle-question"></i>';
		echo '</span>';
	}
	echo '</h3>';

	// Status badges
	echo '<div style="margin-top:5px">';
	if ($plugin['isActive']) {
		echo '<span class="label label-success">' . t('Active') . '</span> ';
	} else {
		echo '<span class="label label-default">' . t('Inactive') . '</span> ';
	}

	if ($plugin['isSystem']) {
		echo '<span class="label label-info">' . t('System') . '</span> ';
	}

	if ($plugin['isUtility']) {
		echo '<span class="label label-warning">' . t('Utility') . '</span> ';
	}

	// Update badge
	if (isset($updates[$plugin['path']])) {
		$update = $updates[$plugin['path']];
		echo '<span class="label label-primary" title="' . t('Update available') . '">';
		echo '<i class="fa-duotone fa-solid fa-arrow-up"></i> ';
		echo t('Update') . ' ' . htmlencode($update['availableVersion']);
		echo '</span>';
	}
	echo '</div>';

	echo '</div>'; // end panel-heading

	// Card Body
	echo '<div class="panel-body plugin-card-body" style="display:flex;flex-direction:column;flex:1">';

	// Version and Author
	echo '<p style="margin-bottom:8px;font-size:13px;color:#666">';
	if ($plugin['version']) {
		echo '<strong>' . t('Version:') . '</strong> ' . htmlencode($plugin['version']) . '<br>';
	}
	if ($plugin['author']) {
		echo '<strong>' . t('Author:') . '</strong> ';
		if ($plugin['authorUri']) {
			echo '<a href="' . htmlencode($plugin['authorUri']) . '" target="_blank" rel="noopener">';
			echo pluginManager_highlightSearch($plugin['author'], $searchQuery);
			echo ' <span class="sr-only">' . t('(opens in new tab)') . '</span></a>';
		} else {
			echo pluginManager_highlightSearch($plugin['author'], $searchQuery);
		}
		echo '<br>';
	}
	if ($plugin['lastModified']) {
		echo '<strong>' . t('Last Modified:') . '</strong> ' . date('M j, Y', $plugin['lastModified']);
	}
	echo '</p>';

	// Spacer to push buttons to bottom
	echo '<div style="flex:1"></div>';

	// Action buttons
	echo '<div class="btn-group btn-group-justified" role="group">';

	if ($plugin['isActive']) {
		// Show first action link for active plugins with actions
		if (!empty($plugin['actions'])) {
			echo '<div class="btn-group" role="group">';
			echo '<a href="?_pluginAction=' . urlencode($plugin['actions'][0]['handler']) . '" class="btn btn-sm btn-primary" data-method="post">'; // posts with the CSRF token, as the CMS's own Plugins menu links do
			echo htmlencode($plugin['actions'][0]['label']);
			echo '</a>';
			echo '</div>';
		}

		// Deactivate button
		echo '<div class="btn-group" role="group">';
		echo '<button type="button" class="btn btn-sm btn-danger deactivate-plugin" data-plugin-path="' . htmlencode($plugin['path']) . '" data-plugin-name="' . htmlencode($plugin['name']) . '">';
		echo '<i class="fa-duotone fa-solid fa-toggle-off"></i> ' . t('Deactivate');
		echo '</button>';
		echo '</div>';
	} else {
		// Activate button
		echo '<div class="btn-group" role="group">';
		echo '<button type="button" class="btn btn-sm btn-success activate-plugin" data-plugin-path="' . htmlencode($plugin['path']) . '" data-plugin-name="' . htmlencode($plugin['name']) . '">';
		echo '<i class="fa-duotone fa-solid fa-toggle-on"></i> ' . t('Activate');
		echo '</button>';
		echo '</div>';
	}

	echo '</div>'; // end btn-group-justified

	echo '</div>'; // end panel-body
	echo '</div>'; // end panel
	echo '</div>'; // end col
}

/**
 * The CMS's CSRF token, taken from the hidden field the CMS prints (3.84 and 4.0 both create it if the session has none).
 * Plugins don't read $_SESSION['_csrf'] themselves: 4.0 asks them not to.
 */
function pluginManager_csrfToken(): string
{
	return preg_match('/value="([^"]*)"/', security_getHiddenCsrfTokenField(), $m) ? $m[1] : '';
}

/**
 * Render sortable JavaScript for drag-and-drop
 *
 * @return void
 */
function pluginManager_renderSortableScript(): void
{
	// CSRF token for the ajax posts
	$csrfToken = pluginManager_csrfToken();

?>
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.0/Sortable.min.css">
	<script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.0/Sortable.min.js"></script>
	<script>
		(function() {
			var csrfToken = <?php echo json_encode($csrfToken); ?>;
			var grids = document.querySelectorAll('.plugin-grid');

			grids.forEach(function(grid) {
				new Sortable(grid, {
					animation: 150,
					handle: '.panel',
					ghostClass: 'sortable-ghost',
					chosenClass: 'sortable-chosen',
					dragClass: 'sortable-drag',
					onEnd: function() {
						saveSortOrder();
					}
				});
			});

			function saveSortOrder() {
				var allCards = document.querySelectorAll('.plugin-card-wrapper');
				var sortOrder = [];
				allCards.forEach(function(card) {
					var path = card.getAttribute('data-plugin-path');
					if (path) {
						sortOrder.push(path);
					}
				});

				var xhr = new XMLHttpRequest();
				xhr.open('POST', '?_pluginAction=pluginManager_saveSortOrder', true);
				xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
				xhr.onreadystatechange = function() {
					if (xhr.readyState === 4) {
						if (xhr.status === 200) {
							console.log('Sort order saved');
						} else {
							console.error('Failed to save sort order');
						}
					}
				};
				xhr.send('_csrf=' + encodeURIComponent(csrfToken) + '&sortOrder=' + encodeURIComponent(JSON.stringify(sortOrder)));
			}
		})();
	</script>
	<style>
		.sortable-ghost {
			opacity: 0.4;
		}

		.sortable-chosen {
			cursor: move;
		}

		.plugin-card {
			cursor: move;
		}

		.plugin-grid {
			display: flex;
			flex-wrap: wrap;
			align-items: stretch;
		}

		.plugin-card-wrapper {
			display: flex;
			align-items: stretch;
		}

		.plugin-card-wrapper .panel {
			width: 100%;
		}
	</style>
<?php
}

/**
 * Render compact view toggle JavaScript
 *
 * @return void
 */
function pluginManager_renderCompactViewScript(): void
{
	// CSRF token for the ajax posts
	$csrfToken = pluginManager_csrfToken();
?>
	<script>
		(function() {
			var csrfToken = <?php echo json_encode($csrfToken); ?>;
			var toggle = document.getElementById('compactViewToggle');
			if (toggle) {
				toggle.addEventListener('change', function() {
					var xhr = new XMLHttpRequest();
					xhr.open('POST', '?_pluginAction=pluginManager_toggleCompactView', true);
					xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
					xhr.onreadystatechange = function() {
						if (xhr.readyState === 4) {
							if (xhr.status === 200) {
								location.reload();
							}
						}
					};
					xhr.send('_csrf=' + encodeURIComponent(csrfToken) + '&compactView=' + (toggle.checked ? '1' : '0'));
				});
			}

			// Favorite toggle handlers
			var favoriteToggles = document.querySelectorAll('.favorite-toggle');
			favoriteToggles.forEach(function(btn) {
				btn.addEventListener('click', function(e) {
					e.preventDefault();
					var pluginPath = this.getAttribute('data-plugin-path');
					var xhr = new XMLHttpRequest();
					xhr.open('POST', '?_pluginAction=pluginManager_toggleFavoriteAjax', true);
					xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
					xhr.onreadystatechange = function() {
						if (xhr.readyState === 4) {
							if (xhr.status === 200) {
								location.reload();
							}
						}
					};
					xhr.send('_csrf=' + encodeURIComponent(csrfToken) + '&pluginPath=' + encodeURIComponent(pluginPath));
				});
			});

			// Activate/Deactivate handlers
			var activateBtns = document.querySelectorAll('.activate-plugin');
			activateBtns.forEach(function(btn) {
				btn.addEventListener('click', function() {
					var pluginPath = this.getAttribute('data-plugin-path');
					var pluginName = this.getAttribute('data-plugin-name');
					if (confirm(<?php echo json_encode(t('Activate plugin:')); ?> + ' ' + pluginName + '?')) {
						redirectWithPost(location.pathname, {_pluginAction: 'pluginManager_activatePlugin', pluginPath: pluginPath}); // the CMS adds the _csrf token
					}
				});
			});

			var deactivateBtns = document.querySelectorAll('.deactivate-plugin');
			deactivateBtns.forEach(function(btn) {
				btn.addEventListener('click', function() {
					var pluginPath = this.getAttribute('data-plugin-path');
					var pluginName = this.getAttribute('data-plugin-name');
					if (confirm(<?php echo json_encode(t('Deactivate plugin:')); ?> + ' ' + pluginName + '?')) {
						redirectWithPost(location.pathname, {_pluginAction: 'pluginManager_deactivatePlugin', pluginPath: pluginPath}); // the CMS adds the _csrf token
					}
				});
			});
		})();
	</script>
	<style>
		.compact-card .plugin-description {
			display: none;
		}

		.compact-card .panel-body {
			padding: 10px 15px;
		}
	</style>
<?php
}

/**
 * Save sort order (AJAX handler)
 *
 * @return void
 */
function pluginManager_saveSortOrder(): void
{
	// Check CSRF
	security_dieOnInvalidCsrfToken();

	// Check admin access
	if (empty($GLOBALS['CURRENT_USER']['isAdmin'])) {
		die(json_encode(['error' => 'Unauthorized']));
	}

	$sortOrder = json_decode($_POST['sortOrder'] ?? '[]', true);
	if (!is_array($sortOrder)) {
		die(json_encode(['error' => 'Invalid sort order']));
	}

	$settings = pluginManager_loadSettings();
	$settings['customSortOrder'] = $sortOrder;

	if (pluginManager_saveSettings($settings)) {
		die(json_encode(['success' => true]));
	} else {
		die(json_encode(['error' => 'Failed to save']));
	}
}

/**
 * Toggle compact view (AJAX handler)
 *
 * @return void
 */
function pluginManager_toggleCompactView(): void
{
	security_dieOnInvalidCsrfToken();

	$settings = pluginManager_loadSettings();
	$settings['compactView'] = ($_POST['compactView'] ?? '0') === '1';

	if (pluginManager_saveSettings($settings)) {
		die(json_encode(['success' => true]));
	} else {
		die(json_encode(['error' => 'Failed to save']));
	}
}

/**
 * Toggle favorite (AJAX handler)
 *
 * @return void
 */
function pluginManager_toggleFavoriteAjax(): void
{
	security_dieOnInvalidCsrfToken();

	$pluginPath = $_POST['pluginPath'] ?? '';
	if (!$pluginPath) {
		die(json_encode(['error' => 'Invalid plugin path']));
	}

	$settings = pluginManager_loadSettings();
	$settings['favorites'] = pluginManager_toggleFavorite($pluginPath, $settings['favorites']);

	if (pluginManager_saveSettings($settings)) {
		die(json_encode(['success' => true]));
	} else {
		die(json_encode(['error' => 'Failed to save']));
	}
}

/**
 * Activate plugin handler
 *
 * @return void
 */
function pluginManager_activatePlugin(): void
{
	security_dieOnInvalidCsrfToken();

	$pluginPath = $_POST['pluginPath'] ?? '';
	if (!$pluginPath) {
		alert(t('Invalid plugin path'));
		redirectBrowserToURL('?_pluginAction=pluginManager_adminDashboard');
		return;
	}

	// Activate the plugin
	activatePlugin($pluginPath);

	notice(t('Plugin activated successfully'));
	redirectBrowserToURL('?_pluginAction=pluginManager_adminDashboard');
}

/**
 * Deactivate plugin handler
 *
 * @return void
 */
function pluginManager_deactivatePlugin(): void
{
	security_dieOnInvalidCsrfToken();

	$pluginPath = $_POST['pluginPath'] ?? '';
	if (!$pluginPath) {
		alert(t('Invalid plugin path'));
		redirectBrowserToURL('?_pluginAction=pluginManager_adminDashboard');
		return;
	}

	// Deactivate the plugin
	deactivatePlugin($pluginPath);

	notice(t('Plugin deactivated successfully'));
	redirectBrowserToURL('?_pluginAction=pluginManager_adminDashboard');
}

/**
 * Check for plugin updates from RSS feeds
 *
 * @return array Updates array [pluginPath => ['currentVersion' => ..., 'availableVersion' => ...]]
 */
function pluginManager_checkForUpdates(): array
{
	$cacheFile = __DIR__ . '/pluginManager_updates_cache.json';
	$cacheExpiry = 24 * 60 * 60; // 24 hours

	// Check cache
	if (file_exists($cacheFile)) {
		$cacheData = json_decode(file_get_contents($cacheFile), true);
		if (is_array($cacheData) && isset($cacheData['timestamp'])) {
			if ((time() - $cacheData['timestamp']) < $cacheExpiry) {
				// Validate cached updates against current versions
				return pluginManager_validateCachedUpdates($cacheData['updates'] ?? []);
			}
		}
	}

	$updates = [];
	$currentPlugins = pluginManager_getPluginsWithActions();

	// RSS feed URLs
	$feeds = [
		'https://www.interactivetools.com/rss-library.php',
	];

	foreach ($feeds as $feedUrl) {
		$feedPlugins = pluginManager_fetchRSSFeed($feedUrl);
		foreach ($feedPlugins as $pluginName => $feedVersion) {
			// Find matching plugin by name
			foreach ($currentPlugins as $path => $plugin) {
				if (strcasecmp($plugin['name'], $pluginName) === 0) {
					$currentVersion = $plugin['version'];
					if (version_compare($feedVersion, $currentVersion, '>')) {
						$updates[$path] = [
							'currentVersion' => $currentVersion,
							'availableVersion' => $feedVersion,
						];
					}
					break;
				}
			}
		}
	}

	// Save to cache
	file_put_contents($cacheFile, json_encode([
		'timestamp' => time(),
		'updates' => $updates,
	], JSON_PRETTY_PRINT));

	return $updates;
}

/**
 * Validate cached updates against current installed versions
 *
 * @param array $cachedUpdates Cached updates array
 * @return array Validated updates (removes stale entries)
 */
function pluginManager_validateCachedUpdates(array $cachedUpdates): array
{
	$currentPlugins = pluginManager_getPluginsWithActions();
	$validUpdates = [];

	foreach ($cachedUpdates as $path => $updateInfo) {
		if (!isset($currentPlugins[$path])) {
			continue; // Plugin no longer exists
		}

		$currentVersion = $currentPlugins[$path]['version'];
		$availableVersion = $updateInfo['availableVersion'] ?? '';

		// Only keep update if available version is still newer than current
		if (version_compare($availableVersion, $currentVersion, '>')) {
			$validUpdates[$path] = $updateInfo;
		}
	}

	return $validUpdates;
}

/**
 * Fetch and parse RSS feed for plugin versions
 *
 * @param string $feedUrl RSS feed URL
 * @return array Plugin versions [pluginName => version]
 */
function pluginManager_fetchRSSFeed(string $feedUrl): array
{
	$plugins = [];

	if (!ini_get('allow_url_fopen')) {
		return $plugins;
	}

	try {
		$rssContent = @file_get_contents($feedUrl);
		if ($rssContent === false) {
			return $plugins;
		}

		$xml = @simplexml_load_string($rssContent);
		if ($xml === false) {
			return $plugins;
		}

		foreach ($xml->channel->item as $item) {
			$title = (string)$item->title;
			$description = (string)$item->description;

			// Parse version from description (format: "Version: X.XX")
			if (preg_match('/Version:\s*([0-9.]+)/i', $description, $matches)) {
				$version = $matches[1];
				$plugins[$title] = $version;
			}
		}
	} catch (Exception $e) {
		// Silently fail
	}

	return $plugins;
}
