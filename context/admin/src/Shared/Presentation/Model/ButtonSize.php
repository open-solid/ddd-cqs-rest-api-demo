<?php

namespace Admin\Shared\Presentation\Model;

/**
 * The size of a button of the admin.
 */
enum ButtonSize: string
{
    /** A button with text. */
    case Md = 'md';

    /** A round button that shows an icon only. Give it its name in `aria-label`. */
    case Icon = 'icon';

    /** A small round button that shows an icon only, for a tight place such as a toast. */
    case IconSm = 'icon-sm';
}
