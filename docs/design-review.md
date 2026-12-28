# Appearance and site home preview

This candidate builds on the public Margin Study beta. The existing Moodle Marketplace submission is separate from this branch.

## What informed the design

| Reference | Documented approach | Decision for Margin Study |
| --- | --- | --- |
| [RemUI display modes](https://remui-docs.edwiser.org/remui-theme-setup/dark-mode) | A mode switch and alternate branding for dark surfaces | Give visitors light, dark and device modes. Signed-in learners can keep their choice across sessions. Provide separate header logos. |
| [RemUI colour settings](https://remui-docs.edwiser.org/remui-theme-setup/visual-personalizer-colour-customization/global-settings) | A site palette and controls for specific surfaces | Keep the three existing presets and add optional hex overrides for 22 colour roles in each mode. |
| [Adaptable site-home layouts](https://docs.moodle.org/500/en/Adaptable_theme) | Administrators organise homepage content and block regions | Provide an opt-in, ordered five-slot layout using native Moodle settings. The course catalogue, site-home blocks and normal editing remain available. |
| [Moodle course categories](https://docs.moodle.org/503/en/course/category) | Categories can be nested and hidden | Ask Moodle for the current visitor’s accessible children. Link to the native category and course pages. |

## Review on a disposable site

1. In **Site administration → Appearance → Themes → Margin Study**, choose a default mode. Add a day logo, an alternate dark logo and a banner image. An empty theme logo falls back to the Moodle compact logo or site name.
2. On Moodle 5.2, search Site administration for **Enable Home** and enable the native Home page. The theme respects this site setting. Enable **Custom site-home panels** in Margin Study. Assign positions to the welcome banner, category directory, course search, or either rich-text section. Set a position to **Hidden** to remove it. A repeated panel is shown once. Select the stacked or two-column layout for wider screens. Native site-home content is configured separately in Moodle's Site home settings.
3. Change a light and a dark colour override, then inspect the header, buttons, forms, cards, success and error messages, and footer. Clear an override to restore its preset. The administrator chooses the final text and background contrast.
4. Optionally choose featured categories at any depth, or leave the selection empty for top-level categories. Visit the home page as a guest and as an enrolled learner. Check the visible categories, nested categories, search, and the top bar on a phone.
5. Use **Appearance** in the navigation bar to switch modes. Reload, then sign in from another browser and check the account preference. Guests use a session preference.

The theme colours Moodle and Margin Study interface elements. Course-authored colours, external iframes, embedded learning packages and custom third-party widgets may have independent styling.
