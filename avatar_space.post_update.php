<?php

/**
 * @file
 * Post update functions for the Avatar Space module.
 */

declare(strict_types=1);

use Drupal\block\Entity\Block;

/**
 * Lets a space's guide take the place of Drupal AI's own Assistant chat.
 *
 * Drupal AI wires one chat a page: with its Assistant there too, the guide of
 * an administrator would not start. Sites made from a space before beta1 turn
 * the Assistant off here, as new sites do.
 */
function avatar_space_post_update_one_chat(): string {
  if (!\Drupal::moduleHandler()->moduleExists('block')) {
    return (string) t('No blocks on this site.');
  }
  $assistant = Block::load('ai_chatbot');
  if (!$assistant || !$assistant->status()) {
    return (string) t("Drupal AI's Assistant chat is not on this site.");
  }
  foreach (Block::loadMultiple() as $block) {
    $settings = $block->get('settings');
    if ($block->status() && $block->getPluginId() === 'ai_deepchat_block' && ($settings['chat_processor_plugin'] ?? '') === 'ai_avatar') {
      $assistant->disable()->save();
      return (string) t("The guide of the space takes the place of Drupal AI's Assistant chat.");
    }
  }
  return (string) t('This site has no guide: the Assistant chat stays.');
}
