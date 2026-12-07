<?php
/*
Plugin Name: Plugin Manager
Description: Enhanced plugin management dashboard for CMS Builder - search, sort, favorite, and manage plugins with advanced filtering
Version: 2.00
CMS Version Required: 3.50
Author: Sagentic Web Design
Author URI: https://www.sagentic.com
*/

// Don't run from command-line
if (inCLI()) {
	return;
}

// Plugin constants
$GLOBALS['PLUGINMANAGER_VERSION'] = '2.00';

// Load helper functions
require_once __DIR__ . '/pluginManager_functions.php';

// Admin UI - only load when in admin area
if (defined('IS_CMS_ADMIN')) {
	require_once __DIR__ . '/pluginManager_admin.php';

	// Register plugin action handlers
	pluginAction_addHandlerAndLink(t('Dashboard'), 'pluginManager_adminDashboard', 'admins', 'allowGetWithParams'); // GET is read-only: shows the plugins (with sort/search). Changes need a post with the CSRF token
	pluginAction_addHandlerAndLink(t('Settings'), 'pluginManager_adminSettings', 'admins', 'allowGetWithParams'); // GET is read-only: shows the settings. Changes need a post with the CSRF token
	pluginAction_addHandlerAndLink(t('Help'), 'pluginManager_adminHelp', 'admins', 'allowGetWithParams'); // GET is read-only: shows the help

	// Register AJAX handlers
	pluginAction_addHandler('pluginManager_saveSortOrder', 'admins', 'confirmGet');  // saves: ajax post with the CSRF token
	pluginAction_addHandler('pluginManager_toggleCompactView', 'admins', 'confirmGet');  // saves: ajax post with the CSRF token
	pluginAction_addHandler('pluginManager_toggleFavoriteAjax', 'admins', 'confirmGet');  // saves: ajax post with the CSRF token

	// Register custom activation/deactivation handlers
	pluginAction_addHandler('pluginManager_activatePlugin', 'admins', 'confirmGet');  // changes plugins: post with the CSRF token only
	pluginAction_addHandler('pluginManager_deactivatePlugin', 'admins', 'confirmGet');  // changes plugins: post with the CSRF token only
}
