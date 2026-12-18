=== WBugBoard - Visual Bug Reporting and Client Feedback ===
Contributors: moezbettoumi
Tags: bug tracking, visual feedback, screenshot, client feedback, tickets
Requires at least: 6.2
Tested up to: 7.2
Stable tag: 2.0.0
Requires PHP: 8.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Your clients click on the problem, WBugBoard takes the screenshot. Annotate it, send it, and follow the fix on a board in WordPress.

== Description ==

https://www.youtube.com/watch?v=oGvEY6lNHGI

"The button on the contact page looks strange." Which button? On which page? On a phone or a computer? Feedback sent by email or chat rarely tells you where the problem is.

🐞 **WBugBoard** puts a **Report** button on your site, visible only to the people you choose. They click on the problem, and WBugBoard does the rest:

1. 🎯 The element is framed and the screenshot is taken, in the browser, without any extension.
2. ✏️ They draw an arrow, write a word, hide personal data, and send.
3. 📋 The ticket arrives on a board in your WordPress admin, with the page, the browser, the screen size and the exact element.
4. 📍 A pin stays on the page, where the problem is, until the ticket is resolved.

✅ No more guessing, no more back and forth. Ideal for agencies and freelancers who build sites for clients, for teams reviewing a site before launch, and for anyone who maintains a WordPress site with other people.

= 🎯 Report =

* 🖱️ **Click on the problem**: the element under the mouse is highlighted, one click frames it and takes the screenshot.
* 🎨 **Annotation studio**: arrows, rectangles, ellipses, pencil, text, hidden areas for personal data, crop.
* 📍 **Pins on the page**: open tickets are shown where the problem is. A link in an email brings you straight to the spot.
* 🧭 **Technical details, automatically**: page address, browser, language, operating system, screen and window size are attached to each ticket.

= 📋 Follow the fixes =

* 🗂️ **A board in list or columns**: drag a ticket to change its status, search by title, page or number, resolve in one click.
* 💬 **Comments and history**: each ticket keeps its conversation and every change of status, priority or person.
* 🚦 **Priorities** you can rename and reorder.
* 📧 **Emails** for new tickets and new comments, with editable subjects, messages and variables.

= 🔒 Stay in control =

* 👥 **Roles that can report**: choose who sees the **Report** button. Visitors never see it, and no script is loaded for them, so your site stays fast.
* 🧑‍💻 **Team without administrator rights**: the people you choose see their tickets in the board, nothing else.
* 🔑 **Your clients' rights**: allow them, or not, to change the status of their tickets or delete them.
* 🚧 **Maintenance mode**: show a maintenance page to visitors while the people who can report keep working on the site.
* 🌓 **Light and dark theme**, an interface isolated from the styles of your site and your theme, and a French translation included.

= 🛡️ Privacy =

WBugBoard does not use any external service. Screenshots are taken in the browser and stored on your server, under random names, and only sent to people who can see the ticket. Nothing is shared with us or with third parties.

= 🚀 WBugBoard PRO =

[WBugBoard PRO](https://moezbettoumi.fr/wbugboard) adds what agencies and freelancers use every day:

* ⚙️ reporting from the WordPress admin too;
* 🔗 guest links, so clients can report without a WordPress account;
* 📎 attachments, archives, filters and CSV export;
* ⏱️ a timer per ticket and a printable time report with amounts;
* 📨 assignment, @mention and status change emails;
* 🔌 Slack, Discord, webhooks and GitHub issues;
* 📱 a mobile and tablet preview, and the JavaScript errors and site versions of each report.

Your tickets and settings are kept when you switch. ✨

== Installation ==

1. 🔌 In your WordPress admin, go to **Plugins > Add New**, search for **WBugBoard**, then click **Install Now** and **Activate**.
2. ⚙️ Open **WBugBoard > Settings** to choose who can report, your team, and the emails.
3. 🐞 Open your site and click **Report**.

To install it by hand, upload the `wbugboard` folder to `/wp-content/plugins/`, then activate it from the **Plugins** screen.

== Frequently Asked Questions ==

= 👀 Who sees the "Report" button? =
Your team and the roles chosen in the settings. Visitors never see it, and the plugin loads nothing for them.

= 🧩 Do my clients need to install anything? =
No. The screenshot is taken in the browser, without an extension. They only need a WordPress account with one of the roles allowed to report. With WBugBoard PRO, a guest link is enough.

= ⚙️ Can I report a problem in the WordPress admin? =
WBugBoard reports problems on the pages of your site. Reporting from the WordPress admin is part of WBugBoard PRO.

= 🗄️ Where are the screenshots stored? =
In `/wp-content/uploads/wbugboard/`, with random names. They are delivered through a permission check, and only to people who can see the ticket.

= ⚡ Does it slow down my site? =
No. For visitors, nothing is loaded. For the people who can report, the screenshot and annotation tools are only loaded when they click **Report**.

= 🎨 Does it work with my theme and page builder? =
Yes. The interface is isolated from the styles of the site, so your theme cannot change it and it cannot change your theme.

= 💾 Is my data kept if I deactivate or delete the plugin? =
Deactivating keeps everything. When you delete the plugin, tickets and screenshots are kept unless you enable **Delete everything when the plugin is uninstalled** in the settings.

= 🔄 I used WBugBoard 1.0. Are my tickets kept? =
Yes. Tickets, comments, priorities and settings are converted when you update. Old screenshots are renamed so their address cannot be guessed.

= 🤝 Can I keep WBugBoard and WBugBoard PRO installed together? =
WBugBoard PRO replaces WBugBoard when you activate it and uses the same tickets. Deleting one of them never deletes the data while the other is installed.

= 🧑‍💻 Where is the source code of the interface? =
The files in `assets/dist` are compiled. Their uncompressed source code (Vue components, JavaScript and CSS) is public on GitHub: [github.com/mizou1255/wbugboard](https://github.com/mizou1255/wbugboard). Run `npm install` then `npm run build` to rebuild them.

= 🙋 Where can I get help? =
On the [support forum](https://wordpress.org/support/plugin/wbugboard/).

== Screenshots ==

1. 🎯 Click on the problem: the element is framed and the screenshot is taken.
2. ✏️ Annotate the screenshot, give a title, send.
3. 📋 The board, in columns: drag a ticket to change its status.
4. 💬 A ticket, with its screenshot, its conversation and its history.
5. 📍 The tickets of the site, right on the page, with their pins.
6. ⚙️ Settings: the Report button, your clients' rights, maintenance mode.

== Changelog ==

= 2.0.0 =
* New: complete rewrite. Report by clicking on the problem, annotate the screenshot, see the tickets as pins on the page.
* New: board in list or columns, with search, drag and drop and quick resolve.
* New: history of each ticket, team members without administrator rights, editable emails with variables, light and dark theme.
* Security: the list of tickets and their comments could be read without being logged in. Every request now checks who is asking, and screenshots are no longer public files.
* Your tickets, comments, priorities and settings from version 1.0 are kept.

= 1.0.1 =
* Fix: Minor bug fixes and performance improvements.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 2.0.0 =
Security fix and complete rewrite. Your tickets and settings are kept.
