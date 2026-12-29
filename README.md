# Avatar Space

The shared base of the Avatar Space site templates for Drupal core and the
[Website](https://www.drupal.org/project/website) project template
(`drupal/website`); a space can also be chosen in the Drupal CMS
installer: Family,
School, University, Company and Organization Space. Each space is a private
home on the web with an avatar, the face, voice and eyes of the Drupal AI
chatbot (see [Avatar](https://www.drupal.org/project/avatar) and
[AI Avatar](https://www.drupal.org/project/ai_avatar)).

## What it gives a space

- **Colors and logo**: the `brandSpace` config action sets a space's logo,
  favicon and colors on Gin (accent and focus) or on UI Suite UIkit (UI Skins
  variables): `gin.settings: { brandSpace: school }`. The spaces are family,
  school, university, company and organization.
- **The toolbar at the top**: with `top_toolbar` on, the Navigation sidebar
  gives way to the toolbar, which Gin shows at the top, and the left of the
  page is the avatar's chat. A recipe cannot uninstall a module while it
  installs a site, so the swap happens when the Webship installer of
  Website has finished (it uninstalls itself as its last step), or on cron,
  once per change of the setting. A site template also builds the content
  permissions of the private people when it is applied, so a site that
  Drupal core's installer installs from a space is ready at once. Gin shows its toolbar at the top with its
  `classic_toolbar` setting on `horizontal`, which a space's site template
  sets next to its colors.
- **Private people**: `private_people` lists the content types of people a
  space keeps private, such as the students of a school. Node access grants
  let those with *View private people* see them, and the person themselves
  through the account their profile links to (`account_field`). Pages, lists
  and what an avatar tells all follow the same rule. A site that gets this
  module after its installation rebuilds its content permissions once, as
  Drupal asks: until then every page stays open.
- **The spaces' characters**: a male and a female built on the Druplicon for
  each space, in `models/` and `images/`: at home, at school (a pencil and a
  book), at university (**Professor Drop**, a big graduation cap), at work (a
  bow tie), the volunteer (a pin), the coach (a sports cap and a whistle), the
  nurse (a nurse's cap with a plus) and the inspector (a detective hat and a
  magnifying glass). An avatar uses one as `avatar_space:drop_<space>` or
  `avatar_space:drop_<space>_girl`; each space's guide offers both. They are
  built with the Avatar module's builder: `node
  ../avatar/tools/build-friends.mjs --out models drop_<space>`.
- **Tabs**: in Gin, a space's main menu shows as tabs in the space's color.

## Settings

`avatar_space.settings`: `top_toolbar` (boolean), `private_people` (content
types), `account_field` (the field that links a person to their account,
`field_account` by default).

## Several spaces on one site

A space lists its private people with the `addPrivatePeople` config action,
which adds to the list instead of replacing it, so the people of every space
applied to the site stay private:

```yaml
avatar_space.settings:
  addPrivatePeople:
    - clubmember
    - clubbooking
```

Applying another space installs Navigation again; with `top_toolbar` on,
the next cron run gives the top toolbar back.

## Space cards

With [Web Dashboard](https://www.drupal.org/project/webdashboard), the
*Space cards* dashboard item shows the space at a glance: a card for each kind
of content, with its icon in the space's color, what it is for, and how many
of them the person may see, which opens its list. Only what the person may
see is counted. Its settings list the content types, in order, with the path
of each list (`homework | /homework`).

## The log-in page

The `brandSpace` config action also gives Gin Login the space's icon as its
logo and its own log-in image (`images/login-<space>.jpg`): the space's
light stage, a soft halo in its color, a faint pattern of its icon, its name,
and its male avatar, big, waving.

## The guide of the spaces

The guide of each space is its own drop, a friend of the Druplicon built
with the [Avatar](https://www.drupal.org/project/avatar) module's builder and
shipped here as a male and a female (see *The spaces' characters* above): at
home, at school, at university with a graduation cap, at work, the volunteer,
the coach, the nurse and the inspector with a magnifying glass. Each person
picks the male or the female in the guide's *Avatar and voice* menu. Dev Space has
the Druplicon and the Pink Druplicon of the Avatar module. Each log-in page
shows the space's male avatar waving. Avatar Space keeps each space's brand: its logo, colors and log-in page.

## Tests

- **Unit and kernel tests** (`tests/src`): the colors, logo and contrast of
  each space, the `brandSpace` config action on Gin and on a UI Skins theme,
  the tabs' library on Gin only, the toolbar at the top on cron and after the
  Webship installer, the content permissions after a site template, and
  private people (pages, lists and grants).
- **Acceptance tests** (`tests/features`): a
  [webship-js](https://webship.co/docs/webship-js/2.0.x) suite, Playwright and
  Cucumber, on Drupal core. It logs in as a webmaster, a member of staff, a
  student and an account without a role, and checks the logo and colors of a
  space in Gin, the main menu as tabs, the private pages of students, and an
  avatar that is the University Space guide (`avatar_space:drop_university`)
  drawn in 3D.

GitLab CI runs both on every merge request, next to PHPCS, PHPStan, cspell,
ESLint and Stylelint. How to run them yourself: [tests/README.md](tests/README.md).

## Sponsor

This project is free and open source. If it helps your team, please [sponsor Webship](https://webship.co/sponsor). Sponsorship keeps the Webship projects working with every new Drupal release.
