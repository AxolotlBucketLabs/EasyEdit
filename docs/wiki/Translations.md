# Translations

EasyEdit includes 16 language files. See the [language list](../../README.md#configuration) and [translation guide](../../resources/lang/TRANSLATE.md) for current instructions.

## Update a language

1. Fork [EasyEdit](https://github.com/AxolotlBucketLabs/EasyEdit) and use the `main` branch.
2. Edit the relevant file in [resources/lang](../../resources/lang/). Keep keys, placeholders such as `{expected}`, and formatting codes unchanged.
3. Update the author and date comments when appropriate. Run `php tests/language-keys.php` with the server dependencies configured as described in [local verification](../TESTING.md).
4. Submit a pull request with the changes.

To try a translation, set `language` to `custom` in the plugin configuration, copy the entries into `messages.yml` and restart a disposable server.

## Add a language

Start with [the English file](../../resources/lang/eng.yml). Use the language code recognized by Axolotl-PM, update the language list in `resources/config.yml` and run the same checks. Most codes follow [ISO 639-3](https://iso639-3.sil.org/code_tables/639/data?field_iso639_cd_st_mmbrshp_639_1_tid=94671). Axolotl-PM uses `chs` for Simplified Chinese.

[Original wiki page](https://github.com/platz1de/EasyEdit/wiki/Translations)
