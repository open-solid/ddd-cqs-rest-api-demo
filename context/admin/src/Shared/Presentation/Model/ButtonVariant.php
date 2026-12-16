<?php

namespace Admin\Shared\Presentation\Model;

use Phem\ClassList;
use Phem\Variants;

use function Phem\variants;

/**
 * The look of a button of the admin. The recipe of the classes is here, so `Button` and
 * `ButtonLink` have the same looks.
 */
enum ButtonVariant: string
{
    /** The default: a border and the surface of a control. */
    case Outline = 'outline';

    /** The main action of a page or of a form: the green accent. One for each view. */
    case Primary = 'primary';

    /** A quiet action, such as a button of a table row: no border and no surface. */
    case Ghost = 'ghost';

    /**
     * The classes that change the default look of the Phem UI button.
     *
     * @param bool $danger true for an action that deletes data
     */
    public function classes(ButtonSize $size = ButtonSize::Md, bool $danger = false): ClassList
    {
        /** @var Variants $recipe the recipe is the same for each button, so PHP builds it one time */
        static $recipe = variants(
            variants: [
                'variant' => [
                    'outline' => '',
                    'primary' => 'border-primary bg-primary font-medium text-primary-foreground hover:bg-primary hover:opacity-90',
                    'ghost' => 'border-transparent bg-transparent text-muted-foreground hover:text-foreground',
                ],
                'size' => [
                    'md' => '',
                    'icon' => 'size-control rounded-full px-0',
                    'icon-sm' => 'size-8 rounded-full px-0',
                ],
                'danger' => [
                    'false' => '',
                    'true' => '',
                ],
            ],
            compound: [
                [['variant' => self::Outline, 'danger' => true], 'border-destructive/40 text-destructive hover:bg-destructive/15'],
                [['variant' => self::Primary, 'danger' => true], 'border-destructive bg-destructive hover:bg-destructive'],
                [['variant' => self::Ghost, 'danger' => true], 'hover:bg-destructive/15 hover:text-destructive'],
            ],
        );

        return $recipe->apply(variant: $this, size: $size, danger: $danger);
    }
}
