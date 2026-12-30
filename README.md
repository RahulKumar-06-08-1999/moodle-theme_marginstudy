# Taalfolio for Moodle

Created and maintained by **[Rahul Kumar](https://github.com/RahulKumar-06-08-1999)** · Moodle theme built on Boost · GPL-3.0-or-later

**Give visitors a course directory and returning learners a place to pick up where they left off.** A site administrator can arrange a school or training centre’s homepage, set its own colours and logos, and make enrolment information easy to find. Signed-in learners can reopen a recent course or switch to a comfortable reading width.

[Download the beta](https://github.com/RahulKumar-06-08-1999/moodle-theme_taalfolio/releases/tag/v0.0.1-beta) · [Set up a learning site](#set-up-your-first-learning-site) · [Dark homepage preview](https://github.com/RahulKumar-06-08-1999/moodle-theme_taalfolio/releases/download/v0.0.1-beta/taalfolio-dark-home.png) · [Test results](https://github.com/RahulKumar-06-08-1999/moodle-theme_taalfolio/actions/workflows/moodle.yml) · [Feedback](#feedback-and-contributions)

## Beta status

| As of 30 December 2026 | Current status |
| --- | --- |
| Moodle Marketplace | Submitted for review. Approval is pending. |
| External use | The maintainer has received no confirmed reports of production use by other sites. |

If you try the theme on a test site, [tell Rahul Kumar](https://github.com/RahulKumar-06-08-1999/moodle-theme_taalfolio/issues/new/choose) which Moodle version, homepage layout and appearance mode you used.

![Taalfolio dashboard with the last course, upcoming activity and calendar](pix/screenshot.jpg)

## Appearance and site home

### Personal reading preferences

On a course page, expand **Reading preferences**. Choose 100%, 115%, 130% or 150% text, add more space between lines and words, or underline links. Save to use your choices across courses and Moodle activity descriptions on other devices. **Reset text settings** clears the three choices. Your existing reading width and colour mode stay independent. Embedded players, PDFs and images control their own text. The theme stores these settings as Moodle user preferences and includes them in the privacy export.

### Accessible imagery and layout

For the welcome banner, each slide and each card, use **alternative text** to describe details a visitor would miss without seeing the image. For example, a campus map might need “The accessible entrance is on Oak Street, opposite the library.” Leave the field empty for decoration or when the visible text already says the same thing. Existing images stay decorative until you add a description.

The [browser tests](https://github.com/RahulKumar-06-08-1999/moodle-theme_taalfolio/blob/main/.github/ci/appearance.py) exercise light and dark layouts, the keyboard appearance menu and the accessible names of images. Automated axe-core checks cover the custom homepage, appearance controls and branded sign-in pages including Moodle's login form. Check your own colours, content and sign-in providers with a keyboard and screen reader before rollout.

Site administrators can upload header logos and a banner, choose separate light and dark colours, and arrange ten site-home positions using the banner, course search, visible categories and two editable content areas. Sections can be stacked or paired on wide screens and collapse to one column on mobile. The custom home is opt-in. On Moodle 5.2, also turn on **Enable Home** in Site administration. Category links follow Moodle visibility and can use a grid or a list.

The navigation bar includes an **Appearance** menu for light, dark, device or site default. Signed-in users keep their choice across sessions. Guests keep it for the browser session. See the [market comparison and review walkthrough](https://github.com/RahulKumar-06-08-1999/moodle-theme_taalfolio/blob/main/docs/design-review.md).

## Design the sign-in page

Open **Site administration → Appearance → Themes → Taalfolio → Sign-in page**. Earlier beta builds offered a sign-in background image and panel position. This build adds two layouts with editable welcome content.

| Sign-in layout | What visitors see |
| --- | --- |
| Moodle default | The usual sign-in page for the installed Moodle version. Existing sites start here after upgrading. |
| Welcome card | A compact card with your logo, heading and message above the sign-in form. |
| Split welcome and form | A welcome panel beside the form on wide screens. The panels stack on phones. |

Choose a layout, enter a heading and message, and optionally upload a sign-in logo and background image. A blank heading uses your site name. On wide screens you can align the branded design to the start, middle or end of the page. Save changes and open the sign-in page in a private browser window to preview it. Moodle supplies the form, configured identity providers and password recovery. Sites that redirect visitors straight to an external identity provider show that provider’s sign-in page.

## Set up your first learning site

1. In **Appearance → Themes → Taalfolio**, upload your logos. Optionally set a browser tab icon, sign-in image and typeface. Choose who sees the custom homepage.
2. Enable the homepage panels, then assign positions. A school can put intake announcements first, course search second and admissions questions third. A workplace can put course categories first and link to its help desk in the footer. Empty panels stay hidden.
3. Add up to three announcements with images and links, four highlights, FAQ rows, a course directory or optional site totals. Visitors can move between announcements with links or the keyboard. Uploaded decorative images are optional.
4. Put your email, telephone and labelled website, social or chat links in the footer. Set the support link to your help desk or chat. It floats on wider screens and follows the main content on phones. Enable the category and course breadcrumb if teachers want a visible path on activity pages. For a course discussion or problem report, turn on activity links and set the ID numbers described in the setting on a Moodle Forum or Feedback activity. Moodle manages access, responses and notifications. A forum may be visible to classmates, so use an appropriately configured Feedback activity for private submissions.
5. Site administrators can open **Site administration → Reports → Learning activity report** for course enrolments, registrations and completions for a preset period or a specific date range. Public totals are opt-in.
6. Advanced administrators can select a Boost preset, upload a trusted SCSS preset, add SCSS before or after the theme, and upload CSS for native H5P content. Use Moodle’s own site analytics integration or consent-managed Additional HTML if your organisation chooses to collect external analytics.

The display name is **Taalfolio**. Its established Moodle component ID is `theme_marginstudy`. Keep the `marginstudy` installation directory when upgrading an existing beta. The same plugin retains its settings and learner preferences.

## Install and enable

1. Download the installable **taalfolio-0.0.1-beta.zip** from [Releases](https://github.com/RahulKumar-06-08-1999/moodle-theme_taalfolio/releases).
2. In **Site administration → Plugins → Install plugins**, upload the ZIP and complete notifications. For a manual install place the `marginstudy` directory under the Moodle web root's `theme` directory.
3. Open **Site administration → Appearance → Themes**, select **Taalfolio** and confirm. Select the previously used theme to switch back.
4. Choose a preset or customise the 22 light and 22 dark colours. After saving, open **Saved text contrast** under each colour mode. It lists the effective foreground and background, their ratio, and links to settings for pairs below the normal-text target of 4.5:1. Configure the logos, category layout and optional site-home panels.

## Try the theme

- **Learner dashboard.** On a first visit, follow **Find a course**. After opening an enrolled course, return to the dashboard to see its title and **Open course**.
- **Course reading.** On a course home page choose **Use reading width**. Course and supported activity pages use a narrower reading column. Choose **Use full width** on the course home to switch back. Each account has its own preference.
- **Course tools.** The toolbar exposes the participant list to users permitted to see it. Teachers who can update a course also get a settings link. Moodle continues to enforce permissions at the destination.
- **Mobile.** The study desk collapses to one column and keeps its actions usable at phone widths. Course index and edit mode use the native Boost controls.

## Scope and privacy

Taalfolio targets Moodle 4.5 and 5.2 and requires the bundled Boost theme. It uses local styles and system fonts. Moodle provides recent course information. Moodle stores the chosen reading width and account appearance mode as user preferences and includes them in privacy exports. The theme has no external tracking service or configuration secrets. Embedded content and third-party course formats can supply their own layouts.

## Feedback and contributions

[Share an independent site trial](https://github.com/RahulKumar-06-08-1999/moodle-theme_taalfolio/issues/new?template=site-trial.yml) if you tried the theme. Mention the Moodle version, theme build and one task you could or could not finish. Reporting is voluntary and public. Omit site addresses, personal information and screenshots containing real user data.

| What you want to share | How to reach Rahul Kumar |
| --- | --- |
| Something went wrong | [Report a bug](https://github.com/RahulKumar-06-08-1999/moodle-theme_taalfolio/issues/new?template=bug.yml) with the Moodle version, plugin version and steps. |
| A feature would help your team | [Suggest a feature](https://github.com/RahulKumar-06-08-1999/moodle-theme_taalfolio/issues/new?template=feature.yml) or add your use case to an existing idea. |
| A suspected security or privacy issue | [Send a private report](https://github.com/RahulKumar-06-08-1999/moodle-theme_taalfolio/security/advisories/new). |

Contributions are welcome. For a code change, explain the user-facing outcome, link the relevant issue and describe how you tested it. For public examples and screenshots, use fictional site and learner data.

## Maintainer and reuse

Rahul Kumar maintains this project. The source and bundled theme assets are available under the GNU General Public License, version 3 or later. You may use, study, modify and redistribute them under that licence. Keep applicable copyright and licence notices, identify modifications and supply corresponding source when the licence requires it. See [COPYING](COPYING).

Please identify the maintainer of a modified distribution and link back to the upstream project so users know where to get support. The project name identifies the upstream release. A fork should clearly describe its relationship to upstream. Images and learning packages uploaded by a site administrator or author retain their own applicable rights.
