# Connect Gemini
Scene creation, object removal, background removal and upscaling use Google Gemini and may incur charges. Local cropping does not use this connection.

## Set up a key

1. Create a project key in [Google AI Studio](https://aistudio.google.com/api-keys). Check model access and [pricing](https://ai.google.dev/gemini-api/docs/pricing).
2. Under **Settings → Nana Image Studio → Gemini connection**, enter the API key. Choose an **Image model** and click **Save settings**.
3. Use **Test connection** to verify model access. This test sends no photo and does not guarantee enough quota for generation.
4. Set [request limits](privacy.md) before running a single trial with a non-sensitive photo.

![Gemini model and prompt settings](../images/screenshot-6.png)

## Which key is active?

The plugin checks **WP_AI_IMG_API_KEY** in wp-config.php first, then the encrypted key in settings, then a compatible WordPress Google connector. If changing the saved key has no effect, check **Key source**.

Saving a key in settings requires PHP Sodium. Re-enter the key after changing WordPress salts. Keep credentials out of support messages, screenshots and Git.

## Prompt library

Choose **Add prompt** and name it “Catalog”. Enter the instructions below, mark it as **Default** and save. New uploads start with this preset selected. Nothing is generated until you click **Generate image**.

> Place the product on a light gray background with soft light from the upper left. Preserve the label, logo and proportions. Add a subtle contact shadow.

---

[← Quick start](README.md)　[Local cropping →](crop.md)
