=== Relevanssi Live Ajax Search ===
Contributors: msaari
Tags: search, live, ajax
Requires at least: 4.9
Tested up to: 7.2
Stable tag: 2.7
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Template powered live search for any WordPress theme. Compatible with Relevanssi search!

== Description ==

Relevanssi Live Ajax Search enables ajax live search for your search forms. It won't swamp you with settings, and generally, Relevanssi Live Ajax Search works without any modifications necessary. If you want to customize it, you have complete control over how it works and what it does.

Relevanssi Live Ajax Search displays the search results using templates. You can easily override the default templates from your theme to make the results look the way you want them to look.

= Works best with Relevanssi =

Relevanssi Live Ajax Search only provides you with live search results. To get really good results, use [Relevanssi](https://wordpress.org/plugins/relevanssi/), [Relevanssi Premium](https://www.relevanssi.com/buy-premium/) or [Relevanssi Light](https://wordpress.org/plugins/relevanssi-light/). Relevanssi Live Ajax Search automatically uses Relevanssi to power the search results if Relevanssi is installed and active. However, you don't need Relevanssi; Relevanssi Live Ajax Search also works with the default WP search.

= Changes from SearchWP Live Ajax Search =

Relevanssi Live Ajax Search is a fork of [SearchWP Live Ajax Search](https://wordpress.org/plugins/searchwp-live-ajax-search/). I forked it from version 1.6.1 because it looked like SearchWP Live Ajax Search wasn't getting updates anymore. I also wanted to improve the Relevanssi compatibility.

Relevanssi Live Ajax Search drops all SearchWP compatibility. You can use SearchWP Live Ajax Search, which has built-in SearchWP support.

The widget has also been removed. It was unnecessary and outdated.

Relevanssi Live Ajax Search can now take over the Gutenberg `core/search` search form.

= Security features =

Since direct access to the search engine can be used for malicious purposes, Relevanssi Live Ajax Search filters which query parameters it passes from the user to the query engine. If it looks like your query parameters are not being passed to the query engine, you can use the `relevanssi_live_search_query_args` filter hook to adjust the parameters.

By default, `meta_query`, `date_query` and `tax_query` cannot be set directly from query parameters. These need to be set from code. You can use other methods, such as simple date parameters, individual taxonomy term parameters (for example `cat`, `tag`) and `meta_field`. Custom taxonomy parameters must be added with the `relevanssi_live_search_query_args` filter hook.

All custom field parameters go through an allowlist. Any custom fields that are not on the allowlist cannot be used for querying. This is to prevent blind oracle attacks which can be used to read secrets from the custom fields. To avoid breaking existing search setups, the allowlist has all visible custom fields in the posts at the moment the plugin first runs. Any other custom fields you want to make available must be added to the allowlist with the `relevanssi_live_search_meta_field_allowlist` filter hook. You can also use this hook to remove custom fields from the default allowlist.

= This plugin is on GitHub =

Feel free to open up issues at
[https://github.com/msaari/relevanssi-live-ajax-search](https://github.com/msaari/relevanssi-live-ajax-search).

== Installation ==

1. Install the plugin from the WordPress plugin screen.
1. Activate the plugin.
1. That's it! Most of the time, that's all you need.

If Relevanssi Live Ajax Search does not automatically attach itself to your search form, you can enable it by adding a single HTML5 data attribute (<code>data-rlvlive="true"</code>) to the input field of your search form. [You can find more information in the plugin documentation.](https://www.relevanssi.com/live-ajax-search/)

== Frequently Asked Questions ==

= How do I create a custom search results template =

Relevanssi Live Ajax Search uses a template loader, making it easy to replace the search results. There is a `templates` folder in the plugin folder, which includes `search-results.php`. This file is the template used to output search results. To customize the search results:

1. Create a folder called `relevanssi-live-ajax-search` in your theme directory.
1. Copy the `search-results.php` file into the new folder.
1. Relevanssi Live Ajax Search will now use that file to show the results.

If you want to override the default CSS styles, you can remove them this way:

`add_filter( 'relevanssi_live_search_base_styles', '__return_false' );`

This filter hook removes the base styles that control the live search result position.

`wp_dequeue_style( 'relevanssi-live-search' );`

This removes the actual search result styles.

= I'm using Astra, Storefront, or Divi, and this plugin doesn't work =

It does, Astra search form is just designed in a way that hides the search results. You can find solutions in the [plugin documentation](https://www.relevanssi.com/live-ajax-search/#astra). The easiest solution is adding this to your theme `functions.php`:

`add_filter( 'relevanssi_live_search_add_result_div', '__return_false' );`

= I want to change the number of results shown =

There's a filter for that! Add this to your theme functions.php or in a code snippet:

`add_filter( 'relevanssi_live_search_posts_per_page', function() { return 10; } );`

This will show 10 results. You can adjust the number as you wish.

= I'm using WPML and get no results! =

For some reason, the combination of Relevanssi Live Ajax Search, Relevanssi and WPML leads to problems. To solve this problem, use the `WP_Query` mode of fetching the results. To activate the mode, add this to your theme functions.php:

`add_filter( 'relevanssi_live_search_mode', function() { return 'wp_query'; } );`

This will make Relevanssi Live Ajax Search use a different method of fetching the results. This method is compatible with WPML. This method uses the `search-results-query.php` template instead of the default `search-results.php` template in Relevanssi Live Ajax Search, so take note if you want to customize the template to use the right base template for your customization.

== Changelog ==
= 2.7 =
* Major security update: This update stops a serious SQL injection attack that could be used to read any data from your database.
* Security update: Blind oracle attacks against sensitive information in custom fields are stopped. Make sure any sensitive visible custom fields are not included in the allowlist.
* Changed behavior: Query parameters are no longer directly passed to the search, but are instead allowlisted. You can no longer use meta_query and date_query directly; those need to be set in code with the `relevanssi_live_search_query_args` hook.
* Changed behavior: The `relevanssi_live_search_query_args` filter hook has a new second parameter which has the original, unfiltered query arguments.
* Changed behavior: If Relevanssi is not used, post type parameter is restricted to public post types.
* New feature: New filter hook `relevanssi_live_search_meta_field_allowlist` filters a list of custom field names that are allowed for filtering. To avoid breaking existing searches that use custom field filtering, the default allowlist includes all public custom fields available when the plugin first runs after the update. After that, you need to manually adjust the allowlist.

= 2.6 =
* Security update: This plugin could be used for blind oracle attacks to find out information on private posts. This has been blocked.
* New feature: Post type, post ID and term ID are now added to the results template as data attributes for better CSS targeting. Contributor: Marco Almeida.
* New feature: New filter hook `relevanssi_live_search_result_arrow` filters the `&raquo;` arrow in the search results. Contributor: Marco Almeida.
* New feature: Action hooks `relevanssi_live_search_before_result`, `relevanssi_live_search_before_result_link`, `relevanssi_live_search_before_result_title`, `relevanssi_live_search_after_result_title`, `relevanssi_live_search_after_result_link`, `relevanssi_live_search_after_result` allow you to inject content to the search results without modifying the template. Contributor: Marco Almeida.

== Upgrade Notice ==
= 2.7 =
* Major security update to stop a SQL injection.