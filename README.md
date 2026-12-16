# Versioning

[![Latest Version on Packagist](https://img.shields.io/packagist/v/williamug/versioning.svg?style=flat-square)](https://packagist.org/packages/williamug/versioning)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/williamug/versioning/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/williamug/versioning/actions?query=workflow%3Arun-tests+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/williamug/versioning.svg?style=flat-square)](https://packagist.org/packages/williamug/versioning)
[![License](https://img.shields.io/packagist/l/williamug/versioning.svg?style=flat-square)](LICENSE.md)

Display the version of your Laravel application. It is read from git tags, from version files when you deploy without git, or from a deployment history in your database.

```blade
<footer>MyApp @app_version</footer> {{-- MyApp v1.0.0 --}}
```

## Requirements

- PHP 8.2 or higher
- Laravel 10, 11, 12 or 13

Upgrading from v3? See [UPGRADING.md](UPGRADING.md).

## Installation

```bash
composer require williamug/versioning
```

Optionally publish the config file:

```bash
php artisan vendor:publish --tag="versioning-config"
```

## Usage

| Format       | Facade                        | Blade                         | Example              |
|--------------|-------------------------------|-------------------------------|----------------------|
| `tag`        | `Versioning::tag()`           | `@app_version_tag`            | `v1.0.0`             |
| `full`       | `Versioning::full()`          | `@app_version_full`           | `v1.0.0-5-gabc1234`  |
| `commit`     | `Versioning::commit()`        | `@app_version_commit`         | `abc1234`            |
| `tag-commit` | `Versioning::tagWithCommit()` | `@app_version('tag-commit')`  | `v1.0.0-abc1234`     |

```php
use Williamug\Versioning\Facades\Versioning;

Versioning::tag();

app_version();         // the default format from the config
app_version('commit');
```

`full` shows the number of commits since the tag, and equals `tag` when there are none or when it is unknown. `commit` is `null` when the commit is unknown.

## Where the version comes from

The first source that has a version is used. Its tag and commit are never mixed with those of another source.

1. **Database**, if enabled
2. **Version files**: `version.txt` and the optional `commit.txt`
3. **Git**: the latest tag
4. **composer.json**: its `version` field
5. **Fallback**: `APP_VERSION` from your `.env`, or `dev`

If a source fails, for example because the database is down, the error is reported and the next source is used.

### Deploying with FTP

FTP deployments usually leave out the `.git` directory, so the server cannot read your tags. Save the tag to a file before uploading instead. Add this once to your GitHub Actions deployment workflow:

```yaml
- uses: actions/checkout@v4
  with:
    fetch-depth: 0 # also downloads the tags

- name: Create version files
  run: |
    git describe --tags --abbrev=0 > version.txt
    git rev-parse --short HEAD > commit.txt

# ...your existing FTP upload step
```

Every deployment now shows the latest tag, whether it was started by a release, a tag or a push to a branch. You do not need the database or any command on the server.

- Create your first tag before you deploy, because the step fails when there are no tags.
- If your workflow uploads only certain files, include `version.txt` and `commit.txt`. They belong in your project root, next to `composer.json`.

### Deployment history in the database (optional)

You only need this if you want to keep a record of past deployments.

```bash
php artisan vendor:publish --tag="versioning-migrations"
php artisan migrate
```

```env
VERSIONING_USE_DATABASE=true
```

A new `version.txt` is now recorded automatically the first time the version is read after a deployment. Set `VERSIONING_AUTO_SYNC=false` to turn that off.

You can also record a version yourself. It stays current until the next deployment changes the version files:

```bash
php artisan version:store v1.0.0 --commit=abc1234 --release="Spring release"
```

```php
use Williamug\Versioning\Models\AppVersion;

AppVersion::store('v1.0.0', commit: 'abc1234', metadata: ['environment' => 'production']);

AppVersion::current();
AppVersion::latest('deployed_at')->get(); // the history
```

To use your own model, extend `AppVersion` and set it as `model` in the config.

## Caching

The version is cached for an hour. New version files and versions stored with `version:store` or the model take effect immediately.

When you deploy with git, clear the cached version in your deployment script:

```bash
php artisan version:clear
```

## Environment variables

| Variable                    | Default | Purpose                                     |
|-----------------------------|---------|---------------------------------------------|
| `APP_VERSION`               | `dev`   | Shown when no version can be found          |
| `VERSIONING_FORMAT`         | `tag`   | Format used by `app_version()`              |
| `VERSIONING_INCLUDE_PREFIX` | `true`  | `false` shows `1.0.0` instead of `v1.0.0`   |
| `VERSIONING_CACHE_ENABLED`  | `true`  | Cache the version                           |
| `VERSIONING_CACHE_TTL`      | `3600`  | Cache lifetime in seconds                   |
| `VERSIONING_USE_DATABASE`   | `false` | Read versions from the database             |
| `VERSIONING_AUTO_SYNC`      | `true`  | Record new version files in the database    |

## Troubleshooting

If `dev` is displayed:

- Check that you have a tag (`git tag`) or a `version.txt` in your project root.
- Run `php artisan version:clear`.
- Run `git describe --tags` in your project as the user that runs PHP. If git reports "dubious ownership", add your project to that user's `safe.directory` setting.
- Check that `proc_open` is not disabled in PHP. If it is, use version files.

## Testing

```bash
composer test
composer analyse
composer format
```

## Changelog

See [CHANGELOG](CHANGELOG.md).

## Contributing

See [CONTRIBUTING](CONTRIBUTING.md).

## Security

See [our security policy](SECURITY.md).

## Credits

- [Asaba William](https://github.com/williamug)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). See [License File](LICENSE.md).
