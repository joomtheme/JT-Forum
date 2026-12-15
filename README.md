<p align="center">
  <img src="docs/images/jt-forum.svg" width="80" height="80" alt="JT Forum">
</p>

<h1 align="center">JT Forum</h1>

<p align="center">
  <img src="docs/images/platform.svg" alt="JT Forum 1.0.1 · Joomla 6.2.2+ · PHP 8.3–8.5 · GPL-2.0-or-later">
</p>

<p align="center">
  <strong>English</strong> · <a href="README.tr-TR.md" lang="tr">Türkçe</a>
</p>

<p align="center">
  <a href="https://raw.githubusercontent.com/joomtheme/JT-Forum/main/dist/pkg_jtforum-1.0.1.zip"><strong>Download JT Forum 1.0.1 (ZIP)</strong></a> · <a href="dist/">Checksums</a>
</p>

JT Forum is a free, open-source forum extension for Joomla, built by [Joomla! Türkiye](https://joomlatr.org/). Members use their existing Joomla accounts to ask questions, share answers and follow discussions.

Inspired by [Discourse](https://www.discourse.org/), the topic timeline lets readers jump straight to the accepted answer, even when it’s several pages into a discussion.

![A JT Forum discussion in Cassiopeia with category navigation, a highlighted answer and a timeline linking to the solution](docs/images/topic.png)

## For your community

- **Find a discussion.** Browse categories and Joomla tags, filter by solved or unsolved topics, or search public topic titles with Joomla Smart Search.
- **Follow a conversation.** Follow a single topic or an entire category. Members can opt in to email notifications separately.
- **Share a solution.** Write a formatted reply, attach files and browse images in a keyboard-accessible gallery.

## For site owners and moderators

- **Manage access** with Joomla user groups, viewing levels and category permissions. JT Forum stores attachments outside the web root and checks permissions on download.
- **Moderate in Atum.** Review reports, pin or lock topics, hide replies and mark an answer as the solution. Customize the report form and its reasons in **Options → Content reports**.
- **Adapt the forum** with light and dark themes, featured categories and an optional sidebar. English and Turkish translations are included.

## Try it on a test site

> [!IMPORTANT]
> **1.0.1 is a review build for isolated testing.** GitHub’s **Code → Download ZIP** downloads the repository. Use the installation package linked below for Joomla.

Download [`pkg_jtforum-1.0.1.zip`](https://raw.githubusercontent.com/joomtheme/JT-Forum/main/dist/pkg_jtforum-1.0.1.zip) and verify its [SHA-256 checksum](dist/pkg_jtforum-1.0.1.zip.sha256). Use a test site running Joomla 6.2.2 or later in the 6.x series with PHP 8.3–8.5.

1. Open **System → Install → Extensions** and upload the package without extracting it.
2. Under **System → Manage → Extensions**, verify that JT Forum and its five plugins are enabled.
3. Open **Components → JT Forum**, publish a category and choose who can read and post.
4. Add a forum menu item. Check the category as a guest, then sign in as a member and post a question.

File uploads and notification emails start disabled.

## Feedback and license

[Report a bug or suggest a feature](https://github.com/joomtheme/JT-Forum/issues). For bugs, include your Joomla and PHP versions, steps to reproduce, and the expected and actual results.

JT Forum is licensed under the [GNU General Public License v2.0 or later](LICENSE).
