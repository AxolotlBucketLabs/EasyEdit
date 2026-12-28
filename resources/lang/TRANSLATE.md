# Translate EasyEdit

## Update a translation

Edit the locale file in `resources/lang/` using `eng.yml` as the source. Read the related command or task before translating a message so the wording matches what players see.

Keep keys, placeholders such as `{world}`, formatting codes such as `§c`, command names, and flags unchanged. Save the file as UTF-8 without a byte order mark. Use the project's existing terminology and update the author and date comments when appropriate.

Run the structural checks from the plugin root.

```sh
php tests/language-keys.php
```

Ask another reader familiar with the language to review meaning, spelling, and natural wording. The structural check cannot verify translation quality.

To try a translation on a disposable server, set `language` to `custom` in the plugin's `config.yml`. Copy the translated message entries into the generated `messages.yml`, keeping its `message-version` value. Restart the server to load the messages.

## Add a language

Copy `eng.yml` to a file named for the language code used by Axolotl-PM. Most codes follow ISO 639-3. Axolotl-PM uses `chs` for Simplified Chinese.

Add the code to the language list in `resources/config.yml` and update the language table in the README. Run the same structural checks and request a language review.
