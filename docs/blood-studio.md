# Blood & Pora.UI Source

The `.blood` files in this repository (`main.blood`, `engine.blood`, `html_mutator.blood`, `model.blood`, `corpus.blood`, `openlinks_tests.blood`, `package.blood`, `package.lock`) are a standalone Blood `0.0.25` + Pora.UI application.

They are **not** required to install or run the WordPress plugin (`link-vein.php`, `includes/`, `assets/`), and they are excluded from release zips.

## Build & Run

Keep `BLOOD_DB` outside the repository directory:

```sh
export BLOOD=/path/to/blood-0.0.25
export BLOOD_DB=/tmp/blood-025-link-vein

$BLOOD pkg lock
$BLOOD check
$BLOOD test --guard
$BLOOD run openlinks.main
```
