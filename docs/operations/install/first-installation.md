# First installation

Check the [requirements](requirements.md). Download the supplied Composer bundle and extract it outside the web root. Keep the bundle at that location for Composer. Use the existing `composer.local.json` or create one with an empty JSON object `{}`.

In the MediaWiki root, run the helper with the absolute path to the extracted bundle.

```sh
python3 /path/to/bundle/composer-upgrade.py --first-install \
  --input composer.local.json --output composer.local.sws-1.0.5.json
```

Review the generated file and use it as `composer.local.json`. Enable the standard MediaWiki Composer plugins `wikimedia/composer-merge-plugin` and `composer/installers` in the root Composer configuration.

```sh
composer update aufeinwort/semantic-wikischema --with-dependencies --no-dev --no-scripts --prefer-dist
composer check-platform-reqs --no-dev
```

Composer installs only SWS under `extensions/SemanticWikiSchema`. Continue with [LocalSettings.php](configuration.md).
