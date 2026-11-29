Feature: A space keeps some of its people private
  As the staff of a space
  I want the pages of our students for the staff and for each student alone
  So that nobody else reads about them

  The test fixtures keep the "Space test student" content type private. Sami's
  page is linked to the account of the "Space student"; Lina's to no account.
  The "Space test teacher" content type is not private.

  Scenario: A visitor who is not logged in sees no student
    Given I am an anonymous user
     Then I should be denied access to "/space-test/sami"
      And I should be denied access to "/space-test/lina"

  Scenario: An account without the permission sees no student, and still sees the teacher
    Given I am a logged in user with the "Authenticated user" user
     Then I should be denied access to "/space-test/sami"
      And the page should respond with status 403
      And I should be denied access to "/space-test/lina"
      And the page should respond with status 403
     When I go to "/space-test/huda"
     Then I should see "Huda Teacher"

  Scenario: A student sees their own page, and no other student
    Given I am a logged in user with the "Space student" user
     When I go to "/space-test/sami"
     Then I should see "Sami Student"
      And I should be denied access to "/space-test/lina"
      And the page should respond with status 403
      And I should be allowed access to "/space-test/huda"

  Scenario: The staff see every student
    Given I am a logged in user with the "Space staff" user
     When I go to "/space-test/sami"
     Then I should see "Sami Student"
     When I go to "/space-test/lina"
     Then I should see "Lina Student"
      And I should be allowed access to "/space-test/huda"

  Scenario: The content list tells the staff only what they may see
    Given I am a logged in user with the "Webmaster" user
     When I go to "/admin/content?type=space_test_student"
     Then I should see "Sami Student"
      And I should see "Lina Student"
