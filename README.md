# WBugBoard

Visual bug reporting and client feedback for WordPress. Your clients click on the problem, WBugBoard takes the screenshot. They annotate it and send it, and you follow the fix on a board in the WordPress admin.

▶️ [Watch the 3-minute tour](https://www.youtube.com/watch?v=oGvEY6lNHGI)

- **Plugin on WordPress.org:** https://wordpress.org/plugins/wbugboard/
- **WBugBoard PRO** (guest links, admin reporting, time tracking, Slack, GitHub and more): https://moezbettoumi.fr/wbugboard

This repository holds the source code of the free plugin, as published on WordPress.org.

## Requirements

- WordPress 6.2 or later
- PHP 8.0 or later
- Node.js 18 or later, only to rebuild the interface

## Rebuild the interface

The files in `assets/dist` are compiled from the Vue components and JavaScript in `src`:

```bash
npm ci
npm run build
```

With the versions locked in `package-lock.json`, the build gives the same files as the published plugin.

## Support

Use the [support forum on WordPress.org](https://wordpress.org/support/plugin/wbugboard/).

## License

GPL-2.0-or-later, see `license.txt`.
