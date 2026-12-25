=== Nana Image Studio ===
Contributors: yusufkaragoz
Tags: image editor, media library, image crop, gemini, product photography
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.3.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Crop photos locally or use Google Gemini to edit product images, remove distractions and upscale photos in the Media Library.

== Description ==

Nana Image Studio opens a studio after a supported upload. You can keep the original or edit it immediately. To edit an existing image, open its attachment details in Media Library grid view and select Edit with AI.

* Drag and resize a free crop or choose one of nine aspect ratios. Crop previews use the WordPress image editor without an API key.
* Save prompt presets and select a default for new scenes.
* Describe an object to remove or mark its approximate location. Request a new background or select a target resolution. AI results vary by model and may change details.
* Compare session results and save a copy or replace the attachment.
* Allow additional roles, set site-wide request limits and see reported tokens and an optional approximate cost.
* English and Turkish interfaces are included. Saved prompts remain in their original language.

Nana Image Studio is an independent project by Yusuf Karagöz. It is not affiliated with Google.

== Installation ==

1. Install and activate Nana Image Studio. Open Settings > Nana Image Studio.
2. For AI editing, create a [Google AI Studio key](https://aistudio.google.com/api-keys). Billing or a paid plan may be required. Check [Gemini pricing](https://ai.google.dev/gemini-api/docs/pricing).
3. Use the WP_AI_IMG_API_KEY constant in wp-config.php, save a key in settings, or configure a compatible WordPress Google connector. That is the order of precedence. Test the selected model and save settings. The test checks model access only.
4. Choose the permitted roles and limits. Only administrators can request generation by default. Upload and edit permissions are required.
5. Upload a local JPEG, PNG or WebP. AI inputs must fit 9 MB before and after metadata removal. Cropping and metadata removal support sources up to 20 megapixels. Metadata removal requires GD. WordPress, PHP and hosting limits also apply.

= Upgrading from the private wp-ai-img or wp-nana packages =

Deactivate the old plugin without deleting it. Install Nana Image Studio and visit its settings as an administrator on each site. Check your model, prompts and key before removing the old package. A previously saved key is removed from the old option after successful encrypted migration. Keep a backup. Review role permissions before allowing paid use.

== External services ==

This plugin uses Google's Gemini API at generativelanguage.googleapis.com for optional image generation and editing. Cropping, opening the editor and saving images do not contact Google.

* Test connection sends the selected model and API key to Google when the administrator clicks the test button.
* Generate image sends the API key, model, image, instructions, selected region if applicable and output preferences to Google when an authorized user requests generation. Images can contain personal information. Metadata removal is enabled by default and re-encodes the outgoing copy. If disabled, embedded metadata including location may be sent. Only send images you have permission to share.
* [Gemini API terms](https://ai.google.dev/gemini-api/terms) and [Google Privacy Policy](https://policies.google.com/privacy) apply. Review your plan's data handling before use.

== Frequently Asked Questions ==

= What gets saved? =

The original upload remains in WordPress. Unsaved previews are held in the browser and discarded when the editor closes. Crop processing uses a temporary server file. Sessions expire after one hour. Each edit starts from the source attachment.

= What happens when I replace an image? =

The attachment ID is retained and the URL changes. Hardcoded links still point to the previous file, which remains on disk. There is no built-in rollback. Save a copy if unsure. Replacing closes the session.

= How do limits work? =

Site limits count generation attempts, including provider failures, per calendar day and month in the site timezone. Zero disables that period's cap. Connection checks and crops are excluded. A per-user burst limit also applies. Estimated cost uses a manually configured rate per AI output. Actual charges depend on the provider. Set Google project limits too.

= How are credentials stored? =

The settings key is encrypted using Sodium and a secret derived from WordPress salts. Changing salts requires re-entering the key. Protect database and configuration backups. Uninstall removes this site's plugin settings, encrypted key and counters. Media, original references and saved files remain. Session transients expire automatically.

== Screenshots ==

1. Choose to keep an upload or open the studio.
2. Select a scene prompt from your library.
3. Adjust the crop frame using preset ratios.
4. Mark the region containing an unwanted object.
5. Choose a target resolution.
6. Configure Gemini and prompt presets.
7. Manage AI permissions, privacy and request limits.
8. Crop on a narrow screen.

== Changelog ==

= 1.3.1 =
* Renamed the plugin to Nana Image Studio and added migration from the private 1.3.0 package.

= 1.3.0 =
* Added encrypted credentials, role permissions, site request limits, optional metadata removal and privacy policy text.
* Added WordPress translations, Turkish language files and migration from the private plugin.

= 1.2.0 =
* Added local cropping with ratio tiles and selectable output sizes.

= 1.1.1 =
* Added direct editing from the Media Library and responsive layouts.
