/**
 * @file
 * The Avatar Space module's own steps: what the generic steps cannot say.
 */
const { Then } = require('@cucumber/cucumber');

const seconds = (value, fallback) => (parseInt(value || String(fallback), 10)) * 1000;

// A color the way the browser computes it: "#1e40af" is "rgb(30, 64, 175)".
const computed = (value) => {
  const hex = /^#([0-9a-f]{6})$/i.exec(value.trim());
  if (!hex) return value.trim();
  const n = parseInt(hex[1], 16);
  return `rgb(${(n >> 16) & 255}, ${(n >> 8) & 255}, ${n & 255})`;
};

/**
 * Assert a computed CSS property of the first element a selector matches.
 * A color may be written as #rrggbb: it is compared as the browser computes it.
 *
 * Example #1: Then the element ".menu--main > .menu" should have the CSS property "display" with the value "flex"
 * Example #2: And the element ".menu--main a.is-active" should have the CSS property "color" with the value "#1e40af"
 * Example #3: Then the element ".menu--main a" should have the CSS property "font-weight" with the value "600"
 * Example #4: And the element ".menu--main a" should have the CSS property "text-decoration-line" with the value "none"
 * Example #5: Then the element ".menu--main .menu-item" should have the CSS property "list-style-type" with the value "none" within 10 seconds
 */
Then(/^the element "([^"]*)" should have the CSS property "([^"]*)" with the value "([^"]*)"(?: within (\d+) seconds?)?$/, async function (selector, property, value, wait) {
  const expected = computed(value);
  try {
    await this.page.waitForFunction(([css, name, want]) => {
      const element = document.querySelector(css);
      return element && getComputedStyle(element).getPropertyValue(name).trim() === want;
    }, [selector, property, expected], { timeout: seconds(wait, 5) });
  } catch (error) {
    const actual = await this.page.evaluate(([css, name]) => {
      const element = document.querySelector(css);
      return element ? getComputedStyle(element).getPropertyValue(name).trim() : null;
    }, [selector, property]);
    throw new Error(actual === null
      ? `No element matches "${selector}".`
      : `The CSS property "${property}" of "${selector}" is "${actual}", not "${expected}".`);
  }
});

/**
 * Assert a CSS variable (custom property) as the page's body has it. Gin
 * writes a space's accent color into its variables in the browser.
 *
 * Example #1: Then the page should have the CSS variable "--gin-color-primary" with the value "#1e40af"
 * Example #2: And the page should have the CSS variable "--gin-color-primary" with the value "#9a3412"
 * Example #3: Then the page should have the CSS variable "--gin-color-focus" with the value "#1e3a8a"
 * Example #4: And the page should have the CSS variable "--gin-color-primary" with the value "#4c1d95" within 10 seconds
 * Example #5: Then the page should have the CSS variable "--gin-color-primary" with the value "#166534" within 2 seconds
 */
Then(/^the page should have the CSS variable "(--[^"]*)" with the value "([^"]*)"(?: within (\d+) seconds?)?$/, async function (name, value, wait) {
  // Written as #rrggbb or as rgb(): both are the same color.
  const read = (variable) => getComputedStyle(document.body).getPropertyValue(variable).trim().toLowerCase();
  const same = (actual) => actual === value.toLowerCase() || computed(actual) === computed(value.toLowerCase());
  const deadline = Date.now() + seconds(wait, 5);
  let actual = await this.page.evaluate(read, name);
  while (!same(actual) && Date.now() < deadline) {
    await this.page.waitForFunction(([variable, was]) => getComputedStyle(document.body).getPropertyValue(variable).trim().toLowerCase() !== was,
      [name, actual], { timeout: Math.max(deadline - Date.now(), 1) }).catch(() => {});
    actual = await this.page.evaluate(read, name);
  }
  if (!same(actual)) {
    throw new Error(`The CSS variable "${name}" is "${actual}", not "${value}".`);
  }
});

/**
 * Assert the model or the picture the page gives an avatar's stage: the end
 * of its address, so "drop_university" is a file of Avatar Space.
 *
 * Example #1: Then the avatar "space_test_guide" should have the model "/avatar_space/models/drop_university.vrm"
 * Example #2: And the avatar "space_test_guide" should have the picture "/avatar_space/images/drop_university.png"
 * Example #3: Then the avatar "space_test_guide" should have the icon "/avatar_space/images/drop_university-face.png"
 * Example #4: And the avatar "university_guide" should have the model "/models/drop_university.vrm"
 * Example #5: Then the avatar "school_guide" should have the picture "/images/drop_university.png"
 */
Then(/^the avatar "([^"]*)" should have the (model|picture|icon) "([^"]*)"$/, async function (id, kind, ending) {
  const address = await this.page.evaluate(([avatarId, key]) => {
    const settings = window.drupalSettings && window.drupalSettings.avatar && window.drupalSettings.avatar.avatars;
    return settings && settings[avatarId] ? String(settings[avatarId][key] || '') : null;
  }, [id, kind]);
  if (address === null) {
    throw new Error(`The page has no avatar "${id}".`);
  }
  if (!address.split('?')[0].endsWith(ending)) {
    throw new Error(`The ${kind} of the avatar "${id}" is "${address}", which does not end with "${ending}".`);
  }
});

/**
 * Assert an avatar's stage settled drawn in 3D: its model was loaded and
 * read. A stage that fell back to the still picture fails this step.
 *
 * Example #1: Then the avatar "space_test_guide" should be drawn in 3D
 * Example #2: And the avatar "space_test_guide" should be drawn in 3D within 90 seconds
 * Example #3: Then the avatar "university_guide" should be drawn in 3D within 60 seconds
 * Example #4: And the avatar "school_guide" should be drawn in 3D within 1 second
 * Example #5: Then the avatar "family_guide" should be drawn in 3D
 */
Then(/^the avatar "([^"]*)" should be drawn in 3D(?: within (\d+) seconds?)?$/, { timeout: 150 * 1000 }, async function (id, wait) {
  try {
    await this.page.waitForFunction((avatarId) => {
      const root = document.querySelector(`.avatar[data-avatar-id="${avatarId}"]`);
      return root && (root.classList.contains('avatar--ready') || root.classList.contains('avatar--flat'));
    }, id, { timeout: seconds(wait, 30) });
  } catch (error) {
    throw new Error(`The stage of the avatar "${id}" did not settle.`);
  }
  const flat = await this.page.evaluate((avatarId) => document.querySelector(`.avatar[data-avatar-id="${avatarId}"]`).classList.contains('avatar--flat'), id);
  if (flat) {
    throw new Error(`The avatar "${id}" shows its still picture: its model was not drawn in 3D.`);
  }
});

/**
 * Assert an avatar answered with a text, in its conversation.
 *
 * Example #1: Then the avatar "space_test_guide" should say "I am the guide of the spaces."
 * Example #2: And the avatar "space_test_guide" should say "I do not know that one yet."
 * Example #3: Then the avatar "space_test_guide" should say "the guide" within 20 seconds
 * Example #4: And the avatar "university_guide" should say "Good day" within 1 second
 * Example #5: Then the avatar "school_guide" should say "Hello"
 */
Then(/^the avatar "([^"]*)" should say "([^"]*)"(?: within (\d+) seconds?)?$/, async function (id, text, wait) {
  await this.page.waitForFunction(([avatarId, said]) => {
    const lines = document.querySelectorAll(`.avatar[data-avatar-id="${avatarId}"] .avatar__message--avatar .avatar__text`);
    return [...lines].some((line) => line.textContent.includes(said));
  }, [id, text], { timeout: seconds(wait, 15) });
});
