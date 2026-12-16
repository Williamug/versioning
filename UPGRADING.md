# Upgrading from v3 to v4

v4 is a rewrite for Laravel only. Your published config file and `app_versions` table keep working without changes.

## Breaking changes

- **Vanilla PHP is no longer supported.** `StandaloneVersioning` was removed, and `app_version()` needs Laravel. Stay on v3 if you use the package without Laravel.
- **`commit()` can return `null`.** It used to return the tag or the fallback version when the commit was unknown.
- **`tag-commit` always contains the commit when it is known**: `v1.0.0-abc1234`. It used to be the output of `git describe`.
- **Git is used before `composer.json`**, as was already documented.
- **`app_version()` uses the package config**, including its cache, database and version files. It used to only read git in the current directory.
- **The `format` option is now used** by `app_version()` and `@app_version`. Check its value if you published the config file.
- **An unknown format throws a `ValueError`** instead of returning the tag.
- **The prefix is only removed before a number**, and also from the fallback version.
- **The `AutoSyncVersionFromFile` middleware was removed.** Version files are now synced when the version is read. Remove the middleware if you registered it yourself.
- **Custom models must extend `AppVersion`.**
- **Blade directives escape their output.**

## Recommended

Import the facade from its own namespace. The old class still works, but is deprecated:

```diff
-use Williamug\Versioning\Versioning;
+use Williamug\Versioning\Facades\Versioning;
```

If you deploy with git, add `php artisan version:clear` to your deployment script.
