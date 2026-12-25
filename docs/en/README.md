# Quick start
WP Nana 1.3.0 adds an image studio to the WordPress Media Library. Start by cropping a product photo to a square and saving a copy. This needs no Google account or API key.

## Install the plugin

1. Check for **WordPress 6.5 or later** and **PHP 8.0 or later**. Back up your site first.
2. [Download WP-Nana-1.3.0.zip](https://github.com/hidemyas/wp-nana/releases/download/v1.3.0/WP-Nana-1.3.0.zip). Choose the attached release package instead of the automatically generated source archive.
3. Go to **Plugins → Add New Plugin → Upload Plugin**. Select the unopened ZIP, click **Install Now**, then **Activate**.
4. Look for **Settings → WP Nana**. If you only need cropping, leave the Gemini connection blank.

## Edit your first photo

1. Open **Media → Library** in grid view. Upload a local JPEG, PNG or WebP.
2. Open the studio after uploading. Choose **Keep original** to leave the file untouched. For an existing photo, open its attachment details and choose **Edit with AI**.
3. Choose **Crop → 1:1** and center the product. Click **Apply crop**, then **Save as new image**.
4. Return to the library. You should see a separate square copy alongside the original.

![Choose how to use an upload](../images/screenshot-1.png)

> The interface follows your WordPress user language. Saved instructions stay in their original language.

## Upgrade from the older package

If your old plugin folder is wp-ai-img, deactivate it without deleting it. Activate the new ZIP and open settings as an administrator. Re-enter the key, check your model and prompts, and review role permissions. Remove the old package only after verifying migration.

---

[Connect Gemini →](gemini.md)
