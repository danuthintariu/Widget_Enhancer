# Widget Enhancer
<a title="Crowdin" target="_blank" href="https://crowdin.com/project/widget-enhancer"><img src="https://badges.crowdin.net/widget-enhancer/localized.svg"></a>
<a href="https://github.com/danuthintariu/Widget_Enhancer/blob/main/LICENSE"><img alt="License: MIT" src="https://img.shields.io/badge/License-MIT-248049"></a>

Widget Enhancer adds clickable titles and Quick View to Rukovoditel's native **Summary widgets**.

## Features

- **Clickable titles** — Optionally link a widget title to another page in Rukovoditel.
- **Quick View** — Click a COUNT chart bar, axis label, or table row to see the records behind the result.
- **Custom fields** — Choose up to eight additional fields per entity and display 10–50 records per page.
- **Easy access to settings** — Adds a **Widget Enhancer** button next to **Widget groups** on the native **Widgets** page, giving administrators a direct shortcut to the plugin configuration.
- **Native interface** — Uses Rukovoditel's existing styles.

Each Summary widget can be configured independently.

<img width="1672" height="941" alt="Widget Enhancer UI Showcase" src="https://github.com/user-attachments/assets/33aa33af-37c6-4257-9990-06b60c7a95ac" />

## Requirements

- **Rukovoditel 3.7 or newer**, with the native Widgets feature available.
- Administrator access to install and configure the plugin.

The paid Rukovoditel Extension is **not required**.

## Installation

1. Download the installation ZIP from [Releases](https://github.com/danuthintariu/Widget_Enhancer/releases) and extract it into the root directory of your Rukovoditel installation. The plugin should be located at `plugins/widget_enhancer/`.
2. Open `config/server.php` and add `widget_enhancer` to the `AVAILABLE_PLUGINS` list.

   If `AVAILABLE_PLUGINS` is not defined, add:

   ```php
   define('AVAILABLE_PLUGINS', 'widget_enhancer');
   ```

   If it is already defined, just add `,widget_enhancer` to its existing value. Keep the other plugins and do not define the constant a second time.
4. Sign in as administrator and open **Widget Enhancer** from the application menu, or use the new **Widget Enhancer** button next to **Widget groups** on the **Widgets** page.
5. Select **Configure** for a Summary widget, enable the features you want, and save.

No additional database tables or migrations are needed.

## How Quick View works

When Quick View is enabled, clicking a **COUNT** result opens a paginated list of matching records. You can choose which additional fields appear for each entity.

Quick View follows Rukovoditel's record and field permissions, including user-group permissions and individual User Roles. Users only receive details they are allowed to view. As a result, the number of visible records may be smaller than the COUNT displayed on the widget.

Quick View supports **COUNT** calculations only. Field values appear as plain text rather than rich editors or file previews.

If the installed Rukovoditel version does not include native Widgets, the plugin displays a compatibility notice instead of loading widget data.

## Updating

1. Replace the contents of `plugins/widget_enhancer/` with the files from the new release.
2. Leave the `AVAILABLE_PLUGINS` entry and saved plugin settings in place. Reload any configuration page that was open during the update.

## Disabling or removing

To disable the plugin, remove `widget_enhancer` from the `AVAILABLE_PLUGINS` list in `config/server.php`.

To remove it completely from the filesystem, disable it first and then delete `plugins/widget_enhancer/`. This does not delete native Rukovoditel widgets or their calculations. Saved plugin settings remain in the database unless removed separately.

## Localization

- **Languages:** English, Romanian
- **Contribute:** Help translate Widget Enhancer into your language on [Crowdin](https://crowdin.com/project/widget-enhancer).

