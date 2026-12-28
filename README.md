# Margin Study for Moodle

Margin Study is a free Boost child theme for course-based learning. The dashboard opens the most recently visited accessible course, or offers the course list on a first visit. Calendar and course navigation remain available through Moodle. The theme uses serif headings, paper-coloured surfaces and an original CSS notebook illustration.

![Margin Study dashboard with the last course, upcoming activity and calendar](pix/screenshot.jpg)

## Appearance and site home development preview

The `feature/appearance-and-home` branch contains the `0.0.2-dev` candidate. Site administrators can upload header logos and a banner, choose separate light and dark colours, and arrange five site-home positions using the banner, course search, visible categories and two editable content areas. Sections can be stacked or paired on wide screens and collapse to one column on mobile. The custom home is opt-in. On Moodle 5.2, also turn on **Enable Home** in Site administration. Category links follow Moodle visibility and can use a grid or a list.

The navigation bar includes an **Appearance** menu for light, dark, device or site default. Signed-in users keep their choice across sessions. Guests keep it for the browser session. See the [market comparison and review walkthrough](https://github.com/RahulKumar-06-08-1999/moodle-theme_marginstudy/blob/feature/appearance-and-home/docs/design-review.md).

## Install and enable

1. Download the installable **marginstudy-0.0.1-beta.zip** from [Releases](https://github.com/RahulKumar-06-08-1999/moodle-theme_marginstudy/releases).
2. In **Site administration → Plugins → Install plugins**, upload the ZIP and complete notifications. For a manual install place the `marginstudy` directory under the Moodle web root's `theme` directory.
3. Open **Site administration → Appearance → Themes**, select **Margin Study** and confirm. Select the previously used theme to switch back.
4. In the Margin Study settings, choose Pine, Indigo or Plum ink. Theme CSS is rebuilt when the setting changes.

## Try the theme

- **Learner dashboard.** On a first visit, follow **Find a course**. After opening an enrolled course, return to the dashboard to see its title and **Open course**.
- **Course reading.** On a course home page choose **Use reading width**. Course and supported activity pages use a narrower reading column. Choose **Use full width** on the course home to switch back. Each account has its own preference.
- **Course tools.** The toolbar exposes the participant list to users permitted to see it. Teachers who can update a course also get a settings link. Moodle continues to enforce permissions at the destination.
- **Mobile.** The study desk collapses to one column and keeps its actions usable at phone widths. Course index and edit mode use the native Boost controls.

## Scope and privacy

Margin Study targets Moodle 4.5 and 5.2 and requires the bundled Boost theme. It uses local styles and system fonts. Moodle provides recent course information. Moodle stores the chosen reading width and account appearance mode as user preferences and includes them in privacy exports. The theme has no external tracking service or configuration secrets. Embedded content and third-party course formats can supply their own layouts.

## Support

Use the [issue tracker](https://github.com/RahulKumar-06-08-1999/moodle-theme_marginstudy/issues) and include the Moodle version, browser, course format and steps. The [acceptance workflow](https://github.com/RahulKumar-06-08-1999/moodle-theme_marginstudy/actions/workflows/moodle.yml) installs a packaged copy on disposable Moodle sites and tests browser journeys with fictional users.

Maintained by Rahul Kumar. GNU General Public License version 3 or later. See [COPYING](COPYING).
