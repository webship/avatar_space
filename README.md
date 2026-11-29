# Avatar Space

The shared base of the Avatar Space site templates for Drupal CMS: Family,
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
  installs a site, so the swap happens when the Drupal CMS installer has
  finished (it uninstalls itself as its last step), or on cron, once per
  change of the setting. Gin shows its toolbar at the top with its
  `classic_toolbar` setting on `horizontal`, which a space's site template
  sets next to its colors.
- **Private people**: `private_people` lists the content types of people a
  space keeps private, such as the students of a school. Node access grants
  let those with *View private people* see them, and the person themselves
  through the account their profile links to (`account_field`). Pages, lists
  and what an avatar tells all follow the same rule. A site that gets this
  module after its installation rebuilds its content permissions once, as
  Drupal asks: until then every page stays open.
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

## The log-in page

The `brandSpace` config action also gives Gin Login the space's icon as its
logo and its own log-in image (`images/login-<space>.jpg`): the space's
colors, a soft pattern of its icon, its name and its guide waving.

## The guide of the spaces

The Explainer: a warm, round cartoon professor with wild white hair and a white moustache, gold glasses, a bow tie,
a cardigan and a big graduation cap he can take off, for the School,
University, Company and Organization spaces. Avatars name him
`avatar_space:explainer` as their model and picture (the Avatar module finds
`models/explainer.vrm`, `images/explainer.png` and
`images/explainer-face.png` here). His definition is `tools/explainer.json`;
rebuild him with the Avatar module's character builder:

```bash
node ../avatar/tools/build-character.mjs tools/explainer.json --out models
```

## Tests

- **Unit and kernel tests** (`tests/src`): the colors, logo and contrast of
  each space, the `brandSpace` config action on Gin and on a UI Skins theme,
  the tabs' library on Gin only, the toolbar at the top on cron and after the
  Drupal CMS installer, and private people (pages, lists and grants).
- **Acceptance tests** (`tests/features`): a
  [webship-js](https://webship.co/docs/webship-js/2.0.x) suite, Playwright and
  Cucumber, on Drupal CMS. It logs in as a webmaster, a member of staff, a
  student and an account without a role, and checks the logo and colors of a
  space in Gin, the main menu as tabs, the private pages of students, and an
  avatar that is the guide of the spaces (`avatar_space:explainer`) drawn in
  3D.

GitLab CI runs both on every merge request, next to PHPCS, PHPStan, cspell,
ESLint and Stylelint. How to run them yourself: [tests/README.md](tests/README.md).
