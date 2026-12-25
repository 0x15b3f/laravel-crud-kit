# Changelog

All notable changes to this project are documented in this file. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [semantic versioning](https://semver.org/).

## 1.0.0 - unreleased

### Added

- `php artisan make:crud` generates a migration, an Eloquent model, a resource controller, a form request, a resource route and five Arabic RTL Blade views.
- Field syntax `name:type`, `name:type?` for nullable fields and `name:type:التسمية` for an Arabic label, with the types `string`, `text`, `longText`, `email`, `url`, `ip`, `uuid`, `integer`, `bigInteger`, `smallInteger`, `tinyInteger`, `decimal`, `float`, `boolean`, `date`, `dateTime`, `timestamp`, `time` and `json`.
- Options `--label`, `--label-plural`, `--prefix`, `--force` and `--no-route`.
- Config published with `php artisan vendor:publish --tag=crud-kit-config`: namespaces, output paths, default route prefix, layout, `ui.app_name`, `ui.per_page` and the Arabic label dictionary.
- Package layout and views published with `php artisan vendor:publish --tag=crud-kit-views`; the layout uses Tailwind from a CDN, and switches to `@vite('resources/css/app.css')` when the host app has a build manifest.
- Existing files are skipped unless `--force` is passed, and an existing migration is rewritten instead of duplicated.

### Known limitations

- No relationships: no foreign keys, `belongsTo` or `hasMany`.
- No file or image upload fields.
- Generated routes carry no auth middleware.
- Search covers the text fields only (`string`, `text`, `longText`, `email`, `url`).
- Model names are a single segment; `Admin/Post` is not supported.
