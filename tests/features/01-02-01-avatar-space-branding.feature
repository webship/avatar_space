Feature: A space has its own colors and logo
  As the owner of a space
  I want Gin in the colors and with the logo of my space
  So that we know our space when we see it

  The test fixtures brand Gin as the School Space: "gin.settings: brandSpace: school".

  Background:
    Given I am a logged in user with the "Webmaster" user

  Scenario: The pages Gin draws carry the logo of the space
    When I go to "/admin/content"
    Then "link[rel='icon'][href*='/avatar_space/images/school.svg'][type='image/svg+xml']" should have a count of 1
     And "img.toolbar-icon-home[src*='/avatar_space/images/school.svg']" should be visible
     And there should be no JavaScript errors

  Scenario: The pages Gin draws are in the colors of the space
    When I go to "/admin/content"
    Then "body" should have attribute "data-gin-accent" with value "custom"
     And "body" should have attribute "data-gin-focus" with value "custom"
     And the page should have the CSS variable "--gin-color-primary" with the value "#1e40af"
     And the page should have the CSS variable "--gin-color-focus" with the value "#1e3a8a"

  Scenario: The theme settings show what the space set
    When I go to the "gin" theme settings page
    Then "input[name='accent_color']" should have value "#1e40af"
     And "input[name='focus_color']" should have value "#1e3a8a"
     And "input[name='logo_path']" should have value "modules/contrib/avatar_space/images/school.svg"
     And "input[name='favicon_path']" should have value "modules/contrib/avatar_space/images/school.svg"

  Scenario: The toolbar is at the top, and the left of the page is free
    When I go to "/admin/content"
    Then I should see the toolbar
     And I should not see the navigation sidebar
     And the "toolbar" module should be installed
     And the "navigation" module should not be installed
