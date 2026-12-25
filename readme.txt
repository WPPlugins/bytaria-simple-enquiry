=== Bytaria Simple Enquiry ===
Contributors: bytaria
Tags: contact form, enquiry form, quote request, lightweight, shortcode
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.0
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
* Customise default field labels, maximum form width, alignment, responsive columns, field spacing and public-form appearance. Choose automatic, light, dark, custom or website-inherited styling.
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
Open Settings > Simple Enquiry. Save form changes before switching the administration appearance.

= Why does the form look too wide or cramped? =
Under Form layout, set width (240–1920 px or 10–100%), alignment and spacing (8–48 px). Default: centred, up to 800 px. Percentage widths retain a 240 px minimum when space permits. The form fits its container, switching to one column below 544 px of content width. Long-text fields span both columns. Browsers without container-query support use one column.

= How does automatic appearance work? =
Automatic uses a transparent background and follows recognised HTML or BODY theme switches (data-theme, data-color-scheme, light/dark classes or Bytaria's data-bsb-mode), otherwise system preference. For unsupported switches, choose a fixed preset or Inherit website styling. Inherit retains the layout but delegates control styling to the theme and browser. Status notices retain readable colours.

= Can I use my own colours? =
Choose Custom colours for eight palette values, including an optional transparent background. Existing non-default palettes migrate to Custom; original default palettes migrate to Automatic. Values are retained when switching modes. Check contrast on the website.

Theme developers may override preset or custom colours through inherited CSS properties --bse-text, --bse-background, --bse-field-bg, --bse-field-text, --bse-border, --bse-button, --bse-button-text and --bse-focus. Status colours: --bse-success-bg, --bse-success-text, --bse-success-border, --bse-error-bg, --bse-error-text and --bse-error-border. Inherit mode uses theme input and button styles.

= Can I use a different language from my WordPress website? =
Yes. Choose a public language in settings or use the lang shortcode attribute. Custom labels apply across languages. Unsupported languages fall back to English; the admin language is independent.

= Can I rename or hide the project location field? =
Yes. Under Field labels, enter any suitable label, such as Order number or Vehicle registration, and keep Show this field checked. Uncheck it to hide the field from all forms. Existing installations keep the field enabled by default. The location="no" shortcode attribute still hides it on individual forms. If a custom label is entered, it also appears in the enquiry email.

= Can I change the admin appearance without changing my website? =
Yes. Choose Light, Dark or System in the plugin header and select Save appearance. The preference is stored for your WordPress user account. System follows the browser's preferred colour scheme. Public form colours are controlled separately.

= Why am I not receiving emails? =
Check the recipient and spam folder. WordPress wp_mail() success does not guarantee inbox delivery. Configure reliable outbound mail (SMTP or transactional email) and test again.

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

== Screenshots ==

1. Responsive two-column enquiry form in dark appearance, shown on the Bytaria website.
2. The same enquiry form in light appearance.
3. Dark administration interface with shortcode, language, email delivery and configurable form layout.
4. Public form appearance settings with automatic styling and custom colour controls.
5. Customisable field labels and up to five extra text or long-text fields.
6. Light administration interface with shortcode, language, email delivery and configurable layout.
7. Estonian-language enquiry form in use on the Teemantpuur website.
8. Extended enquiry form in dark appearance, showing all five configurable extra fields with both text and long-text inputs.

== Changelog ==

= 1.2.0 =
* Add width, alignment, responsive column selection and field spacing controls.
* Respond to actual form container width rather than viewport width.
* Add automatic, light, dark, custom and website-inherited public form appearance modes.
* Preserve existing custom palettes and introduce field text, button text, border and focus colour controls.
* Improve control contrast, focus visibility and narrow-container sizing.
* Complete the public-form connection-error translations in all supported languages, repair source translation catalogs, and regenerate the full translation template.
* Reject malformed sender and recipient email addresses instead of silently rewriting them.
* Rename the optional Project location setting to Customisable field without changing its public label or stored configuration.

See changelog.txt for the full release history.
