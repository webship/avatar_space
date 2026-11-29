Feature: The people of a space log in
  As the people of a space
  I want each of us to log in with an account of our own
  So that the space knows who may see what

  Scenario: A visitor who is not logged in gets no administration page
    Given I am an anonymous user
     Then I should be denied access to "/admin/content"

  Scenario Outline: Each account of the suite logs in
    Given I am a logged in user with the "<account>" user
     Then I should be logged in

    Examples:
      | account            |
      | Webmaster          |
      | Space staff        |
      | Space student      |
      | Authenticated user |

  Scenario: The space is set up: the module, its permission and the private people
    Given I am a logged in user with the "Webmaster" user
     Then the "avatar_space" module should be installed
      And the "avatar" module should be installed
      And the "Space test student" content type should exist
      And the "Space test staff" role should have the "View private people" permission
      And the "Authenticated user" role should not have the "View private people" permission
