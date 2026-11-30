<?php

declare(strict_types=1);

namespace Drupal\avatar_space\Plugin\DashboardItem;

use Drupal\avatar_space\SpaceIcons;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\webdashboard\Attribute\DashboardItem;
use Drupal\webdashboard\Plugin\DashboardItemBase;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * The space at a glance: a card for each kind of content, with its count.
 *
 * Each card shows an icon, the content type, what it is for, and how many of
 * them the person may see, which opens its list. Only the content types the
 * person may see are shown.
 */
#[DashboardItem(
  id: 'space_cards',
  label: new TranslatableMarkup('Space cards'),
  category: new TranslatableMarkup('Dashboard: Avatar Space'),
)]
class SpaceCards extends DashboardItemBase {

  /**
   * The entity type manager.
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $instance->entityTypeManager = $container->get('entity_type.manager');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function buildRenderArray(array $configuration): array {
    if (!$this->entityTypeManager->hasDefinition('node_type')) {
      return [];
    }
    $types = $this->entityTypeManager->getStorage('node_type')->loadMultiple();
    $links = (array) ($configuration['links'] ?? []);
    $bundles = array_values(array_intersect(array_keys($links) ?: array_keys($types), array_keys($types)));
    $storage = $this->entityTypeManager->getStorage('node');
    $cards = [];
    foreach ($bundles as $bundle) {
      // What the person may see: published items their access lets them read.
      $count = (int) $storage->getQuery()->accessCheck(TRUE)
        ->condition('type', $bundle)->condition('status', 1)->count()->execute();
      $path = (string) ($links[$bundle] ?? '');
      if ($count === 0 && $path === '') {
        continue;
      }
      $label = (string) $types[$bundle]->label();
      $url = $path !== '' ? Url::fromUserInput($path) : NULL;
      if ($url && !$url->access()) {
        $url = NULL;
        if ($count === 0) {
          continue;
        }
      }
      $icon = SpaceIcons::icon($bundle, (array) ($configuration['icons'] ?? []));
      $plural = (string) (($configuration['plurals'] ?? [])[$bundle] ?? SpaceIcons::plural($label));
      $badge = [
        '#markup' => $this->formatPlural($count, '1 @label', '@count @labels', [
          '@label' => $label,
          '@labels' => $plural,
        ]),
      ];
      $cards[$bundle] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['space-card']],
        'icon' => [
          '#type' => 'inline_template',
          '#template' => '<span class="space-card__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="{{ path }}"/></svg></span>',
          '#context' => ['path' => SpaceIcons::PATHS[$icon]],
        ],
        'title' => [
          '#type' => 'html_tag',
          '#tag' => 'h3',
          '#value' => $label,
          '#attributes' => ['class' => ['space-card__title']],
        ],
        'text' => [
          '#type' => 'html_tag',
          '#tag' => 'p',
          '#value' => (string) $types[$bundle]->getDescription(),
          '#attributes' => ['class' => ['space-card__text']],
        ],
        'count' => $url ? [
          '#type' => 'link',
          '#title' => $badge,
          '#url' => $url,
          '#attributes' => ['class' => ['space-card__count']],
        ] : $badge + ['#prefix' => '<span class="space-card__count">', '#suffix' => '</span>'],
      ];
    }
    if (!$cards) {
      return [];
    }
    return [
      '#type' => 'container',
      '#attributes' => ['class' => ['space-cards']],
      '#attached' => ['library' => ['avatar_space/cards']],
      '#cache' => ['contexts' => ['user'], 'tags' => ['node_list', 'config:node_type_list']],
    ] + $cards;
  }

  /**
   * {@inheritdoc}
   */
  public function buildSettingsForm(array $form, FormStateInterface $form_state, array $configuration): array {
    $lines = [];
    foreach ((array) ($configuration['links'] ?? []) as $bundle => $path) {
      $lines[] = $bundle . ' | ' . $path;
    }
    $form['links'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Cards'),
      '#default_value' => implode("\n", $lines),
      '#description' => $this->t('One content type per line, in order: its machine name, a vertical bar, and the path of its list, such as <code>homework | /homework</code>. Empty: every content type the person may see.'),
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function massageFormValues(array $form, FormStateInterface $form_state, array $configuration): void {
    $links = [];
    foreach (preg_split('/\r?\n/', (string) $form_state->getValue('links')) as $line) {
      [$bundle, $path] = array_map('trim', explode('|', $line, 2)) + ['', ''];
      if ($bundle !== '') {
        $links[$bundle] = $path;
      }
    }
    $form_state->setValue('links', $links);
  }

}
