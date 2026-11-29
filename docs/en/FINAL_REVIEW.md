# Final review

## Fixed
- src/Model/AdvertisementDecorator.php: removed `parent::onBeforeWrite()` (Extension has no parent method in SS6, fatal error).
- src/Model/AdvertisementDecorator.php: removed call to `project()` (removed in SS6); now uses `app/client/javascript/...`.
- src/Model/Advertisement.php: replaced `create_function()` (removed in PHP 8) with closures.

## 🚨 Security issues needing a human
- src/Control/AdvertisementController.php: destructive actions (ADMIN only) run on GET with no CSRF/SecurityToken check.

## ⚠️ Upgrade work still to do
- src/Model/AdvertisementDecorator.php: `$this->owner` still used; consider `$this->getOwner()`.
