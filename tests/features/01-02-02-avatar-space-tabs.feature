Feature: The main menu of a space shows as tabs
  As a person of a space
  I want the main menu as tabs in the color of my space
  So that I see where I am and where I can go

  The test fixtures add two links to the main menu: "Space test content" to
  the content page and "Space test people" to the people page.

  Background:
    Given I am a logged in user with the "Webmaster" user

  Scenario: The links of the main menu sit side by side, as tabs
    When I go to "/admin/content"
    Then ".region-pre-content .menu--main" should be visible
     And I should see "Space test content" in the ".region-pre-content .menu--main" element
     And I should see "Space test people" in the ".region-pre-content .menu--main" element
     And the element ".region-pre-content .menu--main > .menu" should have the CSS property "display" with the value "flex"
     And the element ".region-pre-content .menu--main .menu-item" should have the CSS property "list-style-type" with the value "none"
     And the element ".region-pre-content .menu--main .menu-item a" should have the CSS property "font-weight" with the value "600"
     And the element ".region-pre-content .menu--main .menu-item a" should have the CSS property "text-decoration-line" with the value "none"

  Scenario: The tab of the page I am on is in the color of the space
    When I go to "/admin/content"
    Then the element ".region-pre-content .menu--main a[href$='/admin/content']" should have the CSS property "color" with the value "#1e40af"
     And the element ".region-pre-content .menu--main a[href$='/admin/content']" should have the CSS property "border-bottom-color" with the value "#1e40af"
     And the element ".region-pre-content .menu--main a[href$='/admin/people']" should have the CSS property "border-bottom-color" with the value "rgba(0, 0, 0, 0)"

  Scenario: The tab follows me to the next page
    When I go to "/admin/people"
    Then the element ".region-pre-content .menu--main a[href$='/admin/people']" should have the CSS property "border-bottom-color" with the value "#1e40af"
    When I click the "Space test content" link
    Then I should be on "/admin/content"
     And the element ".region-pre-content .menu--main a[href$='/admin/content']" should have the CSS property "border-bottom-color" with the value "#1e40af"
     And the element ".region-pre-content .menu--main a[href$='/admin/people']" should have the CSS property "border-bottom-color" with the value "rgba(0, 0, 0, 0)"
