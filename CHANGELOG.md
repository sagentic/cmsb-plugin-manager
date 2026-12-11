# Changelog

## Version 2.01 (2026-12-11)

### CMS Builder 4.0

-   Fixed: saving the plugin sort order called `isAdmin()`, which isn't a CMS Builder function, and stopped with a fatal error. It now checks the signed-in user's admin flag

## Version 2.00 (2026-01-26, updated 2026-12-07)

### CMS Builder 4.0 and fleet release (2026-12-07)

-   **CMS Builder 4.0**: plugin actions post the CSRF token; read-only pages register with `allowGetWithParams`; the
    Plugins-menu links of other plugins come from the `plugin_actions` hook (4.0 removed `$GLOBALS['PLUGIN_ACTION_MENU_LINKS']`).
    Works on 3.84 too
-   **CSRF token**: taken from the CMS's hidden field instead of reading the session directly, so the sort, favorite and
    compact-view saves work even before the CMS has made a token
-   **Update check**: reads the Interactive Tools feed only (the Sagentic feed address never existed)
-   **Icons**: no hand-written `aria-hidden` (the FontAwesome kit adds it)

### Major Feature Release - Enhanced Search, Sorting & Organization

**New Search Features:**
-   **Plugin Search**: Search across plugin names, descriptions, authors, and versions
-   **Search Highlighting**: Matching text highlighted in yellow for easy identification
-   **Show All Button**: Quick reset button to clear search and return to full plugin list
-   **Persistent Search**: Search query maintained when changing sort order

**New Sorting Features:**
-   **Multiple Sort Methods**: Sort by Custom Order (drag & drop), Alphabetical, Author, or Last Updated
-   **Temporary Sort Override**: Change sort order temporarily via dropdown without affecting saved preference
-   **Permanent Sort Setting**: Set default sort order in Settings page
-   **Smart Grouping**: Sorting respects group settings (Active/Inactive and Utility plugin groups)
-   **Last Modified Display**: All plugin cards now show last modification date

**Favorites System:**
-   **Star Favorites**: Click star icon on any plugin card to mark as favorite
-   **Favorites Section**: Favorited plugins always appear at top in dedicated section
-   **Persistent Across Sessions**: Favorite status saved and maintained
-   **Works With All Sorting**: Favorites remain at top regardless of sort method or grouping

**Utility Plugins Detection:**
-   **Auto-Detection**: Automatically identifies plugins with no admin pages (only Deactivate button)
-   **Separate Grouping**: New "Utility Plugins" section groups simple add-on plugins
-   **Configurable Badge**: Utility plugins display yellow "Utility" badge
-   **Settings Toggle**: Option to enable/disable utility plugin grouping
-   **Group Priority**: When enabled, utility grouping takes precedence over status grouping

**Compact View Mode:**
-   **Toggle Compact View**: New checkbox to hide plugin descriptions
-   **See More At Once**: Compact mode shows more plugin cards per screen
-   **Live Toggle**: Change view mode with instant page reload
-   **Persistent Setting**: Compact view preference saved in settings

**Enhanced Display:**
-   **Improved Statistics**: Added "Utility Plugins" count to dashboard statistics
-   **Better Card Layout**: Reorganized plugin cards for better information hierarchy
-   **Last Modified Dates**: Every plugin now shows when it was last modified
-   **Enhanced Help Page**: Comprehensive documentation of all new features

**Settings Enhancements:**
-   Added "Group utility plugins separately" option (default: enabled)
-   Added "Compact view" option (default: disabled)
-   Added "Default sort order" dropdown with 4 options (default: Custom Order)
-   Improved settings descriptions and help text
-   Better organization of settings page with logical grouping

**User Interface Improvements:**
-   Search bar prominently positioned at top of dashboard
-   Sort dropdown with clear labeling
-   Compact view toggle for quick access
-   Favorite stars on every plugin card
-   Real-time highlighting of search matches
-   Statistics cards updated to include utility plugin count

**Technical Enhancements:**
-   New `pluginManager_filterBySearch()` function for search filtering
-   New `pluginManager_highlightSearch()` function for search term highlighting
-   Enhanced `pluginManager_sortPlugins()` with 4 sort methods
-   New `pluginManager_isFavorite()` and `pluginManager_toggleFavorite()` functions
-   New `pluginManager_separateFavorites()` function for favorites management
-   New AJAX handlers: `pluginManager_toggleCompactView()` and `pluginManager_toggleFavorite()`
-   Enhanced `pluginManager_getPluginsWithActions()` to include `isUtility` and `lastModified` fields
-   Updated settings structure with new fields: `groupUtilityPlugins`, `compactView`, `defaultSortOrder`, `favorites`

### Breaking Changes
None - All new features are additions. Existing functionality preserved.

