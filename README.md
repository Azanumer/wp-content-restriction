# WP Content Restriction

Restrict whole posts — or just part of a post — to chosen user roles. Everyone else sees a teaser and a login prompt. No membership plugin, no extra tables, no shortcode builder.

## Why

Sometimes you don't need a full membership system — just one premium guide for subscribers, or a download section for customers. A 200KB membership plugin with its own tables and checkout is overkill; a per-post role gate is the right-sized tool.

## Two ways to restrict

### 1. Whole post (meta box)

Edit any post or page and use the **Content Restriction** box in the sidebar:

- Pick the roles that may view it (leave empty = everyone).
- Write a custom teaser, or leave it blank for the default "This content is for members only."

Visitors who can't view the post see the teaser plus a login link that returns them to the post after logging in. Administrators always see the full post.

### 2. Part of a post (shortcode)

Wrap any section in `[restricted]`:

```
[restricted roles="subscriber,customer"]
The premium download links and the full walkthrough go here.
[/restricted]
```

- `roles` — comma-separated role slugs. Omit it to allow any logged-in user.
- `teaser` — optional custom message for visitors who can't see the section.

## Behaviour

- **Archives & search** — restricted posts are hidden from archives, search results and the blog listing for logged-out visitors.
- **Logged-in users without the role** — the post still appears in lists (so they can discover it exists), but the single view shows the teaser.
- **Feeds** — `the_content` filtering applies to feeds too, so restricted content never leaks through RSS.
- **Roles** — any role on the site, including custom roles from other plugins. The `wcr_post_types` filter changes which post types get the meta box (posts + pages by default).

## Requirements

- WordPress 5.8+
- PHP 7.4+

## License

GPL-2.0-or-later — see [LICENSE](LICENSE).
