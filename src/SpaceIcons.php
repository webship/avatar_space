<?php

declare(strict_types=1);

namespace Drupal\avatar_space;

/**
 * The icons and names of the space cards.
 */
final class SpaceIcons {

  /**
   * Icons by the words a content type's machine name has, first match wins.
   */
  public const ICONS = [
    'homework' => 'book',
    'material' => 'book',
    'course' => 'book',
    'runbook' => 'book',
    'class' => 'people',
    'team' => 'people',
    'committee' => 'people',
    'department' => 'building',
    'student' => 'person',
    'member' => 'person',
    'patient' => 'person',
    'staff' => 'person',
    'researcher' => 'person',
    'doctor' => 'person',
    'event' => 'calendar',
    'training' => 'calendar',
    'fixture' => 'calendar',
    'appointment' => 'calendar',
    'ticket' => 'ticket',
    'defect' => 'bug',
    'release' => 'rocket',
    'environment' => 'server',
    'testrun' => 'check',
    'testplan' => 'checklist',
    'task' => 'checklist',
    'news' => 'megaphone',
    'notice' => 'megaphone',
    'announcement' => 'megaphone',
    'policy' => 'document',
    'document' => 'document',
    'faq' => 'question',
    'questions' => 'question',
    'product' => 'box',
    'service' => 'box',
    'item' => 'box',
    'project' => 'folder',
    'programme' => 'folder',
    'booking' => 'clipboard',
    'request' => 'clipboard',
    'page' => 'document',
  ];

  /**
   * The icons, as SVG paths on a 24 by 24 grid.
   */
  public const PATHS = [
    'book' => 'M4 5a2 2 0 0 1 2-2h12v16H6a2 2 0 0 0-2 2zM6 19h12',
    'people' => 'M9 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM3 20a6 6 0 0 1 12 0M17 11a3 3 0 1 0 0-6M21 20a6 6 0 0 0-4-5.6',
    'person' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0',
    'building' => 'M4 21V5l8-3 8 3v16M9 21v-5h6v5M8 9h1M15 9h1M8 13h1M15 13h1',
    'calendar' => 'M4 6h16v15H4zM4 10h16M8 3v5M16 3v5',
    'ticket' => 'M3 8a2 2 0 0 0 0 4v4h18v-4a2 2 0 0 0 0-4V4H3zM12 4v16',
    'bug' => 'M8 9h8v7a4 4 0 0 1-8 0zM12 9V5M9 5l1 2M15 5l-1 2M4 13h4M16 13h4M5 18l3-2M19 18l-3-2',
    'rocket' => 'M12 3c4 2 6 6 6 10l-3 3H9l-3-3c0-4 2-8 6-10zM12 9v2M9 16l-2 5 5-3 5 3-2-5',
    'server' => 'M4 4h16v6H4zM4 14h16v6H4zM8 7h.01M8 17h.01',
    'check' => 'M4 12l5 5L20 6',
    'checklist' => 'M9 6h11M9 12h11M9 18h11M4 6l1 1 2-2M4 12l1 1 2-2M4 18l1 1 2-2',
    'megaphone' => 'M3 10v4h4l7 4V6L7 10zM17 9a4 4 0 0 1 0 6',
    'document' => 'M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h7',
    'question' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.7M12 17h.01',
    'box' => 'M4 7l8-4 8 4v10l-8 4-8-4zM4 7l8 4 8-4M12 11v10',
    'folder' => 'M3 6h6l2 2h10v11H3z',
    'clipboard' => 'M8 4h8v3H8zM6 6h12v15H6zM9 12h6M9 16h4',
    'star' => 'M12 3l2.7 6 6.3.6-4.8 4.2 1.4 6.2L12 17l-5.6 3 1.4-6.2L3 9.6 9.3 9z',
  ];

  /**
   * Returns the icon of a content type.
   */
  public static function icon(string $bundle, array $icons = []): string {
    if (isset($icons[$bundle], self::PATHS[$icons[$bundle]])) {
      return $icons[$bundle];
    }
    foreach (self::ICONS as $word => $icon) {
      if (str_contains($bundle, $word)) {
        return $icon;
      }
    }
    return 'star';
  }

  /**
   * The plural of a content type's name, in English, for its count.
   */
  public static function plural(string $label): string {
    return match (TRUE) {
      str_ends_with(strtolower($label), 'homework'), str_ends_with(strtolower($label), 'news'), str_ends_with(strtolower($label), 'staff') => $label,
      (bool) preg_match('/[^aeiou]y$/i', $label) => substr($label, 0, -1) . 'ies',
      (bool) preg_match('/(s|x|z|ch|sh)$/i', $label) => $label . 'es',
      default => $label . 's',
    };
  }

}