### Migration Notes
-   Settings file will automatically upgrade with new default values
-   Custom sort order from v1.x will be preserved
-   No manual intervention required

---

## Version 1.02 (2026-01-23)

### Bug Fixes

**Update Badge Persistence (GitHub Issue #1):**
-   Fixed bug where "Update" badge persisted after updating a plugin to the latest version
-   The update cache now validates cached results against current installed versions
-   Added `pluginManager_validateCachedUpdates()` function to re-check version comparisons when loading from cache
-   Update badges now correctly disappear once a plugin has been updated

### Technical Changes
-   Cache validation compares `availableVersion` against actual current installed version, not cached `currentVersion`
-   Stale update entries are automatically filtered out when cache is loaded
-   No need to wait for 24-hour cache expiration after updating plugins

## Version 1.01 (2026-01-22)

### Bug Fixes

**CSRF Token Compatibility:**
-   Fixed drag-and-drop sort order persistence issue where changes weren't being saved after page refresh
-   Corrected CSRF token field name in AJAX requests from `csrfToken` to `_csrf` to match CMSB security requirements
-   Added backward compatibility support for both CMSB 3.81 (`_CSRFToken`) and 3.82+ (`_csrf`) session variable names
-   Kanban-style sorting now properly saves and persists across page refreshes on all supported CMSB versions

**Settings Page:**
-   Fixed checkbox settings not saving when unchecked (showInactivePlugins, showSystemPlugins, groupByStatus, checkForUpdates)
-   Corrected logic to check actual POST values instead of using isset() with hidden fields
-   All settings now properly save checked and unchecked states

### Technical Changes
-   Updated JavaScript AJAX handlers to use correct CSRF field name (`_csrf`)
-   Modified CSRF token retrieval to check both `$_SESSION['_csrf']` (3.82+) and `$_SESSION['_CSRFToken']` (3.81) for cross-version compatibility
-   Improved error handling for sort order save operations
-   Changed settings form handler to use value comparison (`=== '1'`) instead of `isset()` checks

## Version 1.00 (2026-01-20)

### Initial Release

**Core Features:**
-   Enhanced plugin management dashboard accessible from Plugins page
-   Display all installed plugins in responsive 4-column grid layout (4 desktop / 2 tablet / 1 mobile)
-   Plugin activation and deactivation directly from dashboard with confirmation dialogs
-   Direct access links to all plugin admin pages and settings
-   Real-time plugin statistics overview (total, active, inactive, system plugins)

**Plugin Cards:**
-   Visual plugin cards with status badges (Active/Inactive/System)
-   Display plugin name, version, author, and description
-   Action buttons for each plugin's admin pages
-   Update notification badges when newer versions available
-   Version comparison display (current vs. available)

**Customizable Display Options:**
-   Show/hide inactive plugins
-   Show/hide system plugins
-   Group plugins by active/inactive status
-   All settings configurable via Settings page

**Kanban-Style Drag-and-Drop:**
-   Drag and drop plugin cards to reorder them
-   Custom sort order saves automatically via AJAX
-   Persistent arrangement across sessions
-   Admin-only sorting capability

**Version Checking & Updates:**
-   Automatic update detection from Interactive Tools RSS feed
-   Integration with Sagentic Web Design plugin library RSS feed
-   Update badges on plugin cards when newer versions available
-   24-hour update check caching
-   Configurable update checking (enable/disable via Settings)

**Technical Implementation:**
-   File-based JSON storage (no database required)
-   Settings stored in `pluginManager_settings.json`
-   Update cache stored in `pluginManager_updates_cache.json`
-   Portable design works on any CMS Builder 3.50+ installation
-   Requires PHP 7.1+ (for nullable type hints)
-   External CDN: SortableJS v1.15.0 for drag-and-drop
-   CSRF protection for state-changing operations
-   Admin-only access controls throughout
-   CLI execution protection

**User Interface:**
-   Responsive Bootstrap-based layout
-   Accessibility support with ARIA labels and semantic HTML
-   Icon-based visual indicators (Font Awesome Duotone)
-   Color-coded status badges
-   Help tooltips and descriptions
-   Three-tab navigation: Dashboard, Settings, Help

**Documentation:**
-   Comprehensive README with installation instructions
-   Detailed help page within plugin interface
-   Feature descriptions and usage guidelines
-   Troubleshooting section
-   Settings reference documentation

**Settings Management:**
-   JSON-based portable settings
-   Auto-creation of settings file on first run
-   Sensible defaults work out-of-the-box
-   No manual configuration required

**Known Limitations:**
-   Drag-and-drop requires JavaScript and external CDN access
-   Update checking requires allow_url_fopen enabled
-   Features degrade gracefully if requirements not met
