# Evidence: Initial Build

Commands run after implementation:

```bash
php qa/lint.php
php tests/run-tests.php
node --check assets/js/frontend.js
node --check assets/js/admin.js
```

Output captured in final report.

Latest verified run at 2026-08-26T20:02:25Z:

```text
No syntax errors detected in /home/byron/projects/brizy-product-image-carousel/includes/class-bpic-plugin.php
No syntax errors detected in /home/byron/projects/brizy-product-image-carousel/includes/class-bpic-settings.php
No syntax errors detected in /home/byron/projects/brizy-product-image-carousel/qa/lint.php
No syntax errors detected in /home/byron/projects/brizy-product-image-carousel/qa/phpstan-wordpress-stubs.php
No syntax errors detected in /home/byron/projects/brizy-product-image-carousel/tests/run-tests.php
No syntax errors detected in /home/byron/projects/brizy-product-image-carousel/brizy-product-image-carousel.php
No syntax errors detected in /home/byron/projects/brizy-product-image-carousel/uninstall.php
PHP lint passed.
OK: 18 assertions passed
JS syntax checks passed.
```

Updater verification:

```text
Release asset: brizy-product-image-carousel.zip
SHA-256: 523e03384043ce54dabeb8ee72f6afa3199e4a66084f88894b9d7b87f2ea2a0c
ZIP root: brizy-product-image-carousel
Required files present:
- brizy-product-image-carousel/brizy-product-image-carousel.php
- brizy-product-image-carousel/readme.txt
- brizy-product-image-carousel/vendor/yahnis-elsts/plugin-update-checker/plugin-update-checker.php
- brizy-product-image-carousel/includes/class-bpic-updater.php
```

Install ZIP rebuilt at `/home/byron/projects/brizy-product-image-carousel.zip` with the correct top-level plugin folder.
