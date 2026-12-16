<?php

namespace Admin\Tests\Shared\Presentation\Model;

use Admin\Shared\Presentation\Model\ButtonSize;
use Admin\Shared\Presentation\Model\ButtonVariant;
use PHPUnit\Framework\TestCase;

final class ButtonVariantTest extends TestCase
{
    public function testTheDefaultButtonKeepsTheLookOfThePhemUiButton(): void
    {
        self::assertSame([], ButtonVariant::Outline->classes()->classes);
    }

    public function testTheClassesOfTheVariantComeBeforeTheClassesOfTheSize(): void
    {
        self::assertSame(
            ['border-transparent', 'bg-transparent', 'text-muted-foreground', 'hover:text-foreground', 'size-control', 'rounded-full', 'px-0'],
            ButtonVariant::Ghost->classes(ButtonSize::Icon)->classes,
        );
    }

    public function testADangerButtonAddsTheClassesOfItsVariantLast(): void
    {
        self::assertSame(
            ['border-destructive/40', 'text-destructive', 'hover:bg-destructive/15'],
            ButtonVariant::Outline->classes(danger: true)->classes,
        );
        self::assertSame(
            ['border-transparent', 'bg-transparent', 'text-muted-foreground', 'hover:text-foreground', 'size-8', 'rounded-full', 'px-0', 'hover:bg-destructive/15', 'hover:text-destructive'],
            ButtonVariant::Ghost->classes(ButtonSize::IconSm, danger: true)->classes,
        );
    }

    public function testTheRecipeHasEachVariantAndEachSize(): void
    {
        // The recipe is strict: a case that it does not have throws.
        foreach (ButtonVariant::cases() as $variant) {
            foreach (ButtonSize::cases() as $size) {
                $neutral = $variant->classes($size)->classes;
                $danger = $variant->classes($size, danger: true)->classes;

                self::assertNotSame($neutral, $danger, sprintf('The "%s" variant has no danger look.', $variant->value));
                self::assertSame($neutral, \array_slice($danger, 0, \count($neutral)));
            }
        }
    }
}
