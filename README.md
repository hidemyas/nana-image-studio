![Nana Image Studio](docs/images/banner-1544x500.png)

# Nana Image Studio · 1.3.1

English | [Türkçe](README.tr.md)

Local cropping and optional Google Gemini tools for the WordPress Media Library.

[⬇ Installable ZIP](https://github.com/hidemyas/nana-image-studio/releases/download/v1.3.1/Nana-Image-Studio-1.3.1.zip) · [Image studio for WordPress](https://yusufkaragoz.tr/en/nana-image-studio/) · [📖 Documentation](https://yusufkaragoz.tr/docs/nana-image-studio/en/)

![Nana Image Studio](docs/images/screenshot-2.png)

## Installation

1. Check for **WordPress 6.5 or later** and **PHP 8.0 or later**. Back up your site first.
2. [Download Nana-Image-Studio-1.3.1.zip](https://github.com/hidemyas/nana-image-studio/releases/download/v1.3.1/Nana-Image-Studio-1.3.1.zip). Choose the attached release package instead of the automatically generated source archive.
3. Go to **Plugins → Add New Plugin → Upload Plugin**. Select the unopened ZIP, click **Install Now**, then **Activate**.
4. Look for **Settings → Nana Image Studio**. If you only need cropping, leave the Gemini connection blank.

## Upgrade from the older package

If you use WP Nana 1.3.0 (wp-nana) or wp-ai-img, back up your site first. Deactivate the old plugin without deleting it. The folder name has changed to **nana-image-studio**, so install and activate the ZIP as a separate plugin.

On each site, open **Settings → Nana Image Studio** as an administrator. Settings, the encrypted key and usage counters from 1.3.0 migrate to separate records. Review your model, prompts, permissions and limits. Use **Test connection** to verify access. Only then remove the old package.

## Documentation

* [Quick start](docs/en/README.md)
* [Connect Gemini](docs/en/gemini.md)
* [Local cropping](docs/en/crop.md)
* [AI tools](docs/en/tools.md)
* [Compare and save](docs/en/save.md)
* [Permissions, privacy and limits](docs/en/privacy.md)
* [Troubleshooting](docs/en/help.md)

## Data and costs

Scene creation, object removal, background removal and upscaling use Google Gemini and may incur charges. Local cropping does not use this connection. AI requests send your image and instructions to Google. Use only images you have permission to share.

[GPL-2.0-or-later](LICENSE) · Yusuf Karagöz · [Report a bug](https://github.com/hidemyas/nana-image-studio/issues/new)
