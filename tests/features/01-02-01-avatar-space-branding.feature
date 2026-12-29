Feature: A space has its own colors and logo
  As the owner of a space
  I want Default Admin in the colors and Navigation with the logo of my space
  So that we know our space when we see it

  The test fixtures brand Default Admin as the School Space: "default_admin.settings: brandSpace: school".

  Background:
    Given I am a logged in user with the "Webmaster" user

  Scenario: The pages carry the logo of the space, in Navigation and as the icon
    When I go to "/admin/content"
    Then "link[rel='icon'][href*='/avatar_space/images/school.svg'][type='image/svg+xml']" should have a count of 1
     And "img[src*='/avatar_space/images/school.svg']" should be visible
     And there should be no JavaScript errors

  Scenario: The pages Default Admin draws are in the colors of the space
    When I go to "/admin/content"
    Then "html" should have attribute "data-accent" with value "custom"
     And "html" should have attribute "data-admin-focus" with value "custom"
     And the page should have the CSS variable "--accent-base" with the value "#1e40af"
     And the page should have the CSS variable "--admin-color-focus" with the value "#1e3a8a"

  Scenario: The theme settings show what the space set
    When I go to the "default_admin" theme settings page
    Then "input[name='accent_color']" should have value "#1e40af"
     And "input[name='focus_color']" should have value "#1e3a8a"
     And "input[name='logo_path']" should have value "modules/contrib/avatar_space/images/school.svg"
     And "input[name='favicon_path']" should have value "modules/contrib/avatar_space/images/school.svg"

  Scenario: Navigation is the administration sidebar
    When I go to "/admin/content"
    Then I should see the navigation sidebar
     And the "navigation" module should be installed
     And the "toolbar" module should not be installed
