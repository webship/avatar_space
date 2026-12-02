Feature: The guide of the spaces is an avatar's character
  As the owner of a space
  I want an avatar to be the guide that comes with Avatar Space
  So that our space has a face without a model of our own

  The avatar of the test fixtures names "avatar_space:drop_university", the
  University Space guide, as its model and its picture: Avatar Space ships its
  models/drop_university.vrm, images/drop_university.png and
  images/drop_university-face.png, a male and a female for each space.

  Background:
    Given I am a logged in user with the "Space staff" user

  Scenario: The avatar's model and picture are the guide of the spaces
    When I go to "/avatar/space_test_guide"
    Then I should see "Good day! I am the guide of this space."
     And the avatar "space_test_guide" should have the model "/avatar_space/models/drop_university.vrm"
     And the avatar "space_test_guide" should have the picture "/avatar_space/images/drop_university.png"
     And the avatar "space_test_guide" should have the icon "/avatar_space/images/drop_university-face.png"
     And "img.avatar__fallback[src*='/avatar_space/images/drop_university.png']" should have a count of 1

  Scenario: The guide stands on the avatar's stage, drawn in 3D
    Given I start recording network requests
     When I go to "/avatar/space_test_guide"
     Then the avatar "space_test_guide" should be drawn in 3D within 90 seconds
      And a request to "**/avatar_space/models/drop_university.vrm*" should have been made
      And there should be no JavaScript errors

  Scenario: The guide answers
    When I go to "/avatar/space_test_guide"
     And I fill in "Message to Space test guide" with "Who are you?"
     And I press "Send"
    Then the avatar "space_test_guide" should say "I am the guide of the spaces."

  Scenario: The files of the guide are served from Avatar Space
    When I go to "/modules/contrib/avatar_space/images/drop_university.png"
    Then the response status code should be 200
    When I go to "/modules/contrib/avatar_space/images/drop_university-face.png"
    Then the response status code should be 200

  Scenario Outline: Each space has its male and its female
    When I go to "/modules/contrib/avatar_space/images/drop_<space>-face.png"
    Then the response status code should be 200
    When I go to "/modules/contrib/avatar_space/images/drop_<space>_girl-face.png"
    Then the response status code should be 200

    Examples:
      | space        |
      | family       |
      | school       |
      | university   |
      | company      |
      | organization |
      | club         |
      | clinic       |
      | test         |
