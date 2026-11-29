# Upgrade to Silverstripe CMS 6

## Requirements

- ⚠️ BREAKING CHANGE: Require `silverstripe/recipe-cms` `^6.0`. Support for CMS 4 and 5 is dropped.
- ⚠️ BREAKING CHANGE: Require `sunnysideup/dataobjectsorter` at `dev-main` (was `5.x-dev`).

  🚨 **CRITICAL REVIEW REQUIRED: `dev-main` is an unstable branch constraint. Replace it with a tagged SS6-compatible release once one is available, and make sure your `minimum-stability` / `@dev` settings allow it.**

## Config

- ⚠️ BREAKING CHANGE: In `_config/legacy.yml`, the `classname_value_remapping` config now targets `SilverStripe\Dev\Command\DbBuild` instead of `SilverStripe\ORM\DatabaseAdmin`. If you add your own class remappings, move them to the new class.

## API changes

### `AdvertisementDecorator`

- ⚠️ BREAKING CHANGE: It now extends `SilverStripe\Core\Extension` instead of `SiteTreeExtension` (removed in SS6). Update any subclasses or code that relied on `SiteTreeExtension` methods or type hints.
- ⚠️ BREAKING CHANGE: Remove `parent::onBeforeWrite()` calls from extensions. `Extension` has no parent method in SS6 and calling it is a fatal error.
- ⚠️ BREAKING CHANGE: The removed `project()` function is replaced by a hardcoded path. With `use_custom_javascript` enabled, the file is now loaded from `app/client/javascript/AdvertisementsExecutive.js`. Move your custom file there if your project folder is not `app`.
- 🚨 **RISKY: `$this->owner` is still used throughout the decorator. Replace it with `$this->getOwner()`, as direct property access is deprecated.**

### `Advertisement`

- Replace `create_function()` (removed in PHP 8) with closures in the page-class filter callback. The returned callable is now a closure; behaviour is unchanged.

## Security

🚨 **CRITICAL REVIEW REQUIRED: `src/Control/AdvertisementController.php` runs destructive actions (ADMIN only) over GET with no CSRF / `SecurityToken` check. This is not fixed by the upgrade. Switch these actions to POST and validate a `SecurityToken` before release.**

## Other

- Add `.agents/` to `.gitignore`. No action needed.
