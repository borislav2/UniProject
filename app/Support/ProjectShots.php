<?php

namespace App\Support;

use App\Models\Project;

/**
 * The pictures of a real project on /proekti in design G: the tall full-page screenshots (`screenshot_full`, `screenshot_mobile`)
 * that scroll inside the laptop and phone mock-ups, with the old single `screenshot` as a static fallback for the laptop.
 * Each entry has src, width and height (read from the file, so the box keeps its ratio before the image loads) and `scroll`
 * (true only for a tall screenshot; the fallback is shown as it is). `mobile` is null without a phone screenshot: a desktop picture does not belong in a phone.
 */
class ProjectShots
{
    /** @return array{desktop: ?array, mobile: ?array} */
    public static function for(Project $project): array
    {
        $desktop = self::entry($project->screenshot_full, true, [1440, 900]);
        $mobile = self::entry($project->screenshot_mobile, true, [390, 844]);

        if (! $desktop && filled($project->screenshot)) {
            $desktop = self::entry($project->screenshot, false, [960, 600]);
            if ($desktop) {
                $desktop['srcset'] = project_srcset($project->screenshot);
            }
        }

        return ['desktop' => $desktop, 'mobile' => $mobile];
    }

    private static function entry(?string $path, bool $scroll, array $fallbackSize): ?array
    {
        if (! filled($path)) {
            return null;
        }
        $size = is_file(public_path($path)) ? @getimagesize(public_path($path)) : false;

        return [
            'src' => asset($path),
            'width' => (int) ($size[0] ?? $fallbackSize[0]),
            'height' => (int) ($size[1] ?? $fallbackSize[1]),
            'scroll' => $scroll,
            'srcset' => '',
        ];
    }
}
