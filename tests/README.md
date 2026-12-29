# Tests

## Unit and kernel tests

`tests/src`: the colors and logo of each space and their contrast
(`SpaceBrandsTest`), the `brandSpace` config action (`SpaceBrandingTest`), the
library of the tabs on Default Admin and Gin only (`SpacePageTest`), the
toolbar at the top where the Toolbar module is there (`SpaceSetupTest`) and the people a space keeps private (`PrivatePeopleTest`).
`tests/modules/avatar_space_test` gives them the settings schema of the themes
a space is branded on.

```bash
cd web
../vendor/bin/phpunit -c core/phpunit.xml.dist \
  modules/contrib/avatar_space/tests
```

## Acceptance tests

The webship-js suite of the Avatar Space module: Playwright and Cucumber, with
`@webship-js/drupal-core-steps`. Every
feature starts with a log in.

- `01-01-01-avatar-space-log-in`: each account logs in; the module, the
  private content type and the permission are there.
- `01-02-01-avatar-space-branding`: Default Admin and Navigation with the
  logo, favicon and colors of the School Space.
- `01-02-02-avatar-space-tabs`: the main menu as tabs, the tab of the page in
  the color of the space.
- `02-01-01-avatar-space-private-people`: a student's page is for the staff
  and for the student; others get "Access denied".
- `03-01-01-avatar-space-guide`: an avatar whose model and picture are
  `explainer` (the Avatar module's character) shows the guide of the spaces, drawn in 3D.

### On a site of your own

1. A Drupal core 11.5 or 12 site with this module, Default Admin, Navigation and the
   [Avatar](https://www.drupal.org/project/avatar) module, three.js in
   `web/libraries/three` and three-vrm in `web/libraries/three-vrm`, and the
   test fixtures applied:
   `vendor/bin/dr recipe:apply modules/contrib/avatar_space/tests/recipes/avatar_space_test`.
   The fixtures brand Default Admin as the School Space and keep the "Space test student" content type private: use a site made for
   tests.
2. Four accounts: `webmaster` (administrator), `space_staff` (the *Space test
   staff* role), `space_student` and `authenticated_user` (no role).
3. The people and the menu links, then cron:
   `vendor/bin/dr php:script modules/contrib/avatar_space/tests/fixtures/people.php`
   and `vendor/bin/dr system:cron`. On a site that got this module after it was installed,
   rebuild the content permissions too (*Reports*, *Status report*): until
   then Drupal keeps every page open.
4. Run, with the passwords in the environment (never in a file of the
   repository):

```bash
yarn install
LAUNCH_URL=https://example.ddev.site \
DRUPAL_ADMIN_PASS=... SPACE_STAFF_PASS=... \
SPACE_STUDENT_PASS=... DRUPAL_AUTHENTICATED_PASS=... \
yarn test
```

Accounts with other names: `DRUPAL_ADMIN_USER`, `SPACE_STAFF_USER`,
`SPACE_STUDENT_USER` (for the fixtures too) and `DRUPAL_AUTHENTICATED_USER`.
The same script with `clean` after its name removes the people and the menu
links again.

### In CI

`functional-testing (Drupal core)` in `.gitlab-ci.yml` builds a fresh Drupal
core with this module, creates the accounts with random passwords, applies the
fixtures and runs `yarn test`.
