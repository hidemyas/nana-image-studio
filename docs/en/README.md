# Quick start
Nana Image Studio 1.3.1 adds an image studio to the WordPress Media Library. Start by cropping a product photo to a square and saving a copy. This needs no Google account or API key.

## Install the plugin

1. Check for **WordPress 6.5 or later** and **PHP 8.0 or later**. Back up your site first.
2. [Download Nana-Image-Studio-1.3.1.zip](https://github.com/hidemyas/nana-image-studio/releases/download/v1.3.1/Nana-Image-Studio-1.3.1.zip). Choose the attached release package instead of the automatically generated source archive.
3. Go to **Plugins → Add New Plugin → Upload Plugin**. Select the unopened ZIP, click **Install Now**, then **Activate**.
4. Look for **Settings → Nana Image Studio**. If you only need cropping, leave the Gemini connection blank.

## Edit your first photo

1. Open **Media → Library** in grid view. Upload a local JPEG, PNG or WebP.
2. Open the studio after uploading. Choose **Keep original** to leave the file untouched. For an existing photo, open its attachment details and choose **Edit with AI**.
3. Choose **Crop → 1:1** and center the product. Click **Apply crop**, then **Save as new image**.
4. Return to the library. You should see a separate square copy alongside the original.

![Choose how to use an upload](../images/screenshot-1.png)

> The interface follows your WordPress user language. Saved instructions stay in their original language.

## Upgrade from the older package

If you use WP Nana 1.3.0 (wp-nana) or wp-ai-img, back up your site first. Deactivate the old plugin without deleting it. The folder name has changed to **nana-image-studio**, so install and activate the ZIP as a separate plugin.

On each site, open **Settings → Nana Image Studio** as an administrator. Settings, the encrypted key and usage counters from 1.3.0 migrate to separate records. Review your model, prompts, permissions and limits. Use **Test connection** to verify access. Only then remove the old package.

---

[Connect Gemini →](gemini.md)
