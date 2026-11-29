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
  change of the setting.
- **Private people**: `private_people` lists the content types of people a
  space keeps private, such as the students of a school. Node access grants
  let those with *View private people* see them, and the person themselves
  through the account their profile links to (`account_field`). Pages, lists
  and what an avatar tells all follow the same rule.
- **Tabs**: in Gin, a space's main menu shows as tabs in the space's color.

## Settings

`avatar_space.settings`: `top_toolbar` (boolean), `private_people` (content
types), `account_field` (the field that links a person to their account,
`field_account` by default).

## The guide of the spaces

The Explainer: a warm, round cartoon professor with a wild grey mane, a beard,
a cardigan and a big graduation cap he can take off, for the School,
University, Company and Organization spaces. Avatars name him
`avatar_space:explainer` as their model and picture (the Avatar module finds
`models/explainer.vrm`, `images/explainer.png` and
`images/explainer-face.png` here). His definition is `tools/explainer.json`;
rebuild him with the Avatar module's character builder:

```bash
node ../avatar/tools/build-character.mjs tools/explainer.json --out models
```
