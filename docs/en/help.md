# Troubleshooting
## Edit with AI is missing

Switch from list to grid view in the Media Library. Open a local JPEG, PNG or WebP. Check upload and attachment editing permissions. Deactivate the older wp-nana or wp-ai-img plugin if it is active.

## Metadata removal failed

Enable PHP GD. Reduce the image to under 20 megapixels. AI inputs must be at most 9 MB both before and after cleaning. Try a smaller JPEG. Check WordPress and PHP upload limits too.

## Connection works but generation fails

The test checks model access only. Check the [key source](gemini.md), output size supported by your model and provider quota. If no image comes back, try shorter instructions and a 1K target.

## Error 429 or wait one minute

For the per-user burst limit, stop sending requests for a full minute. For a site limit message, review [daily and monthly counters](privacy.md). For a Gemini quota message, check the Google project quota. Repeated attempts may consume your site allowance.

## Session expired or source changed

Refresh the library, open the current attachment and repeat the edit. Unsaved results cannot be restored.

## Get support

[Open a GitHub issue](https://github.com/hidemyas/nana-image-studio/issues/new) or [contact me on WhatsApp](https://wa.me/905102207550?text=Hi%20Yusuf%2C%20I%20need%20help%20with%20Nana%20Image%20Studio.). Include WordPress, PHP and plugin versions, file type and size, steps and error text. Never share keys, private images or session details.

---

[← Permissions, privacy and limits](privacy.md)　
