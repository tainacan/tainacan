# Protecting private files

This page explains how Tainacan protects access to attachments made to private items.

## How it works

Tainacan changes the default folders WordPress uses to save attachments for items. Instead of saving attachments in folders and subfolders representing the year and month, Tainacan will save them in folders representing the collection and items ids.

Every time an attachment or a document is uploaded to an item, the file is saved under a special directory inside the uploads folder. There is a base directory for all items files, `tainacan-items` by default, and, inside this folder a `$collection_id/$item_id` folder structure.

```
uploads/2019/02 <-- WordPress default. Stores uploads for february, 2019
uploads/tainacan-items/123/456/ <-- Stores uploads for item 456 that belongs to collection 123
```

The URL for the files will always remain the plain structure, for example, `site.com/wp-content/uploads/tainacan-items/1234/2345/file.jpg`. However, in the file system, collections and items folders can be prefixed, indicating they are protected folders.

So if the item with ID `2345` is private, the folder will be called, for example, `_x_2345`.

Since the URL and the folder in the filesystem don't match, trying to access this file would result in a 404 error. But then Tainacan will detect this and will into the prefixed folders for it.

If it finds, it will check whether the current user can read the item and then serve it for authorized users, or leave a 404 response for non-authorized users.

A special `.htaccess` rule will block access to any URL that has a folder starting with the `_x_` prefix, so the only way to access these files will be using the plain URL and passing through this permission check.

Every time you edit an item or a collection, or even bulk edit items, the folders will be renamed accordingly.

## Item thumbnails

New PDF covers, oEmbed previews, images uploaded specifically as thumbnails and crops are saved as attachments in the item's folder. Tainacan identifies these dedicated files by their WordPress attachment context, `tainacan-item-thumbnail`. They stay out of the public attachment gallery even after the thumbnail changes. Selecting an ordinary item photo without cropping keeps it in the gallery. The current document is still excluded from the default attachment list.

The item thumbnail picker shows the item's images and its current thumbnail, including a legacy thumbnail stored elsewhere. Replacing a legacy thumbnail leaves the original file in place. Previously created files outside item folders can still be publicly accessible. Older thumbnails already attached to the item without the dedicated context can appear as ordinary gallery photos.

> [!WARNING]
> On servers that ignore `.htaccess`, including nginx, block direct requests to prefixed directories and route missing item files to WordPress, including requests for image extensions. Verify that authorized users can load the clean URLs and anonymous visitors cannot load either URL for a private item.

### Migrate existing thumbnails

Upgrading Tainacan leaves existing files in place. To migrate them, open **Management Tools → Migrate legacy item thumbnails** as a site administrator, choose **Copy** or **Move**, and select **Run**. You can follow the job on the **Processes** page.

Both modes check the current thumbnail of each item across all collections, including private items and drafts. For each image outside the item's folder, Tainacan copies the image and its sizes into that folder, creates a new attachment and selects it as the thumbnail. A shared image gets one copy per item. Each copy follows its destination item's access rules. Allow space for all copies before you start.

| Mode | What happens to the original |
| --- | --- |
| **Copy** | Keeps every original. Existing URLs continue to work and can still expose private images. If the image was already attached to the item, both photos may appear in its gallery. |
| **Move** | After processing all items, permanently deletes unattached originals and originals copied for their own parent item. Tainacan keeps an original if a copy failed, an item already uses it in its own folder, or the owner did not participate. Retained files may remain public. |

> [!WARNING]
> Back up the database and uploads before choosing **Move**. Tainacan does not search the rest of the site for other uses of eligible originals. Deletion may remove featured images from other posts and break embedded images or direct links. Copies already in item folders are skipped, so running **Move** after **Copy** will not clean up the originals left by that copy operation.

You can also use WP-CLI. Preview the operation with `--dry-run`, then run **one** of the two modes. The default batch size is 25. Move asks for confirmation unless you supply `--yes`.

```sh
wp tainacan move-attachments-to-items-folder --thumbnails=move --dry-run
wp tainacan move-attachments-to-items-folder --thumbnails=copy
wp tainacan move-attachments-to-items-folder --thumbnails=move --batch-size=25
```

Without `--thumbnails`, the command runs the separate migration for installations predating version 0.11. Neither thumbnail mode searches for previously replaced images.

### Rerunning the migration

Completed changes remain in place if a job stops. Both modes skip thumbnails already in their item folders and retry copies that failed. Review the final counts and the process log or CLI output for item IDs, attachment IDs and reasons for keeping originals.

- **Pending deletions.** If Move stops after queuing an original or WordPress refuses to delete its attachment, run **Move** again after resolving the problem. Move rechecks the original and its replacement after scanning all items, even if it made no new copies. A Move dry run counts pending deletions without changing anything. **Copy** leaves them pending.
- **Files without attachment records.** If WordPress deletes a record but leaves files behind, the error log or CLI output lists the former attachment ID and each path relative to the uploads directory. Check whether each file is still needed and remove it manually only if safe. Future runs will never try to delete these files by path.
- **Records without deletion information.** If WordPress clears the attachment metadata but fails to remove the record, Move can no longer verify the deletion. Review the reported attachment ID and file path manually.

In this example, three items received new thumbnails. Running **Move** again can retry one deletion. Select **See error log** to identify the two cases that need manual review.

![Management Tools showing one pending deletion, one incomplete attachment record and one file left without a record.](./_assets/images/thumbnail-migration-results.png)

For private items, verify that old public URLs no longer serve sensitive images and clear any cached copies.

## Protecting folders

You need to add a rule to your `.htaccess` to block access to all prefixed folders inside your uploads directory. This could be done with a rule like this:

```
RewriteRule ^wp-content/uploads/tainacan-items/.*_x_\d+/.+$ - [F,L]
```

This line will go right below the `RewriteEngine On` line.

Even if a person manages to find out the real file path, with the prefixed folder name, he/she will not be able to access it, only via the clean URL that will go through the permission check.


## Changing base folder and prefixes

The base folder for items attachments can be changed setting the `TAINACAN_ITEMS_UPLOADS_DIR` constant in `wp-config.php`. The default value is `tainacan-items`.

The prefix for private folders can be changed setting the `TAINACAN_PRIVATE_FOLDER_PREFIX` constant in `wp-config.php`. The default value is `_x_`.

> [!WARNING]
> These constants must be set in a fresh install. If they are changed after there are uploads, all the links to the existing files will break.


## Moving attachments from versions before 0.11

If you are upgrading from an older version of Tainacan and already have files attached to items everything will keep working as usual. The changes will only be applied to new files uploaded from this point on. Old files will still be in the default WordPress folder structure.

If you want to move old files to the new structure there is a Command-Line command you can run to do this, using WP CLI.

```
wp tainacan move-attachments-to-items-folder
```

> [!WARNING]
> Make a backup of your site before running this and check if everything is in place afterward, if they are not, recover your backup.

It is a good idea to do a dry run before just to check if the command runs till the end and have an idea of the files that will be affected:

```
wp tainacan move-attachments-to-items-folder --dry-run
```

