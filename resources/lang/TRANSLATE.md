# Translate EasyEdit

If you want to translate EasyEdit to your language, please follow the instructions below

### Updating an existing language

1. Fork the repository and use the current development branch.
2. Edit the translation in your preferred text editor (NOTE: Do not translate variables (e.g. `{expected}`))
3. Add yourself to the Author list & update the change date
4. Update the file if your repository & create a pull request

You can test your translation by using the "custom" language and editing "messages.yml"

### Creating a new language

Start with the [english translation](https://github.com/platz1de/EasyEdit/tree/dev/resources/lang/eng.yml) and update it accordingly<br>
Name the file with the language code used by the server. Most codes follow ISO 639-3. Axolotl-PM uses `chs` for Simplified Chinese.

Keep the new file's keys, placeholders, formatting codes, command names and flags aligned with `eng.yml`. Run `php tests/language-keys.php` from the plugin root and add the code to the language list in `config.yml` and the README.

If you don't want to create a pull request, you can paste your translation at websites like https://pastebin.com/ and create a new issue<br>
Thank you for your contribution!
