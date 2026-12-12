=== Bytaria Simple Enquiry ===
Contributors: bytaria
Tags: contact form, enquiry form, quote request, lightweight, shortcode
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create a customisable, multilingual enquiry form with a shortcode, email delivery and built-in spam controls.

== Description ==

Bytaria Simple Enquiry is a straightforward contact and enquiry form for WordPress. It is designed for businesses, service providers and website owners who need to receive customer enquiries by email without setting up a complex form builder or an external form service.

= Set up your form =

* Place the form on a page using the [bytaria_enquiry_form] shortcode.
* Receive messages at your chosen email address, with Reply-To set to the visitor's email address.
* Use the built-in name, email, phone and message fields, plus an optional, relabelable text field between phone and message (Project location by default).
* Add up to five extra single-line or long-text fields and choose which are required.
* Customise default field labels and the public form's text, background, field and button colours.
* Choose from 35 built-in public form languages, including Arabic and Hebrew with right-to-left layout support. Override the language per shortcode if needed.
* Choose light, dark or system appearance for your own plugin settings page. This does not change the form on your website.

= Spam protection and submission handling =

* WordPress nonce, honeypot, signed timestamp and basic per-IP-hash rate limiting help reduce unwanted submissions.
* The form retrieves fresh security tokens and verifies submission results through uncached WordPress endpoints.
* On a rejected submission, the form can restore recently submitted values in the same browser tab. Successful submissions clear the saved draft when their result is verified.
* No file uploads, external scripts, analytics or persistent enquiry-entry database are included.

All features in this plugin are available without an account, licence key or paid upgrade.

== Installation ==

1. Install Bytaria Simple Enquiry from Plugins > Add New, or upload the plugin ZIP.
2. Activate the plugin.
3. Open Settings > Simple Enquiry and enter the recipient email address. Save your settings.
4. Add a Shortcode block or compatible shortcode widget containing [bytaria_enquiry_form] to your desired page.
5. Publish the page, submit a test enquiry and confirm that the email arrives in the recipient inbox.

== Frequently Asked Questions ==

= Where do I configure the form? =
Open Settings > Simple Enquiry. You can configure email delivery, public form language, colours, field labels and additional fields. Save changes before switching the administration appearance.

= Can I use a different language from my WordPress website? =
Yes. Choose a public form language in settings or specify a supported locale using the lang shortcode attribute. Custom labels remain the same across languages. English is the fallback for unsupported languages. The public form's language is independent of the WordPress administration language.

= Can I rename or hide the project location field? =
Yes. Under Field labels, enter any suitable label, such as Order number or Vehicle registration, and keep Show this field checked. Uncheck it to hide the field from all forms. Existing installations keep the field enabled by default. The location="no" shortcode attribute still hides it on individual forms. If a custom label is entered, it also appears in the enquiry email.

= Can I change the admin appearance without changing my website? =
Yes. Choose Light, Dark or System in the plugin header and select Save appearance. The preference is stored for your WordPress user account. System follows the browser's preferred colour scheme. Public form colours are controlled separately.

= Why am I not receiving emails? =
Check the recipient address and spam folder. The plugin uses WordPress wp_mail(); successful sending does not guarantee inbox delivery. Configure reliable outbound mail with your hosting provider or an SMTP or transactional email integration, then test again.

= Why do my changes not appear on the website? =
Clear your page cache, including any hosting or CDN cache. Ensure the WordPress admin-post.php endpoint is not cached or blocked by a firewall. Test the form as a logged-out visitor.

= Does the plugin prevent all spam? =
No. The built-in checks reduce basic automated spam. They do not guarantee prevention of all abuse. The rate limiter is approximate and shared by visitors using the same IP address.

= Can visitors attach files? =
No. The form accepts text-based enquiries only.

= Does it save enquiries in WordPress? =
The plugin sends enquiries by email and does not create an enquiry-entry database. Mail or logging integrations may retain messages independently.

== Shortcode options ==

* [bytaria_enquiry_form] — default form.
* [bytaria_enquiry_form title="Contact us"] — optional heading.
* [bytaria_enquiry_form location="no"] — hide the optional project location (or custom-labelled) field for this form.
* [bytaria_enquiry_form privacy_url="/privacy-policy/"] — show a link to your privacy notice.
* [bytaria_enquiry_form lang="et"] — Estonian form. Other examples: ar, ro_RO, de_DE, zh_CN, zh_TW. See the locale codes in the language selector.

Attributes can be combined in one shortcode.

== Privacy ==

Enquiry details are sent to the configured email recipient using WordPress mail delivery. Your mail provider and other installed plugins may process or retain those details.

The plugin stores short-lived salted IP hashes and counts in WordPress transients for basic rate limiting. One-time result transients contain a submission status, not message content. Form values can be held in browser session storage for recovery after a rejected submission; drafts are eligible for restoration for up to 15 minutes and are cleared after a verified success or when expired data is encountered during restoration. Session storage may remain until the browser tab is closed.

The plugin stores form configuration in WordPress and the admin appearance preference in user metadata. It does not send telemetry to Bytaria or require an external account. Review your site's privacy notice, mail retention and hosting configuration as appropriate.

== Changelog ==

= 1.1.0 =
* Add Bytaria Fusion light, dark and system administration appearance modes.
* Fix administration dropdown text and option contrast in dark mode.
* Allow the existing project location field to be renamed or hidden globally; use its custom label in enquiry emails and omit disabled fields.
* Store appearance separately for each administrator without changing public form styling.
* Organise settings into clearer sections and improve accessible control labels.
* Clarify installation, shortcode options, email troubleshooting and privacy information.
* Reject non-string submission timestamps before numeric conversion.

= 1.0.1 =
* Improved WordPress.org compatibility, script loading and internal naming.
* Updated translation-loading compatibility.


= 1.0.0 =
* Consolidated cached-page token refresh and uncached confirmation messages.
* Restore entered values in the same browser tab after server-side errors.
* Add localized rate-limit feedback and Unicode-aware length validation.
* Include 35 frontend language options and five configurable additional fields.
* Use a time-neutral translated rate-limit message in all supported frontend languages.
* Improve defensive validation and avoid counting failed mail deliveries against the rate limit.


= 0.2.3 =
* Corrected frontend stylesheet URL generation.
* Count only structurally valid enquiries toward the rate limit.
* Aligned server-side field size limits with frontend constraints.
* Added right-to-left direction support for Hebrew locales.


= 0.2.2 =
* Removed the Ideas and improvements section and non-working email suggestion button from plugin settings.


= 0.2.0 =
* Added Estonian, Arabic, Simplified Chinese and Traditional Chinese frontend language packs.
* Added shortcode language override and English fallback.
* Added editable labels, up to three custom fields and text/button hex colours.
* Added improvement suggestion link to settings.
* Fixed escaping of the privacy-policy link.


= 0.1.0 =
* Initial development release.
