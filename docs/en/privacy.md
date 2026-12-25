# Permissions, privacy and limits
## Who can edit?

Only administrators can generate images by default. Under **Settings → Nana Image Studio → AI access**, enable only the roles that need it and save. Users also need upload permission and permission to edit the attachment. Local crops require no AI permission.

![Roles, metadata removal and request limits](../images/screenshot-7.png)

## What goes to Google?

- **Cropping, opening the studio and saving** do not contact Google.
- **Test connection** sends the model and API key to Google.
- **Generate image** sends the key, model, image copy, instructions, selected region if present and output preferences to Gemini.

Metadata removal is on by default. GD re-encodes the outgoing copy. Turning it off may expose embedded location data. This process does not hide faces or addresses visible in the picture. Use only images you have permission to share. Review the [Gemini terms](https://ai.google.dev/gemini-api/terms) and [Google privacy policy](https://policies.google.com/privacy).

## Limit usage

Under **Site request limits**, try 10 daily and 100 monthly. Generation stops at whichever cap is reached first. Periods reset in the site timezone. Zero disables the corresponding cap. Provider failures count as attempts. Connection tests and crops are excluded.

**Estimated USD per image** uses your manual rate. Zero hides estimates. Check actual charges with your provider and configure project quotas too.

## Uninstall

Deleting the plugin removes this site's settings, encrypted key and counters. Saved files and original references remain. Temporary session records expire automatically.

---

[← Compare and save](save.md)　[Troubleshooting →](help.md)
