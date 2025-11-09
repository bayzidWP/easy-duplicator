=== Easy Duplicator ===
Contributors: Bayzid Mia
Tags: duplicate, clone, copy, post, page
Requires at least: 5.8
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Duplicate posts, pages, custom post types, and taxonomies with one click. Fast, modern, and extensible.

== Description ==

Easy Duplicator is a powerful yet simple plugin that allows you to duplicate your content with just one click. Whether you're working with posts, pages, custom post types, or taxonomies, this plugin makes content duplication effortless.

=== Features ===

* **One-Click Duplication** - Duplicate any post, page, or custom post type with a single click
* **Taxonomy Support** - Duplicate categories, tags, and custom taxonomies
* **Flexible Settings** - Control what gets duplicated and how
* **Developer Friendly** - Built with extensibility in mind using WordPress coding standards (extend it using with hooks & filters).
* **Fast & Lightweight** - Minimal impact on your site's performance
* **Modern OOP Architecture** - Clean, maintainable codebase following PHP best practices

=== Key Capabilities ===

* Enable/disable duplication for posts, pages, and custom post types
* Choose the status of duplicated content (draft, published, pending, private)
* Set whether duplicated content keeps the original author or uses the current user
* Customize title prefix and suffix for duplicated items
* Automatically copy post meta data
* Copy taxonomies (categories, tags, custom taxonomies)
* Copy term meta data

=== Developer Features ===

Easy Duplicator is built with developers in mind. It provides several hooks for extending functionality:

**Filters:**
* `easy_duplicator_post_data` - Modify post data before duplication
* `easy_duplicator_excluded_meta_keys` - Exclude specific meta keys from duplication
* `easy_duplicator_term_data` - Modify term data before duplication
* `easy_duplicator_excluded_term_meta_keys` - Exclude specific term meta keys

**Actions:**
* `easy_duplicator_post_duplicated` - Fires after a post is duplicated
* `easy_duplicator_taxonomy_duplicated` - Fires after a taxonomy term is duplicated

=== Use Cases ===

* Creating content templates
* A/B testing different versions of content
* Translating content manually
* Creating variations of products (WooCommerce, Easy Digital Downloads)
* Duplicating landing pages
* Quick content prototyping

== Installation ==

=== Automatic Installation ===

1. Log in to your WordPress admin panel
2. Go to Plugins > Add New
3. Search for "Easy Duplicator"
4. Click "Install Now" and then "Activate"

=== Manual Installation ===

1. Download the plugin ZIP file
2. Log in to your WordPress admin panel
3. Go to Plugins > Add New > Upload Plugin
4. Choose the ZIP file and click "Install Now"
5. Activate the plugin

=== Configuration ===

1. Go to Settings > Easy Duplicator
2. Enable duplication for the content types you want
3. Configure duplication options (status, author, title format)
4. Save your settings

== Frequently Asked Questions ==

= How do I duplicate a post or page? =

1. Go to your Posts or Pages list in the WordPress admin
2. Hover over the item you want to duplicate
3. Click the "Duplicate" link that appears in the row actions
4. You'll be redirected to edit the newly duplicated item

= Does it work with custom post types? =

Yes! The plugin supports all public custom post types. You can enable or disable this feature in the settings.

= Will it copy my post meta data? =

Yes, the plugin copies all post meta data except for internal WordPress meta like edit locks. You can also filter which meta keys to exclude using the `easy_duplicator_excluded_meta_keys` filter.

= Does it copy categories and tags? =

Yes, if you have the "Copy Taxonomies" option enabled in settings, all taxonomies (categories, tags, and custom taxonomies) will be copied to the duplicated post.

= Can I change the title format of duplicated items? =

Yes! In the settings, you can set a custom prefix and/or suffix for duplicated item titles. By default, " (Copy)" is added to the end of the title.

= What permissions do I need to duplicate content? =

You need the same permissions required to edit the content type you're duplicating. For example, to duplicate posts, you need the ability to edit posts.

= Is it compatible with page builders? =

Yes! The plugin works with popular page builders like Elementor, Beaver Builder, Divi, and others because it copies all post meta data.

= Does it work with WooCommerce? =

Yes! You can duplicate WooCommerce products and other custom post types. Just enable custom post types in the settings.

= How do I extend the plugin as a developer? =

Check the "How to Use" section in the settings page for available hooks and filters. The plugin is built with a modular architecture making it easy to extend.

== Screenshots ==

1. Duplicate link in post/page row actions
2. Plugin settings page - General settings
3. Plugin settings page - Duplication options
4. Duplicate link for taxonomy terms

== Changelog ==

= 1.0.0 =
* Initial release
* One-click post/page duplication
* Custom post type support
* Taxonomy duplication
* Comprehensive settings page
* Developer hooks and filters
* WordPress coding standards compliant
* Modular, extensible architecture

== Upgrade Notice ==

= 1.0.0 =
Initial release of Easy Duplicator.

== Development ==

The plugin is developed with modern PHP OOP principles and follows WordPress coding standards. It's designed to be:

* **Modular** - Easy to extend and maintain
* **Performant** - Minimal database queries and optimized operations
* **Secure** - Nonce verification and capability checks
* **Translatable** - Full i18n support
* **Documented** - Clean code with inline documentation

== Privacy ==

Easy Duplicator does not collect, store, or transmit any user data. All duplication operations happen locally on your WordPress installation.

== Support ==

For support, feature requests, or bug reports, please visit the plugin's support forum on WordPress.org or the GitHub repository.