# 🛠️ Widget Enhancer

Add **clickable titles** and **Quick View** to Rukovoditel's native **Summary widgets**.

## ✨ Features

- **Quick View** — Click a COUNT bar, label, or table row to see matching records.
- **Custom fields & pagination** — Show up to 8 extra fields per entity, with 10–50 records per page.
- **Clickable titles** — Optionally link widget titles to internal Rukovoditel pages.
- **Easy configuration** — Configure widgets individually, with a shortcut beside **Widget groups** on the native **Widgets** page.
- **Native interface** — Uses Rukovoditel's existing styles.

<img width="1672" height="941" alt="Widget Enhancer UI Showcase" src="https://github.com/user-attachments/assets/33aa33af-37c6-4257-9990-06b60c7a95ac" />

## ⚙️ Requirements

- **Rukovoditel 3.7+**, with native Widgets available.
- Administrator access. **No paid Extension required.**

## 📦 Installation

1. Download the installation ZIP from [Releases](https://github.com/danuthintariu/Widget_Enhancer/releases) and extract it into your Rukovoditel root. The files should be in `plugins/widget_enhancer/`.
2. Add `widget_enhancer` to `AVAILABLE_PLUGINS` in `config/server.php`. If the constant does not exist, add:

   ```php
   define('AVAILABLE_PLUGINS', 'widget_enhancer');
   ```

   If it already exists, append `,widget_enhancer` to its current value; do not redefine it.
3. Sign in as administrator and open **Widget Enhancer** from the menu or the shortcut beside **Widget groups** on the native **Widgets** page.
4. Choose **Configure** for a Summary widget, enable the desired options, and save.

No database migrations or additional tables are needed.

## 🔄 Updating or removing

- **Update:** Replace the files in `plugins/widget_enhancer/`. Keep `AVAILABLE_PLUGINS` and saved settings. Reload any open configuration form.
- **Disable:** Remove `widget_enhancer` from `AVAILABLE_PLUGINS`.
- **Remove:** Disable first, then delete `plugins/widget_enhancer/`. Native widgets remain intact; saved plugin settings remain in the database unless deleted separately.

## 🌐 Languages

**Available:** 
- 🇬🇧 English
- 🇷🇴 Romanian
  
**Contribute:**
  - Help translate Widget Enhancer on your language using [Crowdin](https://crowdin.com/project/widget-enhancer).

<a title="Crowdin" target="_blank" href="https://crowdin.com/project/widget-enhancer"><img src="https://badges.crowdin.net/widget-enhancer/localized.svg"></a> 
<a href="https://github.com/danuthintariu/Widget_Enhancer/blob/main/LICENSE"><img alt="License: MIT" src="https://img.shields.io/badge/License-MIT-248049"></a>
