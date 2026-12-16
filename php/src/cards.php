<?php
declare(strict_types=1);
/**
 * Функции управления карточками (услуги, проекты, технологии, статистика)
 * для режима редактирования сайта (не админ-панели).
 */
require_once __DIR__ . '/bootstrap.php';

/** Допустимые списки карточек. */
const CARD_LISTS = ['services', 'projects', 'tech', 'stats'];

/** Получить массив элементов для заданного списка. */
function cards_get_items(array $content, string $list): array
{
    if ($list === 'stats') {
        return $content['stats'] ?? [];
    }
    return $content[$list]['items'] ?? [];
}

/** Установить массив элементов для заданного списка. */
function cards_set_items(array &$content, string $list, array $items): void
{
    if ($list === 'stats') {
        $content['stats'] = array_values($items);
    } else {
        $content[$list]['items'] = array_values($items);
    }
}

/** Шаблон новой карточки для каждого списка. */
function cards_template(string $list): array
{
    $nextNum = 1; // будет пересчитан при renumber
    switch ($list) {
        case 'services':
            return ['n' => '', 'title' => 'Новая услуга', 'desc' => 'Описание новой услуги'];
        case 'projects':
            return ['n' => '', 'title' => 'Новый проект', 'tag' => 'Категория'];
        case 'tech':
            return ['n' => '', 'title' => 'Новая технология', 'tags' => ['тег1', 'тег2']];
        case 'stats':
            return ['value' => '00', 'label' => 'Новый показатель'];
        default:
            throw new InvalidArgumentException("Неизвестный список: $list");
    }
}

/** Добавить карточку в конец списка. */
function cards_append(array &$content, string $list): void
{
    $items = cards_get_items($content, $list);
    $items[] = cards_template($list);
    if ($list !== 'stats') {
        $items = renumber($items);
    }
    cards_set_items($content, $list, $items);
}

/** Удалить карточку по индексу. */
function cards_remove(array &$content, string $list, int $index): bool
{
    $items = cards_get_items($content, $list);
    if (!array_key_exists($index, $items)) {
        return false;
    }
    array_splice($items, $index, 1);
    if ($list !== 'stats') {
        $items = renumber($items);
    }
    cards_set_items($content, $list, $items);
    return true;
}

/** Переместить карточку вверх/вниз. */
function cards_move(array &$content, string $list, int $index, string $direction): bool
{
    $items = cards_get_items($content, $list);
    $count = count($items);
    if ($index < 0 || $index >= $count) {
        return false;
    }
    $newIndex = $index + ($direction === 'up' ? -1 : 1);
    if ($newIndex < 0 || $newIndex >= $count) {
        return false;
    }
    // Swap
    [$items[$index], $items[$newIndex]] = [$items[$newIndex], $items[$index]];
    if ($list !== 'stats') {
        $items = renumber($items);
    }
    cards_set_items($content, $list, $items);
    return true;
}

/** Проверить валидность имени списка. */
function cards_valid_list(string $list): bool
{
    return in_array($list, CARD_LISTS, true);
}