<?php

/**
 * Options of an age limit select.
 *
 * @var \OCP\IL10N $l
 * @var list<int> $ageChoices days, 0 = no limit
 * @var int $ageSelected
 * @var string $ageNoLimitLabel
 */
foreach ($ageChoices as $days) {
    if (0 === $days) {
        $label = $ageNoLimitLabel;
    } elseif (0 === $days % 365) {
        $label = $l->n('%n year', '%n years', intdiv($days, 365));
    } else {
        $label = $l->n('%n month', '%n months', intdiv($days, 30));
    }
    print_unescaped('<option value="' . $days . '"' . ($days === $ageSelected ? ' selected' : '') . '>');
    p($label);
    print_unescaped('</option>');
}
