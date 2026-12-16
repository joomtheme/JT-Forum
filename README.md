<p align="center">
  <img src="docs/images/jt-forum.svg" width="80" height="80" alt="JT Forum">
</p>

<h1 align="center">JT Forum</h1>

<p align="center">
  <img src="docs/images/platform.svg" alt="JT Forum 1.3.0 · Joomla 6.2.2+ · PHP 8.3–8.5 · GPL-2.0-or-later">
</p>

<p align="center">
  <strong>English</strong> · <a href="README.tr-TR.md" lang="tr">Türkçe</a>
</p>

<p align="center">
  <a href="https://github.com/joomtheme/JT-Forum/releases/download/v1.3.0/pkg_jtforum-1.3.0.zip"><strong>Download JT Forum 1.3.0 (ZIP)</strong></a> · <a href="dist/pkg_jtforum-1.3.0.zip.sha256">SHA-256</a> · <a href="archive/">Previous versions</a>
</p>

JT Forum is a free, open-source forum extension for Joomla, built by [Joomla! Türkiye](https://joomlatr.org/). Members use their existing Joomla accounts to ask questions, share answers and follow discussions.

Inspired by [Discourse](https://www.discourse.org/), the topic timeline lets readers jump straight to the accepted answer, even when it’s several pages into a discussion.

![A JT Forum discussion in Cassiopeia with category navigation, a highlighted answer and a timeline linking to the solution](docs/images/topic.png)

## For your community

- **Browse categories.** The forum homepage and Categories page show only top-level cards. Featuring a child category does not add a homepage card. Open a parent or use the indented links in the navigation to reach its children.
- **Find a discussion.** Browse categories and Joomla tags, filter by solved or unsolved topics, or search the whole site with Joomla Smart Search. Expand “What does search include?” for the indexing rules. Only public, published forum topic titles in all-language category paths are indexed. Messages and attachments are excluded.
- **Follow a conversation.** Follow a single topic or an entire category. Members can opt in to email notifications separately.
- **Navigate a topic.** Beginning, Latest and accepted answer links highlight the destination post number. Select a post number to open its direct link.
- **Quote a post.** Use **Quote** below a post to add the author, a link to the source and the text to your draft. Select a passage first to quote only that part. Type your reply below the quote. Attachments are excluded. Published quotes are independent copies, so later edits or removal of the original do not change them.
- **Share a solution.** Write a formatted reply, attach files and browse images in a keyboard-accessible gallery.

## For site owners and moderators

- **Manage access** with Joomla user groups, viewing levels and category permissions. JT Forum stores attachments outside the web root and checks permissions on download.
- **Moderate in Atum.** Review reports, pin or lock topics, hide replies and mark an answer as the solution. Customize the report form and its reasons in **Options → Content reports**.
- **Adapt the forum** with light and dark themes, featured categories and an optional sidebar. English and Turkish translations are included.

### Forum credit in the preview build

Under **JT Forum → Options → Appearance**, **Show JT Forum credit** defaults to Yes. Only the name opens the project on GitHub in a new tab. Choose No to remove the entire credit from the page. If you override `forum/default.php`, include the new conditional credit block in your override.

## Try it on a test site

> [!IMPORTANT]
> **Test 1.3.0 on staging before deployment.** GitHub’s **Code → Download ZIP** downloads the repository. Use the installation package linked below for Joomla.

Download [`pkg_jtforum-1.3.0.zip`](dist/pkg_jtforum-1.3.0.zip) and verify its [SHA-256 checksum](dist/pkg_jtforum-1.3.0.zip.sha256). Use a test site running Joomla 6.2.2 or later in the 6.x series with PHP 8.3–8.5.

1. Open **System → Install → Extensions** and upload the package without extracting it.
2. Under **System → Manage → Extensions**, verify that JT Forum and its five plugins are enabled.
3. Open **Components → JT Forum**, publish a category and choose who can read and post.
4. Add a forum menu item. Check the category as a guest, then sign in as a member and post a question.

File uploads and notification emails start disabled.

## Dashboard, support fields and tags

In **Components → JT Forum**, use the **All topics**, **Open reports** and **Categories** cards. **Options** stays in the toolbar for authorized administrators.

1. Choose **Manage categories**, edit a forum category and open **Support Fields**. Each category has its own settings. All fields start disabled.
2. Set Joomla version, PHP version and Hosting to optional or required. Enter one version choice per line in display order for each enabled list. You can include “Unknown” or “Other”. Hosting accepts up to 120 characters.
3. Website is always optional when enabled. **Anyone who can read the topic can see the address**, including guests on public topics. Use an HTTP or HTTPS URL without credentials.
4. Save and create a topic in that category. Populated values appear in **Technical details** below the title. Replies do not ask for them. Existing topics can be edited without filling newly required fields. Removing an option keeps previously saved answers. Disabling a field hides its value without deleting it.

To hide only the sidebar tag list, set **Options → Appearance → Show tags in forum sidebar** to **No**. The default is **Yes**. Category navigation, tag assignment, topic tags and filter links continue to work.

## Set up topic email notifications

1. **Check Joomla mail.** Open **System → Setup → Global Configuration → Server → Mail**. Set **Send Mail** to **Yes**, configure the mailer, save and use **Send Test Mail** to check delivery.
2. **Enable forum mail.** In **Components → JT Forum → Options → Email notifications**, set **Enable subscription emails** to **Yes** and save.
3. **Check the plugins.** In **System → Manage → Plugins**, enable **Task - JT Forum maintenance** and **System - Schedule Runner**.
4. **Schedule delivery.** Under **System → Manage → Scheduled Tasks**, choose **New → JT Forum notifications** (`jtforum.maintenance`). Enter a title and select a recurring **Execution Rule**. For example, select **Interval, Minutes** and set **Interval in Minutes** to **5**. Set **Status** to **Enabled** and save. For automatic runs, use **Scheduled Tasks → Options → Lazy Scheduler** with site traffic or configure a regular cron trigger.
5. **Opt in as the recipient.** Sign in with category access and the **Follow forum content** permission. Open the topic, select **Follow topic** if needed, then **Enable email notifications**. Following alone does not enable email.
6. **Test the first delivery.** Post a **new reply from another account** in that topic. Authors do not receive notifications for their own replies. In **Scheduled Tasks**, find your task and use **Run Test** (in Joomla 6.2.2, **Run Task** under **Run Manually**). Check the recipient’s inbox and spam folder for **JT Forum: New activity**.

Members can leave **Receive System Emails** disabled. In an isolated JT Forum 1.0.22 test on Joomla 6.2.2, we switched only this setting **OFF → ON → OFF** for the same recipient and topic. Category permissions and the topic email subscription stayed unchanged. Each fresh reply from the other account produced exactly one email in the local SMTP inbox and the queue emptied after each run.

## Allowed attachment types

Under **JT Forum → Options → Attachments**, enable attachments and choose which formats members can upload. PNG, JPEG (.jpg and .jpeg), static WebP, PDF and UTF-8 TXT have separate switches, all on by default. Attachments remain off by default on a new site. Category permissions still apply. Turning off a format preserves access to previously uploaded files. Turn off all five formats to hide the file chooser while keeping existing downloads available.

WebP uploads require PHP GD with WebP decoding. Keep GD and libwebp updated. The form omits WebP when the decoder is unavailable. Animated WebP is rejected. Images are limited to 4096 pixels per side and 16 megapixels in total. The maximum is three files per message and 1024 KiB per file. Administrators can lower these limits. If you override `default_discussions.php`, update the Quote button, file chooser, help and gallery markup to reflect the active formats.

## Guest invitations

A **Log in to ask a question** card appears on forum and category pages where new members can post. Open topics that accept replies have one invitation below the discussion. Login returns readers to the same page. Under **Options → Appearance**, independently control the login card, discussion invitation and registration link. All default to on. Registration also requires Joomla to allow new accounts. On sites with custom groups, check the default new user group's permissions in each category.

### Editing safely

If another session saves a change first, the editor restores your draft and warns you. Compare it with the latest message before saving again. Update custom overrides of `default_discussions.php` to include the hidden `jform[revision]` field. Older edit forms without it trigger the same warning. Single-message topics omit the timeline. Longer threads keep the timeline and solution link.

## Joomla SEF URLs and topic aliases

The installer adds missing topic aliases in batches of up to 250. Keep the content guard enabled so a new child category can reserve its path. Back up before updating and allow time for the migration on large forums.

- Enable Joomla’s **Search Engine Friendly URLs** and publish a JT Forum menu item. With a menu alias of `forum`, a topic can use `/forum/duyurular/forum-kurallari` and a nested category can use `/forum/eklentiler-ve-sablonlar/sablonlar-ve-tasarim`. Joomla may include `index.php` depending on URL rewriting.
- Leave the alias blank on creation to derive it from the title. Anyone authorized to edit the opening post can edit its alias. Title changes alone keep the address stable. Conflicts with another topic or a child category receive suffixes such as `-2` or `-3`. Child categories take precedence.
- New topic aliases use `turkiye` for “Türkiye” and `ogut` for “Öğüt”. Consecutive hyphens collapse to one. Previously saved aliases stay unchanged.
- Numeric links continue to work. Changing aliases does not create redirects from previous alias paths. Include the topic form’s `alias` field in custom overrides.

## Links in topics and replies

Use a site-root path such as `/kullanim-kosullari` or `/gizlilik-politikasi`, or enter a full HTTP or HTTPS address in the editor. If you choose a new tab, JT Forum keeps `target="_blank"` and adds `rel="noopener noreferrer"`. Other targets open in the current tab. Invalid links display as text. Reinsert any destinations stripped by earlier versions. Reapply new-tab settings lost in 1.1.2.

## Updating through Joomla

**On 1.1.1, 1.1.2 or 1.2.0** follow the Extensions Update steps below.

**If you run 1.1.0 or earlier, manually upload the full 1.3.0 ZIP once.** Back up first. On staging, use **System → Install → Extensions** to install over the existing version. Joomla registers a single **JT Forum** update site for the component and all five plugins. Fresh installs register it automatically.

For future compatible releases, open **System → Update → Extensions** and select **Check For Updates**. Review the changelog, select the JT Forum package and click **Update**. A site already on the latest version will have no JT Forum update listed. If an expected release is missing, check that JT Forum is enabled under **System → Manage → Update Sites** and the server can reach the [update feed](https://raw.githubusercontent.com/joomtheme/JT-Forum/joomla-updates/updates/update.xml) over HTTPS.

### Direct upgrade and rollback

Include the database, site files and private attachment directory in your backup. No intermediate version is needed. **Do not uninstall. 1.3.0 blocks uninstall by default. Allowing removal drops the forum tables.** If you override the forum or moderation templates, merge the support layout and revision field into your overrides before enabling required fields. Check schema version 1.3.0, category permissions, downloads and subscriptions. To roll back, restore matching database and file backups together.

## Plugins and troubleshooting

- **Content** monitors category changes and prevents deletion of categories in use.
- **Finder** indexes public topic titles. For missing results, check access levels and rebuild the index.
- **Privacy** handles data export and removal requests.
- **Task** runs maintenance and the notification queue. For missing mail, check the scheduled task, mail settings and member preferences.
- **User** handles forum data when accounts are deleted.

Updates preserve plugin states. Keep the content guard enabled. For missing categories, check publication and access levels on every ancestor.

[Changelog](CHANGELOG.md) · [Contributing and testing](CONTRIBUTING.md) · [Security](SECURITY.md)

## Feedback and license

[Report a bug or suggest a feature](https://github.com/joomtheme/JT-Forum/issues). For bugs, include your Joomla and PHP versions, steps to reproduce, and the expected and actual results.

JT Forum is licensed under the [GNU General Public License v2.0 or later](LICENSE).

[Backup and recovery](docs/BACKUP-RESTORE.md) · [Testing](docs/TESTING.md) · [Quality report](docs/QUALITY-REPORT.md)
